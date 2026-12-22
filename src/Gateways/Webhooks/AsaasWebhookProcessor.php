<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Webhooks;

use CANNAL\Interfaces\WebhookProcessorInterface;
use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use Psr\Log\LoggerInterface;

/**
 * Processador de Webhooks do Gateway Asaas.
 * Extrai o payload de eventos (ex: PAYMENT_RECEIVED) e converte na Entidade Cobranca.
 * A segurança (Tokens/IPs) já foi garantida pela camada WebhookSecurityValidator.
 */
class AsaasWebhookProcessor implements WebhookProcessorInterface
{
    public function __construct(private readonly LoggerInterface $logger) {}

    /**
     * Processa o payload bruto do Webhook recebido do Asaas.
     *
     * @param array $payload O corpo da requisição decodificado.
     * @param array<string, string> $headers Cabeçalhos HTTP da requisição.
     * @return Cobranca A entidade de Cobranca padronizada e populada.
     * @throws CANNALGatewaysException Se o payload for estruturalmente inválido.
     */
    public function process(array $payload, array $headers): Cobranca
    {
        $event = (string) ($payload['event'] ?? '');
        $data = $payload['payment'] ?? $payload['data'] ?? null;

        if ($event === '' || $data === null || !is_array($data)) {
            throw new CANNALGatewaysException("Payload do Asaas inválido: chaves 'event' ou 'payment/data' não encontradas.");
        }

        $this->logger->info("Webhook Asaas recebido: Evento={$event}, ID=" . ($data['id'] ?? 'N/A'));

        $eventosPermitidos = [
            'PAYMENT_CREATED',
            'PAYMENT_UPDATED',
            'PAYMENT_CONFIRMED',
            'PAYMENT_RECEIVED',
            'PAYMENT_OVERDUE',
            'PAYMENT_DELETED',
            'PAYMENT_RESTORED',
            'PAYMENT_REFUNDED',
            'PAYMENT_CANCELLED',
            'PAYMENT_CHARGEBACK_INITIATED',
            'PAYMENT_CHARGEBACK_RESOLVED',
        ];

        if (!in_array($event, $eventosPermitidos, true)) {
            $this->logger->warning("Evento do Asaas não suportado ou ignorado: {$event}");
            // Retorna a cobrança com dados mínimos para não quebrar o fluxo caso o cliente queira logar
            return (new Cobranca())
                ->setOperadora('Asaas')
                ->setOperadoraId((string) ($data['id'] ?? ''));
        }

        return $this->mapPaymentToCobranca($data, $event, $payload);
    }

    /**
     * Mapeia os dados do pagamento do Asaas para a entidade Cobranca atualizada.
     *
     * @param array $paymentData Os dados do node de pagamento do webhook.
     * @param string $event O tipo de evento recebido.
     * @param array $fullPayload O payload completo para auditoria.
     * @return Cobranca
     */
    private function mapPaymentToCobranca(array $paymentData, string $event, array $fullPayload): Cobranca
    {
        $cobranca = new Cobranca();

        $cobranca->setOperadora('Asaas')
            ->setOperadoraId((string) ($paymentData['id'] ?? ''))
            ->setOperadoraStatus((string) ($paymentData['status'] ?? ''))
            ->setValorBruto((float) ($paymentData['value'] ?? 0))
            ->setValorLiquido((float) ($paymentData['netValue'] ?? 0))
            ->setDataCriacao((string) ($paymentData['dateCreated'] ?? $paymentData['createdAt'] ?? null))
            ->setDataVencimento((string) ($paymentData['dueDate'] ?? null));

        if (in_array($event, ['PAYMENT_REFUNDED', 'PAYMENT_CANCELLED'], true)) {
            $cobranca->setValorCancelado((float) ($paymentData['value'] ?? 0));
            $cobranca->setDataCancelamento((string) ($paymentData['clientPaymentDate'] ?? $paymentData['updatedAt'] ?? null));
        }

        if (in_array($event, ['PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED'], true)) {
            $cobranca->setDataPagamento((string) ($paymentData['clientPaymentDate'] ?? $paymentData['confirmedDate'] ?? null));
        }

        $billingType = (string) ($paymentData['billingType'] ?? '');
        switch ($billingType) {
            case 'BOLETO':
                $cobranca->setFormaPagamento('boleto');
                break;
            case 'CREDIT_CARD':
                $cobranca->setFormaPagamento('cartao')
                    ->setCartaoMascara((string) ($paymentData['creditCard']['number'] ?? ''));
                break;
            case 'PIX':
                $cobranca->setFormaPagamento('pix');
                break;
        }

        $statusConfirmados = ['CONFIRMED', 'RECEIVED', 'OVERDUE']; // No Asaas, overdue ainda pode ser recebido
        $statusRecebido = (string) ($paymentData['status'] ?? '');

        $cobranca->setConfirmada(in_array($statusRecebido, $statusConfirmados, true));

        // Corrige confirmação para eventos destrutivos
        if (in_array($event, ['PAYMENT_REFUNDED', 'PAYMENT_CANCELLED', 'PAYMENT_DELETED'], true)) {
            $cobranca->setConfirmada(false);
        }

        return $cobranca;
    }
}
