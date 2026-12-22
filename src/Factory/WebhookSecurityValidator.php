<?php

declare(strict_types=1);

namespace CANNAL\Factory;

use CANNAL\Exceptions\CANNALGatewaysException;

/**
 * Validador responsável por interceptar chamadas de Webhook e
 * garantir a autenticidade da operadora (IP, Signature, Tokens).
 */
class WebhookSecurityValidator
{
    public function __construct(private readonly WebhookSecurityConfig $config) {}

    /**
     * Executa a cadeia de validação de segurança.
     *
     * @param string $banco Nome do banco detectado.
     * @param array<string, string> $headers Headers HTTP recebidos no Webhook.
     * @param string $rawPayload Corpo bruto da requisição (Raw JSON) para validação de assinatura.
     * @throws CANNALGatewaysException Se a requisição falhar em qualquer camada de segurança.
     */
    public function validar(string $banco, array $headers, string $rawPayload = ''): void
    {
        $this->validarToken($banco, $headers);
        $this->validarTimestamp($headers);
        $this->validarSignature($banco, $headers, $rawPayload);
        $this->validarIp($banco, $headers);
    }

    private function validarToken(string $banco, array $headers): void
    {
        $tokenEsperado = $this->config->getToken($banco);
        if ($tokenEsperado === null || $tokenEsperado === '') return;

        $tokenRecebido = $headers['X-Webhook-Token'] ?? $headers['x-webhook-token'] ?? null;
        if ($tokenRecebido !== $tokenEsperado) {
            throw new CANNALGatewaysException('Token de webhook inválido para ' . $banco);
        }
    }

    private function validarTimestamp(array $headers): void
    {
        $timestamp = $headers['X-Webhook-Timestamp'] ?? $headers['x-webhook-timestamp'] ?? null;
        if ($timestamp === null || $timestamp === '') return;

        $agora = time();
        if (abs($agora - (int)$timestamp) > $this->config->getMaxTimestampSkew()) {
            throw new CANNALGatewaysException('Timestamp do webhook fora da janela permitida (Replay Attack).');
        }
    }

    private function validarSignature(string $banco, array $headers, string $rawPayload): void
    {
        $signatureKey = $this->config->getSignatureKey($banco);
        if ($signatureKey === null || $signatureKey === '' || $rawPayload === '') return;

        $assinatura = $headers['X-Webhook-Signature'] ?? $headers['x-webhook-signature'] ?? null;
        if ($assinatura === null || $assinatura === '') {
            throw new CANNALGatewaysException('Assinatura ausente no webhook para ' . $banco);
        }

        $esperada = hash_hmac('sha256', $rawPayload, $signatureKey);
        $normalizada = str_starts_with($assinatura, 'sha256=') ? substr($assinatura, 7) : $assinatura;

        if (!hash_equals($esperada, $normalizada)) {
            throw new CANNALGatewaysException('Assinatura HMAC inválida para o webhook de ' . $banco);
        }
    }

    private function validarIp(string $banco, array $headers): void
    {
        $ipsPermitidos = $this->config->getAllowIps($banco);
        if ($ipsPermitidos === []) return;

        $ipOrigem = $headers['X-Forwarded-For'] ?? $headers['x-forwarded-for'] ?? $headers['Remote-Addr'] ?? $headers['remote-addr'] ?? null;
        if ($ipOrigem === null || $ipOrigem === '') {
            throw new CANNALGatewaysException('IP de origem não informado no webhook.');
        }

        $ipOrigem = trim(explode(',', $ipOrigem)[0]);

        if (!in_array($ipOrigem, $ipsPermitidos, true)) {
            throw new CANNALGatewaysException('IP não autorizado para webhook do banco ' . $banco);
        }
    }
}
