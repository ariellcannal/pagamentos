<?php

declare(strict_types=1);

namespace CANNAL\Gateways;

use CANNAL\Interfaces\CobrancaInterface;
use CANNAL\Interfaces\ClientesInterface;
use CANNAL\Interfaces\CartaoInterface;
use CANNAL\Entities\Cartao;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Entities\Recebivel;
use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use CANNAL\Gateways\Mappers\AsaasMapper;

/**
 * Integração com o Gateway Asaas utilizando a arquitetura centralizada.
 */
class Asaas extends AbstractGateway implements CobrancaInterface, ClientesInterface, CartaoInterface
{
    protected function getDefaultName(): string
    {
        return 'Asaas';
    }

    protected function getBaseUrl(): string
    {
        return filter_var(getenv('ASAAS_SANDBOX') ?: $this->sandbox, FILTER_VALIDATE_BOOL)
            ? 'https://api-sandbox.asaas.com/v3'
            : 'https://api.asaas.com/v3';
    }

    private function getHeaders(): array
    {
        return ['access_token' => $this->key];
    }

    /** @inheritDoc */
    public function criarCliente(Cliente $cliente): Cliente
    {
        $data = array_filter([
            'name' => $cliente->getNome(),
            'email' => $cliente->getEmail(),
            'phone' => $cliente->getCelular(),
            'cpfCnpj' => $this->cleanDocument((string) $cliente->getCpf()),
        ]);
        $response = $this->makeRequest('POST', 'customers', $data, $this->getHeaders());
        if (isset($response['id'])) $cliente->setIdOperadora((string) $response['id']);
        return $cliente;
    }

    /** @inheritDoc */
    public function atualizarCliente(Cliente $cliente): Cliente
    {
        if (!$cliente->getIdOperadora()) return $this->criarCliente($cliente);
        $data = array_filter([
            'name' => $cliente->getNome(),
            'email' => $cliente->getEmail(),
            'phone' => $cliente->getCelular(),
            'cpfCnpj' => $this->cleanDocument((string) $cliente->getCpf()),
        ]);
        $this->makeRequest('PUT', "customers/{$cliente->getIdOperadora()}", $data, $this->getHeaders());
        return $cliente;
    }

    /** @inheritDoc */
    public function cliente(string $id): Cliente
    {
        $response = $this->makeRequest('GET', "customers/{$id}", null, $this->getHeaders());
        $cliente = new Cliente();
        $cliente->setIdOperadora((string) $response['id'])
            ->setNome((string) $response['name'])
            ->setEmail((string) $response['email']);
        return $cliente;
    }

    /** @inheritDoc */
    public function credito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca
    {
        $this->atualizarCliente($cliente);
        $creditCardData = $cartao instanceof Cartao ? [
            'holderName' => $cartao->getNome(),
            'number' => $this->cleanDocument((string) $cartao->getNumero()),
            'expiryMonth' => $cartao->getVencimentoMes(),
            'expiryYear' => $cartao->getVencimentoAno(),
            'ccv' => $cartao->getCodigo(),
        ] : ['creditCardToken' => $cartao];

        $payload = [
            'customer' => $cliente->getIdOperadora(),
            'billingType' => 'CREDIT_CARD',
            'value' => (float) $pedido->getValor(),
            'description' => $this->limitText((string) $pedido->getDescricaoFatura(), 255),
            'dueDate' => date('Y-m-d', strtotime('+7 days')),
            'creditCard' => $creditCardData,
        ];
        $response = $this->makeRequest('POST', 'payments', $payload, $this->getHeaders());
        return AsaasMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /** @inheritDoc */
    public function debito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca
    {
        throw new CANNALGatewaysException('Asaas não suporta débito direto via API nesta modalidade.');
    }

    /**
     * Gera uma cobrança exclusiva via Pix no Asaas.
     * Realiza a chamada primária de criação e uma secundária para capturar o payload EMV e QrCode Base64.
     *
     * @param Cliente &$cliente Referência do cliente pagador.
     * @param Pedido $pedido Dados do pedido financeiro.
     * @return Cobranca Entidade com Copia e Cola e imagem do QR Code populados.
     * @throws CANNALGatewaysException Em caso de falha de conexão ou dados inválidos.
     */
    public function pix(Cliente &$cliente, Pedido $pedido): Cobranca
    {
        $this->atualizarCliente($cliente);

        $payload = [
            'customer' => $cliente->getIdOperadora(),
            'billingType' => 'PIX',
            'value' => (float) $pedido->getValor(),
            'description' => $this->limitText((string) $pedido->getDescricaoFatura(), 255),
            'dueDate' => date('Y-m-d', strtotime('+1 day')),
        ];

        $response = $this->makeRequest('POST', 'payments', $payload, $this->getHeaders());
        $cobranca = AsaasMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);

        // Chamada secundária para extrair o Copia e Cola (EMV) e Base64 nativos do Asaas
        if ($cobranca->getOperadoraId()) {
            try {
                $pixData = $this->makeRequest('GET', "payments/{$cobranca->getOperadoraId()}/pixQrCode", null, $this->getHeaders());
                $cobranca->setPixCopiaECola(isset($pixData['payload']) ? (string) $pixData['payload'] : null);
                if (isset($pixData['encodedImage'])) {
                    $cobranca->setPixQrCode('data:image/png;base64,' . (string) $pixData['encodedImage']);
                }
            } catch (\Throwable $e) {
                $this->logger->warning('Falha ao capturar QR Code do Pix Asaas: ' . $e->getMessage());
            }
        }

        return $cobranca;
    }

    /** @inheritDoc */
    public function bolepix(Cliente &$cliente, Pedido $pedido): Cobranca
    {
        $this->atualizarCliente($cliente);
        $payload = [
            'customer' => $cliente->getIdOperadora(),
            'billingType' => 'BOLETO', // Asaas acopla o QR Code Pix nativamente no PDF.
            'value' => (float) $pedido->getValor(),
            'description' => $this->limitText((string) $pedido->getDescricaoFatura(), 255),
            'dueDate' => date('Y-m-d', strtotime('+7 days')),
        ];
        $response = $this->makeRequest('POST', 'payments', $payload, $this->getHeaders());
        return AsaasMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /** @inheritDoc */
    public function linkPagamento(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca
    {
        $this->atualizarCliente($cliente);
        $payload = [
            'customer' => $cliente->getIdOperadora(),
            'billingType' => 'UNDEFINED', // Delega a escolha do método de pagamento ao cliente no Checkout.
            'value' => (float) $pedido->getValor(),
            'description' => $this->limitText((string) $pedido->getDescricaoFatura(), 255),
            'dueDate' => date('Y-m-d', strtotime('+7 days')),
        ];
        $response = $this->makeRequest('POST', 'payments', $payload, $this->getHeaders());
        $cobranca = AsaasMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);

        if (isset($response['invoiceUrl'])) {
            $cobranca->setLinkPagamento((string) $response['invoiceUrl']);
        }
        return $cobranca;
    }

    /** @inheritDoc */
    public function recorrencia(Cliente &$cliente, Pedido $pedido, string $formaCobranca, Cartao|string|null $cartao = null, ?array $opcoes = null): Cobranca
    {
        $this->atualizarCliente($cliente);
        $payload = [
            'customer' => $cliente->getIdOperadora(),
            'billingType' => strtoupper($formaCobranca) === 'PIX' ? 'PIX' : (strtoupper($formaCobranca) === 'BOLETO' ? 'BOLETO' : 'CREDIT_CARD'),
            'value' => (float) $pedido->getValor(),
            'nextDueDate' => date('Y-m-d', strtotime('+1 day')),
            'cycle' => $opcoes['ciclo'] ?? 'MONTHLY',
            'description' => $this->limitText((string) $pedido->getDescricaoFatura(), 255),
        ];

        if ($payload['billingType'] === 'CREDIT_CARD' && $cartao) {
            $payload['creditCard'] = $cartao instanceof Cartao ? [
                'holderName' => $cartao->getNome(),
                'number' => $this->cleanDocument((string) $cartao->getNumero()),
                'expiryMonth' => $cartao->getVencimentoMes(),
                'expiryYear' => $cartao->getVencimentoAno(),
                'ccv' => $cartao->getCodigo(),
            ] : ['creditCardToken' => $cartao];
        }
        $response = $this->makeRequest('POST', 'subscriptions', $payload, $this->getHeaders());
        return AsaasMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente)->setFormaPagamento('recorrencia');
    }

    /** @inheritDoc */
    public function pixAutomatico(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca
    {
        // Fallback Inteligente: Roteia para o módulo de Assinatura via Pix
        return $this->recorrencia($cliente, $pedido, 'PIX', null, $opcoes);
    }

    /** @inheritDoc */
    public function estornar(string $idCobranca, int|float $valor): Cobranca
    {
        $payload = ['value' => (float) $valor];
        $response = $this->makeRequest('POST', "payments/{$idCobranca}/refund", $payload, $this->getHeaders());
        $cobranca = new Cobranca();
        return $cobranca->setOperadoraID((string) $response['id'])->setOperadoraStatus('refunded')
            ->setValorCancelado((float) $valor)->setOperadora('Asaas')
            ->setConfirmada(true);
    }

    /** @inheritDoc */
    public function cancelar(string $idCobranca): bool
    {
        $response = $this->makeRequest('DELETE', "payments/{$idCobranca}", null, $this->getHeaders());
        return $response['deleted'] ?? false;
    }

    /** @inheritDoc */
    public function cobranca(string $id): ?Cobranca
    {
        $response = $this->makeRequest('GET', "payments/{$id}", null, $this->getHeaders());
        return AsaasMapper::map($response);
    }

    /** @inheritDoc */
    public function cobrancas(array $filtros = []): array
    {
        $queryString = http_build_query($filtros);
        $response = $this->makeRequest('GET', "payments?{$queryString}", null, $this->getHeaders());
        $lista = [];
        foreach ($response['data'] ?? [] as $payment) {
            $lista[] = AsaasMapper::map($payment);
        }
        return $lista;
    }

    /** @inheritDoc */
    public function recebivel(int $charge_id): ?Recebivel
    {
        $response = $this->makeRequest('GET', "payments/{$charge_id}", null, $this->getHeaders());
        $rec = new Recebivel();
        return $rec->setOperadoraId((string) $response['id'])
            ->setValorBruto((float) ($response['value'] ?? 0))
            ->setValorLiquido((float) ($response['netValue'] ?? 0))
            ->setDataRecebimento((string) ($response['creditDate'] ?? $response['clientPaymentDate'] ?? ''))
            ->setStatus((string) ($response['status'] ?? 'PENDING'));
    }

    /** @inheritDoc */
    public function recebiveis(string $charge_id = null, int $parcela_id = null, string $status = null, int $days = null): ?array
    {
        $filtros = [];
        if ($charge_id) $filtros['id'] = $charge_id;
        if ($status) $filtros['status'] = $status;
        $queryString = http_build_query($filtros);
        $response = $this->makeRequest('GET', "payments?{$queryString}", null, $this->getHeaders());

        $lista = [];
        foreach ($response['data'] ?? [] as $payment) {
            $rec = new Recebivel();
            $rec->setOperadoraId((string) $payment['id'])
                ->setValorBruto((float) ($payment['value'] ?? 0))
                ->setValorLiquido((float) ($payment['netValue'] ?? 0))
                ->setDataRecebimento((string) ($payment['creditDate'] ?? $payment['clientPaymentDate'] ?? ''))
                ->setStatus((string) ($payment['status'] ?? 'PENDING'));
            $lista[] = $rec;
        }
        return $lista;
    }

    /** @inheritDoc */
    public function salvarCartao(Cliente &$cliente, Cartao $cartao): Cartao
    {
        $this->atualizarCliente($cliente);
        $payload = [
            'customer' => $cliente->getIdOperadora(),
            'creditCard' => [
                'holderName' => $cartao->getNome(),
                'number' => $this->cleanDocument((string) $cartao->getNumero()),
                'expiryMonth' => $cartao->getVencimentoMes(),
                'expiryYear' => $cartao->getVencimentoAno(),
                'ccv' => $cartao->getCodigo()
            ],
            'creditCardHolderInfo' => [
                'name' => $cliente->getNome(),
                'email' => $cliente->getEmail(),
                'cpfCnpj' => $this->cleanDocument((string) $cliente->getCpf()),
                'postalCode' => $this->cleanDocument((string) $cliente->getEnderecoCep()),
                'addressNumber' => $this->cleanDocument((string) $cliente->getEnderecoNumero())
            ]
        ];
        $response = $this->makeRequest('POST', 'creditCards/tokenize', $payload, $this->getHeaders());
        if (isset($response['creditCardToken'])) $cartao->setId((string) $response['creditCardToken']);
        return $cartao;
    }

    /**
     * Remove o vínculo e Tokenização de um Cartão armazenado.
     *
     * @param Cliente $cliente Entidade Cliente contendo o ID da operadora.
     * @param Cartao $cartao Entidade Cartão contendo o ID/Token.
     * @return bool
     * @throws CANNALGatewaysException Sempre dispara exceção, alertando a limitação técnica do gateway.
     */
    public function deletarCartao(Cliente $cliente, Cartao $cartao): bool
    {
        if (!$cliente->getIdOperadora()) {
            throw new CANNALGatewaysException('O cliente informado não possui ID de operadora (Customer ID) vinculado no Asaas.');
        }

        if (!$cartao->getId()) {
            throw new CANNALGatewaysException('O cartão informado não possui um ID ou Token válido para exclusão.');
        }

        throw new CANNALGatewaysException('A API do Asaas não provê endpoint público para deleção de tokens de cartão avulsos via REST. O vínculo é gerido diretamente no painel ou atrelado à vida útil do cliente.');
    }

    /** @inheritDoc */
    public function listarCartoes(Cliente &$cliente): array
    {
        throw new CANNALGatewaysException('O Asaas não expõe listagem pública de cartões tokenizados vinculados.');
    }

    /** @inheritDoc */
    public function reprocessarCobrancaRecusada(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao, ?array $opcoes = null): Cobranca
    {
        // Fallback: Gera um novo pagamento autônomo ao invés de buscar um endpoint de Retry inexistente
        return $this->credito($cliente, $pedido, $cartao);
    }
}
