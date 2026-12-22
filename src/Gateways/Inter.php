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
use CANNAL\Gateways\Mappers\InterMapper;

/**
 * Integração com o Banco Inter (APIs de Cobrança BaaS).
 */
class Inter extends AbstractGateway implements CobrancaInterface
{
    private string $clientSecret;
    private ?string $certificatePath;
    private ?string $certificatePassword;
    private ?InterMapper $mapper = null;
    private function mapper(): InterMapper { return $this->mapper ??= new InterMapper(); }

    public function __construct(string $key, ?string $nome = null, ?\Psr\Log\LoggerInterface $logger = null, ?string $clientSecret = null, ?string $certificatePath = null, ?string $certificatePassword = null, bool $sandbox = true)
    {
        parent::__construct($key, $nome, $logger, $sandbox);
        $this->clientSecret = $clientSecret ?? '';
        $this->certificatePath = $certificatePath;
        $this->certificatePassword = $certificatePassword;
    }

    protected function getDefaultName(): string
    {
        return 'Inter';
    }
    protected function getBaseUrl(): string
    {
        return $this->sandbox ? 'https://cdpj-sandbox.partners.uatinter.co/' : 'https://cdpj.partners.bancointer.com.br/';
    }

    private function getHeaders(): array
    {
        $headers = ['X-Client-Id' => $this->key, 'X-Client-Secret' => $this->clientSecret];
        $contaCorrente = trim((string) getenv('INTER_CONTA_CORRENTE'));
        if ($contaCorrente !== '') $headers['x-conta-corrente'] = $contaCorrente;
        return $headers;
    }

    private function getExtraOptions(): array
    {
        $options = [];
        if ($this->certificatePath) $options['cert'] = $this->certificatePassword ? [$this->certificatePath, $this->certificatePassword] : $this->certificatePath;
        return $options;
    }

    /** @inheritDoc */
    public function credito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca
    {
        throw new CANNALGatewaysException('Banco Inter não suporta processamento de cartão de crédito.');
    }

    /** @inheritDoc */
    public function debito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca
    {
        throw new CANNALGatewaysException('Banco Inter não suporta débito.');
    }
    /**
     * Gera uma cobrança exclusiva via Pix no Banco Inter (API v3).
     *
     * @param Cliente &$cliente Entidade do cliente pagador.
     * @param Pedido $pedido Dados financeiros do pedido.
     * @return Cobranca Entidade com Copia e Cola e QR Code Base64 populados nativamente.
     * @throws CANNALGatewaysException Em caso de falha mTLS ou erros de validação.
     */
    public function pix(Cliente &$cliente, Pedido $pedido): Cobranca
    {
        $payload = [
            'seuNumero' => (string) $pedido->getId(),
            'valorNominal' => (float) $pedido->getValor(),
            'dataVencimento' => date('Y-m-d', strtotime('+1 day')),
            'pagador' => [
                'cpfCnpj' => $this->cleanDocument((string) $cliente->getCpf()),
                'nome' => $this->limitText((string) $cliente->getNome(), 40),
                'email' => $this->limitText((string) $cliente->getEmail(), 50),
            ],
        ];

        $response = $this->makeRequest('POST', 'cobranca/v3/cobrancas', $payload, $this->getHeaders(), $this->getExtraOptions());
        return InterMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /** @inheritDoc */
    public function bolepix(Cliente &$cliente, Pedido $pedido): Cobranca
    {
        $payload = [
            'seuNumero' => (string) $pedido->getId(),
            'valorNominal' => (float) $pedido->getValor(),
            'dataVencimento' => date('Y-m-d', strtotime('+7 day')),
            'pagador' => [
                'cpfCnpj' => $this->cleanDocument((string) $cliente->getCpf()),
                'nome' => $this->limitText((string) $cliente->getNome(), 40),
                'email' => $this->limitText((string) $cliente->getEmail(), 50),
            ],
        ];
        $response = $this->makeRequest('POST', 'cobranca/v3/cobrancas', $payload, $this->getHeaders(), $this->getExtraOptions());
        return InterMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /** @inheritDoc */
    public function recorrencia(Cliente &$cliente, Pedido $pedido, string $formaCobranca, Cartao|string|null $cartao = null, ?array $opcoes = null): Cobranca
    {
        throw new CANNALGatewaysException('Banco Inter não possui motor de recorrência.');
    }
    /** @inheritDoc */
    public function pixAutomatico(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca
    {
        throw new CANNALGatewaysException('Pix Automático não disponibilizado na API de Integração Pública V3.');
    }

    /** @inheritDoc */
    public function linkPagamento(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca
    {
        throw new CANNALGatewaysException('O Banco Inter (API BaaS) não hospeda páginas de Checkout. Você deve exibir o Bolepix renderizado no seu próprio frontend.');
    }

    /** @inheritDoc */
    public function estornar(string $idCobranca, int|float $valor): Cobranca
    {
        $payload = ['valor' => (float) $valor];
        $response = $this->makeRequest('POST', "cobranca/v3/cobrancas/{$idCobranca}/cancelar", $payload, $this->getHeaders(), $this->getExtraOptions());
        $cobranca = InterMapper::map($response, null, $this->ultimaResposta());
        $cobranca->setValorCancelado((float) $valor);
        return $cobranca;
    }

    /** @inheritDoc */
    public function cancelar(string $idCobranca): bool
    {
        $this->makeRequest('POST', "cobranca/v3/cobrancas/{$idCobranca}/cancelar", null, $this->getHeaders(), $this->getExtraOptions());
        return true;
    }

    /** @inheritDoc */
    public function cobranca(string $id): ?Cobranca
    {
        $response = $this->makeRequest('GET', "cobranca/v3/cobrancas/{$id}", null, $this->getHeaders(), $this->getExtraOptions());
        return InterMapper::map($response);
    }

    /** @inheritDoc */
    public function cobrancas(array $filtros = []): array
    {
        $queryString = http_build_query(array_merge([
            'dataInicial' => date('Y-m-d', strtotime('-30 days')),
            'dataFinal' => date('Y-m-d')
        ], $filtros));
        $response = $this->makeRequest('GET', "cobranca/v3/cobrancas?{$queryString}", null, $this->getHeaders(), $this->getExtraOptions());
        $lista = [];
        foreach ($response['cobrancas'] ?? [] as $cob) {
            $lista[] = InterMapper::map($cob);
        }
        return $lista;
    }

    /** @inheritDoc */
    public function recebivel(int $charge_id): ?Recebivel
    {
        // Fallback: Consulta a cobrança. Se "RECEBIDO", extrai os dados financeiros.
        $response = $this->makeRequest('GET', "cobranca/v3/cobrancas/{$charge_id}", null, $this->getHeaders(), $this->getExtraOptions());
        if (!in_array(strtoupper((string) ($response['situacao'] ?? '')), ['RECEBIDO', 'PAGO', 'LIQUIDADO'])) return null;

        $rec = new Recebivel();
        return $rec->setOperadoraId((string) ($response['codigoSolicitacao'] ?? ''))
            ->setValorBruto((float) ($response['valorNominal'] ?? 0))
            ->setValorLiquido((float) ($response['valorRecebido'] ?? $response['valorNominal'] ?? 0))
            ->setDataRecebimento((string) ($response['dataHoraSituacao'] ?? ''))
            ->setStatus('LIQUIDADO');
    }

    /** @inheritDoc */
    public function recebiveis(string $charge_id = null, int $parcela_id = null, string $status = null, int $days = null): ?array
    {
        // Fallback: Varre as cobranças no período e extrai apenas as pagas como Recebíveis
        $filtros = ['dataInicial' => date('Y-m-d', strtotime('-' . ($days ?? 30) . ' days')), 'dataFinal' => date('Y-m-d')];
        $queryString = http_build_query($filtros);
        $response = $this->makeRequest('GET', "cobranca/v3/cobrancas?{$queryString}", null, $this->getHeaders(), $this->getExtraOptions());

        $lista = [];
        foreach ($response['cobrancas'] ?? [] as $cob) {
            if (in_array(strtoupper((string) ($cob['situacao'] ?? '')), ['RECEBIDO', 'PAGO'])) {
                $rec = new Recebivel();
                $rec->setOperadoraId((string) ($cob['codigoSolicitacao'] ?? ''))
                    ->setValorBruto((float) ($cob['valorNominal'] ?? 0))
                    ->setValorLiquido((float) ($cob['valorRecebido'] ?? $cob['valorNominal'] ?? 0))
                    ->setDataRecebimento((string) ($cob['dataHoraSituacao'] ?? ''))
                    ->setStatus('LIQUIDADO');
                $lista[] = $rec;
            }
        }
        return $lista;
    }

    /** @inheritDoc */
    public function reprocessarCobrancaRecusada(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao, ?array $opcoes = null): Cobranca
    {
        // Fallback: Boletos e Pix recusados (vencidos) requerem nova emissão nativamente no Inter.
        return $this->bolepix($cliente, $pedido);
    }
}
