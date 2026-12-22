<?php

declare(strict_types=1);

namespace CANNAL\Factory;

/**
 * Entidade de configuração para regras de segurança dos Webhooks.
 */
class WebhookSecurityConfig
{
    /**
     * @param array<string, string> $tokens Mapeamento Banco -> Token estático esperado no header.
     * @param array<string, string> $signatureKeys Mapeamento Banco -> Chave secreta para validação HMAC.
     * @param array<string, array<int, string>> $allowIps Mapeamento Banco -> Lista de IPs autorizados.
     * @param int $maxTimestampSkew Janela de tempo (segundos) permitida para evitar ataques de replay (Padrão 300s).
     */
    public function __construct(
        private readonly array $tokens = [],
        private readonly array $signatureKeys = [],
        private readonly array $allowIps = [],
        private readonly int $maxTimestampSkew = 300
    ) {}

    public function getToken(string $banco): ?string
    {
        return $this->tokens[$banco] ?? null;
    }
    public function getSignatureKey(string $banco): ?string
    {
        return $this->signatureKeys[$banco] ?? null;
    }
    public function getAllowIps(string $banco): array
    {
        return $this->allowIps[$banco] ?? [];
    }
    public function getMaxTimestampSkew(): int
    {
        return $this->maxTimestampSkew;
    }
}
