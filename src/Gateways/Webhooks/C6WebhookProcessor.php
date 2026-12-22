<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Webhooks;

use CANNAL\Interfaces\WebhookProcessorInterface;
use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use Psr\Log\LoggerInterface;

/**
 * Processador de Webhooks do C6 Bank (BaaS).
 * Processa atualizações de Bank Slips (Bolepix) ou eventos transacionais.
 */
class C6WebhookProcessor implements WebhookProcessorInterface
{
    public function __construct(private readonly LoggerInterface $logger) {}

    /**
     * Processa o payload bruto do Webhook recebido do C6 Bank.
     *
     * @param array $payload O corpo da requisição decodificado.
     * @param array<string, string> $headers Cabeçalhos HTTP da requisição.
     * @return Cobranca A entidade de Cobranca mapeada.
     * @throws CANNALGatewaysException Caso o payload não tenha os identificadores externos do C6.
     */
    public function process(array $payload, array $headers): Cobranca
    {
        // Identificadores comuns da API Bank Slips do C6
        $idTransacao = $payload['external_reference_id'] ?? $payload['external_id'] ?? $payload['id'] ?? null;
        $status = (string) ($payload['status'] ?? 'UNKNOWN');

        if ($idTransacao === null) {
            throw new CANNALGatewaysException("Payload do C6 inválido: Identificador da transação ausente.");
        }

        $this->logger->info("Webhook C6 Bank recebido: ID={$idTransacao}, Status={$status}");

        // Bank Slips v2 ou v1 geralmente englobam a informação dentro do root ou em 'information'
        $information = $payload['information'] ?? $payload;

        $cobranca = (new Cobranca())
            ->setOperadora('C6')
            ->setOperadoraId((string) $idTransacao)
            ->setOperadoraStatus($status)
            ->setValorBruto((float) ($information['amount'] ?? 0.0))
            ->setDataVencimento((string) ($information['due_date'] ?? null))
            ->setDataPagamento((string) ($information['paid_at'] ?? $payload['date_time'] ?? null))
            ->setConfirmada(in_array(strtoupper($status), ['PAID', 'APPROVED', 'RECEIVED', 'CAPTURED'], true));

        if (strtoupper($status) === 'CANCELLED') {
            $cobranca->setConfirmada(false);
            $cobranca->setDataCancelamento((string) ($payload['updated_at'] ?? date('Y-m-d H:i:s')));
        }

        // Detecção de Forma de Pagamento
        if (isset($information['payment_type'])) {
            $type = strtoupper((string) $information['payment_type']);
            if (in_array($type, ['CREDIT', 'DEBIT'], true)) {
                $cobranca->setFormaPagamento('cartao');
            }
        } elseif (isset($information['digitable_line'])) {
            $cobranca->setFormaPagamento('boleto'); // Bolepix
        }

        return $cobranca;
    }
}
