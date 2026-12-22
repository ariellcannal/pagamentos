<?php

declare(strict_types=1);

namespace CANNAL\Gateways;

use CANNAL\Interfaces\CobrancaInterface;
use CANNAL\Entities\Cartao;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Entities\Recebivel;
use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use CANNAL\Gateways\Mappers\C6Mapper;
use Throwable;

/**
 * Integração com C6 Bank (BaaS API).
 */
class C6 extends AbstractGateway implements CobrancaInterface
{
    private string $clientSecret;
    private ?string $certificatePath;
    private ?string $privateKeyPath;
    private ?string $privateKeyPassphrase;
    private ?string $accessToken = null;
    private int $accessTokenExpiresAt = 0;
    /** @return C6Mapper */
    private function mapper(): C6Mapper { return $this->mapper ??= new C6Mapper(); }

    public function __construct(string $key, ?string $nome = null, ?\Psr\Log\LoggerInterface $logger = null, ?string $clientSecret = null, bool $sandbox = true, ?string $certificatePath = null, ?string $privateKeyPath = null, ?string $privateKeyPassphrase = null)
    {
        parent::__construct($key, $nome, $logger, $sandbox);
        $this->clientSecret = $clientSecret ?? '';
        $this->certificatePath = $certificatePath;
        $this->privateKeyPath = $privateKeyPath;
        $this->privateKeyPassphrase = $privateKeyPassphrase;
    }

    protected function getDefaultName(): string
    {
        return 'C6';
    }
    protected function getBaseUrl(): string
    {
        return $this->sandbox ? 'https://baas-api-sandbox.c6bank.info/' : 'https://baas-api.c6bank.info/';
    }

    private function getExtraOptions(): array
    {
        $options = [];
        if ($this->certificatePath) $options['cert'] = $this->privateKeyPassphrase ? [$this->certificatePath, $this->privateKeyPassphrase] : $this->certificatePath;
        if ($this->privateKeyPath) $options['ssl_key'] = $this->privateKeyPassphrase ? [$this->privateKeyPath, $this->privateKeyPassphrase] : $this->privateKeyPath;
        return $options;
    }

    public function gerarChavePublica(?int $ttl = null): array
    {
        $query = $ttl ? '?ttl=' . $ttl : '';
        return $this->makeRequest('GET', 'v1/checkouts/generate/public-key' . $query, null, $this->getHeaders(), $this->getExtraOptions());
    }

    private function getAccessToken(): string
    {
        $now = time();
        if ($this->accessToken !== null && $this->accessTokenExpiresAt > ($now + 15)) return $this->accessToken;

        if (trim($this->key) === '') {
            throw new CANNALGatewaysException('C6: client_id vazio. Defina C6_CHAVE_PUBLICA no .env com o client_id fornecido pelo portal C6 BaaS.');
        }

        try {
            $options = $this->getExtraOptions();
            // Para mTLS o client_secret não é exigido; só inclui se configurado
            $body = ['client_id' => $this->key, 'grant_type' => 'client_credentials'];
            if (trim($this->clientSecret) !== '') {
                $body['client_secret'] = $this->clientSecret;
            }
            $options['form_params'] = $body;
            $response = $this->getHttpClient()->request('POST', 'v1/auth', $options);
            $decoded = json_decode((string) $response->getBody(), true);
            if (empty($decoded['access_token'])) throw new CANNALGatewaysException('Resposta inválida ao autenticar no C6.');
            $this->accessToken = (string) $decoded['access_token'];
            $this->accessTokenExpiresAt = $now + ((int) ($decoded['expires_in'] ?? 600)) - 30;
            return $this->accessToken;
        } catch (Throwable $e) {
            throw new CANNALGatewaysException('Falha na autenticação com C6: ' . $e->getMessage(), 0, $e);
        }
    }

    private function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
            'partner-software-name' => trim((string) getenv('APP_NAME')) ?: 'App',
            'partner-software-version' => trim((string) getenv('APP_VERSION')) ?: '1.0'
        ];
    }

    /** @inheritDoc */
    public function credito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca
    {
        $parcelas = $pedido->getParcelas() > 0 ? $pedido->getParcelas() : 1;
        $cardInfo = [];
        $saveCard = true;

        if (is_string($cartao)) {
            strlen($cartao) > 100 ? $cardInfo['card_hash'] = $cartao : $cardInfo['token'] = $cartao;
        } elseif ($cartao instanceof Cartao) {
            $saveCard = $cartao->getSalvar();
            $id = (string) $cartao->getId();
            if ($id !== '') {
                strlen($id) > 100 ? $cardInfo['card_hash'] = $id : $cardInfo['token'] = $id;
            } else {
                // Tokeniza dados brutos via chave pública RSA do C6
                $cardInfo = ['card_hash' => $this->tokenizeCard($cartao)];
            }
        }

        $payload = [
            'amount' => (float) $pedido->getValor(),
            'description' => $this->limitText((string) $pedido->getDescricaoPedido(), 100),
            'external_reference_id' => substr(preg_replace('/[^a-zA-Z0-9]/', '', (string) $pedido->getId()), 0, 10) ?: 'PED' . rand(1000000, 9999999),
            'payer' => $this->buildC6Payer($cliente),
            'redirect_url' => 'https://seusite.com.br/callback',
            'payment' => [
                'card' => [
                    'authenticate' => 'NOT_REQUIRED',
                    'capture' => true,
                    'fixed_installments' => true,
                    'interest_type' => 'BY_SELLER',
                    'installments' => $parcelas,
                    'recurrent' => false,
                    'save_card' => $saveCard,
                    'card_info' => $cardInfo,
                    'soft_descriptor' => $this->limitText((string) $pedido->getDescricaoFatura(), 13),
                    'type' => 'CREDIT'
                ]
            ]
        ];
        try {
            $response = $this->makeRequest('POST', 'v1/checkouts/authorize', $payload, $this->getHeaders(), $this->getExtraOptions());
        } catch (\CANNAL\Exceptions\CANNALGatewaysException $e) {
            if ($e->getCode() === 404) {
                throw new \CANNAL\Exceptions\CANNALGatewaysException(
                    'C6: Checkout Transparente não está ativado nesta conta. Acesse o portal C6 BaaS e habilite o produto "Checkout Transparente" para usar cartão de crédito/débito.',
                    404,
                    $e
                );
            }
            throw $e;
        }
        return C6Mapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /**
     * Emite uma cobrança exclusiva via Pix no C6 Bank.
     *
     * @param Cliente &$cli Referência do cliente pagador.
     * @param Pedido $pedido Dados do pedido.
     * @return Cobranca Entidade com Copia e Cola e QR Code populados.
     * @throws CANNALGatewaysException Se a chave Pix não estiver configurada no ambiente.
     */
    public function pix(Cliente &$cli, Pedido $pedido): Cobranca
    {
        $pixKey = trim((string) getenv('C6_PIX_CHAVE'));

        if ($pixKey === '') {
            throw new CANNALGatewaysException('Para emissão de Pix no C6, a chave C6_PIX_CHAVE deve estar configurada no ambiente.');
        }

        // v2/bank_slips exige bank_slip mesmo para pix; retorna boleto + QR Code Pix
        $payload = [
            'external_reference_id' => $this->limitText(strtoupper(bin2hex(random_bytes(13))), 26),
            'amount'                => (float) $pedido->getValor(),
            'due_date'              => date('Y-m-d', strtotime('+1 day')),
            'description'           => $this->limitText((string) $pedido->getDescricaoFatura() ?: 'Pix C6', 100),
            'payer'                 => $this->buildC6PayerBankSlip($cli),
            'payment_method'        => [
                'bank_slip' => [
                    'billing_scheme' => $this->sandbox ? '21' : '15',
                    'your_number'    => substr((string) time(), -10),
                    'instructions'   => [$this->limitText((string) $pedido->getDescricaoFatura() ?: 'Pix C6', 80)],
                ],
                'pix' => [
                    'key'  => $pixKey,
                    'type' => (string) getenv('C6_PIX_TIPO') ?: 'EVP',
                ],
            ],
        ];

        $response = $this->makeRequest('POST', 'v2/bank_slips', $payload, $this->getHeaders(), $this->getExtraOptions());

        return C6Mapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cli);
    }

    /** @inheritDoc */
    public function debito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca
    {
        if (!$cartao instanceof Cartao) throw new CANNALGatewaysException('Tokenização não suportada nativamente.');
        $payload = [
            'amount' => (float) $pedido->getValor(),
            'installments' => 1,
            'soft_descriptor' => $this->limitText((string) $pedido->getDescricaoFatura(), 13),
            'payment_type' => 'DEBIT',
            'card' => ['number' => $this->cleanDocument((string) $cartao->getNumero()), 'holder_name' => $cartao->getNome(), 'expiration_date' => str_pad((string)$cartao->getVencimentoMes(), 2, '0', STR_PAD_LEFT) . '/' . substr((string)$cartao->getVencimentoAno(), -2), 'security_code' => $cartao->getCodigo()]
        ];
        $response = $this->makeRequest('POST', 'v1/transactions', $payload, $this->getHeaders(), $this->getExtraOptions());
        return C6Mapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /** @inheritDoc */
    public function bolepix(Cliente &$cli, Pedido $pedido): Cobranca
    {
        $pixKey = trim((string) getenv('C6_PIX_CHAVE'));
        if ($pixKey === '') throw new CANNALGatewaysException('Configure C6_PIX_CHAVE para emissão de Bolepix.');

        $payload = [
            'external_reference_id' => $this->limitText(strtoupper(bin2hex(random_bytes(13))), 26),
            'amount' => (float) $pedido->getValor(),
            'due_date' => date('Y-m-d', strtotime('+7 day')),
            'description' => $this->limitText((string) $pedido->getDescricaoFatura(), 100),
            'payer' => $this->buildC6PayerBankSlip($cli),
            'payment_method' => [
                'bank_slip' => ['billing_scheme' => $this->sandbox ? '21' : '15', 'your_number' => substr((string) time(), -10), 'instructions' => [$this->limitText((string) $pedido->getDescricaoFatura(), 80)]],
                'pix' => ['key' => $pixKey, 'type' => (string) getenv('C6_PIX_TIPO') ?: 'EVP']
            ],
        ];
        $response = $this->makeRequest('POST', 'v2/bank_slips', $payload, $this->getHeaders(), $this->getExtraOptions());
        return C6Mapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cli);
    }

    /** @inheritDoc */
    public function linkPagamento(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca
    {
        throw new CANNALGatewaysException('C6 Bank não hospeda Checkout Visual. Apresente os dados do Bolepix em sua aplicação.');
    }

    /** @inheritDoc */
    public function pixAutomatico(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca
    {
        $amountDetails = isset($opcoes['fixed_value']) && $opcoes['fixed_value'] !== '' ? ['fixed_value' => (float) $opcoes['fixed_value']] : ['fixed_value' => (float) $pedido->getValor()];
        if (isset($opcoes['min_limit_value']) && $opcoes['min_limit_value'] !== '') $amountDetails['min_limit_value'] = (float) $opcoes['min_limit_value'];

        $payload = [
            'contract_id' => (string) ($opcoes['contract_id'] ?? $pedido->getId()),
            'description' => $this->limitText((string) ($opcoes['description'] ?? $pedido->getDescricaoFatura() ?? 'Pix Automatico'), 100),
            'frequency' => strtoupper((string) ($opcoes['frequency'] ?? 'MONTHLY')),
            'start_date' => (string) ($opcoes['start_date'] ?? date('Y-m-d', strtotime('+1 day'))),
            'payment_creation_mode' => strtoupper((string) ($opcoes['payment_creation_mode'] ?? 'MANUAL')),
            'retry_policy' => strtoupper((string) ($opcoes['retry_policy'] ?? 'NOT_ALLOWED')),
            'debtor' => $this->buildC6Payer($cliente),
            'amount_details' => $amountDetails,
        ];
        if (!empty($opcoes['finish_date'])) $payload['finish_date'] = (string) $opcoes['finish_date'];

        $response = $this->makeRequest('POST', 'v1/pix/automatic-payments', $payload, $this->getHeaders(), $this->getExtraOptions());
        $status = (string) ($response['status'] ?? 'CREATED');
        $cobranca = new Cobranca();
        return $cobranca->setFormaPagamento('pix_automatico')->setOperadora('C6')
            ->setOperadoraId((string) ($response['id'] ?? $response['contract_id'] ?? ''))
            ->setOperadoraStatus($status)
            ->setValorBruto((float) ($amountDetails['fixed_value']))
            ->setDataCriacao((string) ($response['created_at'] ?? date('Y-m-d H:i:s')))
            ->setConfirmada(in_array(strtoupper($status), ['CREATED', 'ACTIVE', 'APPROVED'], true));
    }

    /** @inheritDoc */
    public function recorrencia(Cliente &$cliente, Pedido $pedido, string $formaCobranca, Cartao|string|null $cartao = null, ?array $opcoes = null): Cobranca
    {
        throw new CANNALGatewaysException('Recorrência não suportada nativamente (Exceto Pix Automático).');
    }

    /** @inheritDoc */
    public function cancelar(string $idCobranca): bool
    {
        $this->makeRequest('PUT', "v2/bank_slips/{$idCobranca}/cancel", null, $this->getHeaders(), $this->getExtraOptions());
        return true;
    }

    /** @inheritDoc */
    public function cobranca(string $id): ?Cobranca
    {
        $response = $this->makeRequest('GET', "v2/bank_slips/{$id}", null, $this->getHeaders(), $this->getExtraOptions());
        return C6Mapper::map($response);
    }

    /** @inheritDoc */
    public function cobrancas(array $filtros = []): array
    {
        $queryString = http_build_query($filtros);
        $response    = $this->makeRequest('GET', "v2/bank_slips?{$queryString}", null, $this->getHeaders(), $this->getExtraOptions());
        // C6 pode retornar a lista em diferentes chaves dependendo da versão
        $items = $response['bank_slips'] ?? $response['items'] ?? $response['data'] ?? [];
        // Se a resposta for uma lista direta de objetos
        if (empty($items) && isset($response[0])) {
            $items = $response;
        }
        $lista = [];
        foreach ($items as $slip) $lista[] = C6Mapper::map($slip);
        return $lista;
    }

    /** @inheritDoc */
    public function recebivel(int $charge_id): ?Recebivel
    {
        // Fallback Inteligente: Lê o BankSlip para certificar recebimento.
        $response = $this->makeRequest('GET', "v2/bank_slips/{$charge_id}", null, $this->getHeaders(), $this->getExtraOptions());
        if (!in_array(strtoupper((string) ($response['status'] ?? '')), ['PAID', 'RECEIVED'])) return null;

        $rec = new Recebivel();
        return $rec->setOperadoraId((string) ($response['external_reference_id'] ?? ''))
            ->setValorBruto((float) ($response['amount'] ?? 0))
            ->setValorLiquido((float) ($response['amount'] ?? 0))
            ->setDataRecebimento((string) ($response['update_date'] ?? ''))
            ->setStatus('LIQUIDADO');
    }

    /** @inheritDoc */
    public function recebiveis(string $charge_id = null, int $parcela_id = null, string $status = null, int $days = null): ?array
    {
        // Fallback Inteligente: Filtra Slips Liquidados
        $response = $this->makeRequest('GET', "v2/bank_slips", null, $this->getHeaders(), $this->getExtraOptions());
        $lista = [];
        foreach ($response['bank_slips'] ?? [] as $slip) {
            if (in_array(strtoupper((string) ($slip['status'] ?? '')), ['PAID', 'RECEIVED'])) {
                $rec = new Recebivel();
                $rec->setOperadoraId((string) ($slip['external_reference_id'] ?? ''))
                    ->setValorBruto((float) ($slip['amount'] ?? 0))
                    ->setValorLiquido((float) ($slip['amount'] ?? 0))
                    ->setDataRecebimento((string) ($slip['update_date'] ?? ''))
                    ->setStatus('LIQUIDADO');
                $lista[] = $rec;
            }
        }
        return $lista;
    }

    /** @inheritDoc */
    public function estornar(string $id, int|float $valor): Cobranca
    {
        throw new CANNALGatewaysException('Estorno financeiro de CC não suportado via REST público nesta versão (Utilize o Portal).');
    }

    /** @inheritDoc */
    public function reprocessarCobrancaRecusada(Cliente &$c, Pedido $p, Cartao|string $ca, ?array $o = null): Cobranca
    {
        // Fallback: Tenta autorizar uma nova transação.
        return (is_string($ca) || $ca instanceof Cartao) ? $this->credito($c, $p, $ca) : $this->bolepix($c, $p);
    }

    /**
     * Tokeniza dados brutos do cartão via chave pública RSA do C6.
     * Retorna card_hash no formato {key_id}:{base64_encrypted}.
     */
    private function tokenizeCard(Cartao $cartao): string
    {
        try {
            $keyData = $this->gerarChavePublica();
        } catch (\Throwable $e) {
            throw new CANNALGatewaysException(
                'C6: endpoint de chave pública indisponível (' . $e->getMessage() . '). ' .
                'Para testes de cartão no C6, gere o card_hash via SDK JS do C6 e informe-o como ID do Cartão.'
            );
        }

        $keyId  = (string) ($keyData['key_id'] ?? $keyData['id'] ?? '');
        $pubKey = (string) ($keyData['public_key'] ?? $keyData['key'] ?? '');

        if ($pubKey === '') {
            throw new CANNALGatewaysException('C6: Chave pública não encontrada na resposta do endpoint de tokenização.');
        }

        $cardJson = (string) json_encode([
            'number'          => $this->cleanDocument((string) $cartao->getNumero()),
            'holder_name'     => $cartao->getNome(),
            'expiration_date' => str_pad((string) $cartao->getVencimentoMes(), 2, '0', STR_PAD_LEFT) . '/' . substr((string) $cartao->getVencimentoAno(), -2),
            'security_code'   => $cartao->getCodigo(),
        ]);

        $encrypted = '';
        if (!openssl_public_encrypt($cardJson, $encrypted, $pubKey, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw new CANNALGatewaysException('C6: Falha ao encriptar dados do cartão com a chave pública.');
        }

        return $keyId . ':' . base64_encode($encrypted);
    }

    // Payer para v1/checkouts/authorize (cartão): phone_number + address com street/number
    private function buildC6Payer(Cliente $cliente): array
    {
        $celular = $this->cleanDocument((string) $cliente->getCelular());

        return [
            'name'         => $this->limitText((string) $cliente->getNome(), 40),
            'tax_id'       => $this->cleanDocument((string) $cliente->getCpf()),
            'email'        => $this->limitText((string) $cliente->getEmail(), 70),
            'phone_number' => strlen($celular) >= 11 ? $celular : '00000000000',
            'address'      => [
                'street'   => $this->limitText((string) $cliente->getEndereco(), 60),
                'number'   => (int) ($this->cleanDocument((string) $cliente->getEnderecoNumero()) ?: 0),
                'city'     => $this->limitText((string) $cliente->getEnderecoCidade(), 40),
                'state'    => strtoupper(substr((string) $cliente->getEnderecoEstado(), 0, 2)),
                'zip_code' => str_pad(substr($this->cleanDocument((string) $cliente->getEnderecoCep()), 0, 8), 8, '0', STR_PAD_LEFT),
            ],
        ];
    }

    // Payer para v2/bank_slips (pix/bolepix): sem phone_number; address usa campo "address" (linha única)
    private function buildC6PayerBankSlip(Cliente $cliente): array
    {
        $endereco = $this->limitText((string) $cliente->getEndereco(), 60);
        $numero   = $this->cleanDocument((string) $cliente->getEnderecoNumero());
        $linha    = $numero ? $endereco . ', ' . $numero : $endereco;

        return [
            'name'    => $this->limitText((string) $cliente->getNome(), 40),
            'tax_id'  => $this->cleanDocument((string) $cliente->getCpf()),
            'email'   => $this->limitText((string) $cliente->getEmail(), 70),
            'address' => [
                'address'      => $this->limitText($linha, 60),
                'neighborhood' => $this->limitText((string) $cliente->getEnderecoBairro(), 40) ?: 'Centro',
                'city'         => $this->limitText((string) $cliente->getEnderecoCidade(), 40),
                'state'        => strtoupper(substr((string) $cliente->getEnderecoEstado(), 0, 2)),
                'zip_code'     => str_pad(substr($this->cleanDocument((string) $cliente->getEnderecoCep()), 0, 8), 8, '0', STR_PAD_LEFT),
            ],
        ];
    }
}
