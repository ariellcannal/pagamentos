<?php

declare(strict_types=1);

namespace CANNAL\Factory;

use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use CANNAL\Interfaces\WebhookProcessorInterface;

/**
 * Fábrica responsável por detectar o emissor de um Webhook e
 * rotear o payload para o processador de domínio correto (Pagarme, Asaas, etc).
 */
class WebhookFactory
{
    /** @var array<string, WebhookProcessorInterface> */
    private array $processors = [];

    public function __construct(private readonly WebhookSecurityValidator $validator) {}

    /**
     * Registra um processador de webhook específico para um banco.
     *
     * @param string $banco Identificador do banco.
     * @param WebhookProcessorInterface $processor Classe responsável pelo processamento.
     * @return self
     */
    public function registrar(string $banco, WebhookProcessorInterface $processor): self
    {
        $this->processors[strtolower($banco)] = $processor;
        return $this;
    }

    /**
     * Orquestra a detecção, validação de segurança e processamento do Webhook.
     *
     * @param array $payload Corpo da requisição decodificado.
     * @param array<string, string> $headers Cabeçalhos HTTP.
     * @param string $rawPayload Corpo da requisição bruto (para HMAC).
     * @return array{'banco': string, 'transacao': Cobranca} Resultado contendo o banco e a transação tratada.
     * @throws CANNALGatewaysException Em falhas de segurança ou processador inexistente.
     */
    public function processar(array $payload, array $headers = [], string $rawPayload = ''): array
    {
        $banco = $this->detectarBanco($payload, $headers);

        if (!isset($this->processors[$banco])) {
            throw new CANNALGatewaysException('Nenhum processador de webhook registrado para ' . $banco);
        }

        $this->validator->validar($banco, $headers, $rawPayload);

        $cobranca = $this->processors[$banco]->process($payload, $headers);
        if (!$cobranca instanceof Cobranca) {
            throw new CANNALGatewaysException('O processador de webhook retornou um tipo inválido para ' . $banco);
        }

        return [
            'banco' => $banco,
            'transacao' => $cobranca,
        ];
    }

    /**
     * Heurística para descobrir de qual Gateway o webhook se originou
     * baseando-se em chaves de array e headers.
     *
     * @param array $payload
     * @param array<string, string> $headers
     * @return string Nome do banco em lowercase.
     * @throws CANNALGatewaysException Se a origem for irreconhecível.
     */
    public function detectarBanco(array $payload, array $headers): string
    {
        $headersLower = array_change_key_case($headers, CASE_LOWER);
        $event = strtoupper((string) ($payload['event'] ?? ''));
        $type = strtolower((string) ($payload['type'] ?? ''));

        if (isset($headersLower['asaas-access-token']) || str_starts_with($event, 'PAYMENT_')) {
            return 'asaas';
        }

        if (
            isset($headersLower['x-c6-signature'])
            || isset($payload['information'])
            || strtolower((string) ($payload['operadora'] ?? '')) === 'c6'
        ) {
            return 'c6';
        }

        if (
            isset($headersLower['x-inter-signature'])
            || isset($payload['cobranca'])
            || strtolower((string) ($payload['operadora'] ?? '')) === 'inter'
        ) {
            return 'inter';
        }

        $eventId = (string) ($payload['id'] ?? '');
        if (
            isset($headersLower['x-hub-signature'])
            || (str_starts_with($eventId, 'evt_') && (str_starts_with($type, 'charge.') || str_starts_with($type, 'order.')))
        ) {
            return 'stone';
        }

        throw new CANNALGatewaysException('Não foi possível detectar o banco de origem para este webhook.');
    }
}
