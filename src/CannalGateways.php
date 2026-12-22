<?php

declare(strict_types=1);

namespace CANNAL;

use CANNAL\DTO\CredenciaisAutenticacao;
use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use CANNAL\Factory\BancoFactory;
use CANNAL\Factory\WebhookFactory;
use CANNAL\Factory\WebhookSecurityConfig;
use CANNAL\Factory\WebhookSecurityValidator;
use CANNAL\Gateways\AbstractGateway;
use CANNAL\Gateways\Mappers\AsaasMapper;
use CANNAL\Gateways\Mappers\C6Mapper;
use CANNAL\Gateways\Mappers\InterMapper;
use CANNAL\Gateways\Mappers\StoneMapper;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Facade Principal da Biblioteca.
 * Centraliza a inicialização de um único Gateway e a orquestração de webhooks.
 */
class CannalGateways
{
    /** @var AbstractGateway|null Instância ativa do gateway */
    private ?AbstractGateway $gateway = null;

    /** @var WebhookFactory Fábrica gerenciadora de Webhooks */
    private WebhookFactory $webhookFactory;

    /**
     * Inicializa a biblioteca vinculada a um banco específico.
     *
     * @param CredenciaisAutenticacao|null $credenciais DTO com as chaves do banco. Pode ser nulo se o objetivo for apenas processar webhooks genéricos.
     * @param WebhookSecurityConfig|null $webhookSecurityConfig Regras de segurança (IPs, Signatures).
     * @param LoggerInterface|null $logger Logger global.
     */
    public function __construct(
        ?CredenciaisAutenticacao $credenciais = null,
        ?WebhookSecurityConfig $webhookSecurityConfig = null,
        ?LoggerInterface $logger = null
    ) {
        $logger = $logger ?? new NullLogger();

        // Se o usuário passou as credenciais, a lib já inicializa o banco ativo.
        if ($credenciais !== null) {
            $this->gateway = BancoFactory::criar($credenciais, $logger);
        }

        $validator = new WebhookSecurityValidator($webhookSecurityConfig ?? new WebhookSecurityConfig());
        $this->webhookFactory = new WebhookFactory($validator);

        // Registro de processadores padrão de webhooks
        $this->webhookFactory
            ->registrar('stone', new \CANNAL\Gateways\Webhooks\StoneWebhookProcessor($logger))
            ->registrar('asaas', new \CANNAL\Gateways\Webhooks\AsaasWebhookProcessor($logger))
            ->registrar('c6', new \CANNAL\Gateways\Webhooks\C6WebhookProcessor($logger))
            ->registrar('inter', new \CANNAL\Gateways\Webhooks\InterWebhookProcessor($logger));
    }

    /**
     * Retorna a instância do gateway já configurada e pronta para uso.
     *
     * @return AbstractGateway|\CANNAL\Interfaces\CobrancaInterface|\CANNAL\Interfaces\ClientesInterface|\CANNAL\Interfaces\CartaoInterface
     * @throws CANNALGatewaysException Se as credenciais não foram fornecidas no construtor.
     */
    public function gateway(): AbstractGateway
    {
        if ($this->gateway === null) {
            throw new CANNALGatewaysException('Nenhum banco foi configurado. Você deve passar a classe CredenciaisAutenticacao no construtor para usar esta função.');
        }

        return $this->gateway;
    }

    /**
     * Processa um webhook recebido externamente, identifica a operadora, aplica a segurança
     * e o mapeia para a Entidade Cobranca padronizada da aplicação.
     *
     * @param array $payload Corpo JSON decodificado.
     * @param array<string, string> $headers Cabeçalhos HTTP para validação.
     * @param string $rawPayload Corpo bruto para validação HMAC.
     * @return Cobranca Entidade de Cobrança com os status normalizados pelo Mapper do banco.
     * @throws CANNALGatewaysException Em falhas de segurança ou processamento.
     */
    public function webhook(?array $payload = null, ?array $headers = null, ?string $rawPayload = null): Cobranca
    {
        $resultado = $this->webhookFactory->processar($payload ?? [], $headers ?? [], $rawPayload ?? '');
        $banco = $resultado['banco'];
        $cobranca = $resultado['transacao'];

        $mapper = match ($banco) {
            'stone' => new StoneMapper(),
            'asaas' => new AsaasMapper(),
            'c6' => new C6Mapper(),
            'inter' => new InterMapper(),
            default => throw new CANNALGatewaysException('Mapper de webhook não encontrado para ' . $banco),
        };

        return $mapper->mapearCobranca($cobranca, null, null, $banco);
    }
}
