<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Webhooks;

use CANNAL\Interfaces\WebhookProcessorInterface;
use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use Psr\Log\LoggerInterface;

/**
 * Processador de Webhooks do Gateway Stone (V5).
 * Validações de HMAC (X-Hub-Signature) já são tratadas na Facade superior.
 */
class StoneWebhookProcessor implements WebhookProcessorInterface
{
    public function __construct(private readonly LoggerInterface $logger) {}

    /**
     * Processa o payload bruto do Webhook recebido do Pagar.me.
     *
     * @param array $payload O corpo da requisição decodificado (Geralmente contém 'type' e 'data').
     * @param array<string, string> $headers Cabeçalhos HTTP da requisição.
     * @return Cobranca A entidade de Cobranca padronizada.
     * @throws CANNALGatewaysException Se o payload não contiver a estrutura básica esperada.
     */
    public function process(array $payload, array $headers): Cobranca
    {
        $type = (string) ($payload['type'] ?? '');
        $data = $payload['data'] ?? null;

        if ($type === '' || $data === null || !is_array($data)) {
            throw new CANNALGatewaysException("Payload do Pagar.me inválido: campos 'type' ou 'data' ausentes.");
        }

        $this->logger->info("Webhook Stone recebido: Evento={$type}");

        // O evento "charge.*" ou "order.*" define de onde extrair a transação
        $charge = null;
        $codigoPedido = null;

        if (str_starts_with($type, 'charge.')) {
            $charge = $data;
            $codigoPedido = $charge['order']['code'] ?? null;
        } elseif (str_starts_with($type, 'order.')) {
            $charge = $data['charges'][0] ?? null;
            $codigoPedido = $data['code'] ?? null;
        }

        if ($charge === null || !is_array($charge)) {
            $this->logger->warning("Webhook do Pagar.me ignorado por não conter nó de cobrança (charge).");
            return (new Cobranca())->setOperadora('Stone');
        }

        $status = (string) ($charge['status'] ?? '');

        $cobranca = (new Cobranca())
            ->setOperadora('Stone')
            ->setOperadoraId((string) ($charge['id'] ?? ''))
            ->setOperadoraStatus($status)
            ->setValorBruto((float) (($charge['amount'] ?? 0) / 100))
            ->setDataCriacao((string) ($charge['created_at'] ?? null))
            ->setDataPagamento((string) ($charge['paid_at'] ?? null))
            ->setConfirmada(in_array($status, ['paid', 'overpaid', 'underpaid'], true));

        if ($status === 'canceled') {
            $cobranca->setConfirmada(false);
            $cobranca->setDataCancelamento((string) ($charge['canceled_at'] ?? null));
            $cobranca->setValorCancelado((float) (($charge['canceled_amount'] ?? 0) / 100));
        }

        // Tenta detectar a forma de pagamento pelo last_transaction
        $lastTransaction = $charge['last_transaction'] ?? [];
        if (!empty($lastTransaction['transaction_type'])) {
            $tipoTransacao = (string) $lastTransaction['transaction_type'];
            if ($tipoTransacao === 'credit_card' || $tipoTransacao === 'debit_card') {
                $cobranca->setFormaPagamento('cartao');
            } else {
                $cobranca->setFormaPagamento($tipoTransacao); // 'pix', 'boleto'
            }
        }

        return $cobranca;
    }
}
