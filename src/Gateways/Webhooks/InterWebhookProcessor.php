<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Webhooks;

use CANNAL\Interfaces\WebhookProcessorInterface;
use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use Psr\Log\LoggerInterface;

/**
 * Processador de Webhooks do Banco Inter.
 * Processa notificações sobre liquidação ou baixa de Boletos e Pix.
 */
class InterWebhookProcessor implements WebhookProcessorInterface
{
    public function __construct(private readonly LoggerInterface $logger) {}

    /**
     * Processa o payload do Webhook recebido do Banco Inter.
     * O Inter costuma enviar webhooks em lotes, portanto processamos o node específico.
     *
     * @param array $payload O corpo da requisição decodificado.
     * @param array<string, string> $headers Cabeçalhos HTTP da requisição.
     * @return Cobranca A entidade de Cobranca mapeada.
     * @throws CANNALGatewaysException Se não encontrar a estrutura de cobrança no body.
     */
    public function process(array $payload, array $headers): Cobranca
    {
        // Em Webhooks individuais ou arrays de cobrança do Inter
        $dadosCobranca = $payload['cobranca'] ?? (isset($payload[0]['cobranca']) ? $payload[0]['cobranca'] : $payload);

        $codigoSolicitacao = $dadosCobranca['codigoSolicitacao'] ?? $dadosCobranca['txid'] ?? null;

        if ($codigoSolicitacao === null) {
            throw new CANNALGatewaysException("Payload do Inter inválido: 'codigoSolicitacao' não encontrado.");
        }

        $situacao = (string) ($dadosCobranca['situacao'] ?? $dadosCobranca['status'] ?? 'UNKNOWN');
        $this->logger->info("Webhook Banco Inter recebido: ID={$codigoSolicitacao}, Situação={$situacao}");

        $cobranca = (new Cobranca())
            ->setOperadora('Inter')
            ->setOperadoraId((string) $codigoSolicitacao)
            ->setOperadoraStatus($situacao)
            ->setValorBruto((float) ($dadosCobranca['valorTotalRecebido'] ?? $dadosCobranca['valorNominal'] ?? $dadosCobranca['valor'] ?? 0.0))
            ->setDataVencimento((string) ($dadosCobranca['dataVencimento'] ?? null))
            ->setConfirmada(in_array(strtoupper($situacao), ['RECEBIDO', 'PAGO', 'LIQUIDADO'], true));

        if ($cobranca->isConfirmada()) {
            $cobranca->setDataPagamento((string) ($dadosCobranca['dataHoraPagamento'] ?? $dadosCobranca['dataSituacao'] ?? null));
        }

        if (in_array(strtoupper($situacao), ['CANCELADO', 'EXPIRADO', 'BAIXADO'], true)) {
            $cobranca->setDataCancelamento((string) ($dadosCobranca['dataHoraSituacao'] ?? null));
            $cobranca->setConfirmada(false);
        }

        // Tenta inferir se é Pix ou Boleto com base no payload
        if (isset($dadosCobranca['pix']) || isset($dadosCobranca['txid'])) {
            $cobranca->setFormaPagamento('pix');
        } elseif (isset($dadosCobranca['linhaDigitavel'])) {
            $cobranca->setFormaPagamento('boleto');
        }

        return $cobranca;
    }
}
