<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Mappers;

use CANNAL\Entities\Cobranca;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;

/**
 * Mapper para respostas da API Asaas v3.
 */
class AsaasMapper extends AbstractBancoMapper
{
    public function mapearStatus(string $statusOriginal): string
    {
        return self::statusFromString($statusOriginal);
    }

    /**
     * Converte a resposta bruta do Asaas para a entidade Cobranca.
     *
     * @param array<string, mixed>      $payload        Resposta decodificada da API.
     * @param array<string, mixed>|null $requestPayload Payload original da requisiÃ§Ã£o.
     * @param string|null               $rawResponse    Resposta JSON bruta.
     * @param Pedido|null               $pedido         Entidade do pedido de origem.
     * @param Cliente|null              $cliente        Entidade do cliente pagador.
     *
     * @return Cobranca
     */
    public static function map(
        array $payload,
        ?array $requestPayload = null,
        ?string $rawResponse = null,
        ?Pedido $pedido = null,
        ?Cliente $cliente = null
    ): Cobranca {
        $billingType     = strtoupper((string) ($payload['billingType'] ?? ''));
        $formaPagamento  = match ($billingType) {
            'CREDIT_CARD' => 'cartao',
            'PIX'         => 'pix',
            default       => 'boleto',
        };

        $cobranca = (new Cobranca())
            ->setOperadoraId((string) ($payload['id'] ?? ''))
            ->setOperadoraStatus((string) ($payload['status'] ?? ''))
            ->setStatus(self::statusFromString((string) ($payload['status'] ?? '')))
            ->setFormaPagamento($formaPagamento)
            ->setValorBruto((float) ($payload['value'] ?? 0))
            ->setValorLiquido((float) ($payload['netValue'] ?? 0))
            ->setDataCriacao((string) ($payload['dateCreated'] ?? $payload['createdAt'] ?? ''))
            ->setDataVencimento((string) ($payload['dueDate'] ?? '') ?: null)
            ->setDataPagamento((string) ($payload['paymentDate'] ?? $payload['confirmedDate'] ?? '') ?: null)
            ->setLinkPagamento((string) ($payload['invoiceUrl'] ?? '') ?: null)
            ->setOperadora('Asaas')
            ->setConfirmada(in_array($payload['status'] ?? '', ['CONFIRMED', 'RECEIVED', 'OVERDUE'], true))
            ->setPedido($pedido)
            ->setCliente($cliente)
            ->setOperadoraResposta($rawResponse);

        if ($billingType === 'CREDIT_CARD') {
            $parcelas = (int) ($payload['installmentCount'] ?? $payload['installment'] ?? 1);
            $cobranca->setParcelas($parcelas > 0 ? $parcelas : 1);
        }

        if (in_array($billingType, ['BOLETO', 'UNDEFINED', ''], true)) {
            $cobranca
                ->setBoletoLinhaDigitavel((string) ($payload['bankSlipUrl'] ?? '') ?: null)
                ->setBoletoPdf((string) ($payload['bankSlipUrl'] ?? '') ?: null)
                ->setBoletoNossoNumero((string) ($payload['nossoNumero'] ?? '') ?: null);
        }

        if ($billingType === 'PIX') {
            $cobranca
                ->setPixCopiaECola((string) ($payload['payload'] ?? '') ?: null)
                ->setPixQrCode((string) ($payload['encodedImage'] ?? '') ? 'data:image/png;base64,' . $payload['encodedImage'] : null);
        }

        return $cobranca;
    }

    /**
     * Mapeia status bruto do Asaas para constante interna.
     *
     * @param string $statusOriginal Status bruto retornado pelo gateway.
     *
     * @return string Uma das constantes STATUS_* de AbstractBancoMapper.
     */
    private static function statusFromString(string $statusOriginal): string
    {
        return match (strtoupper($statusOriginal)) {
            'RECEIVED', 'CONFIRMED', 'ACTIVE', 'DONE', 'MARKED_AS_PAID' => self::STATUS_PAGAMENTO_RECEBIDO,
            'PENDING', 'AWAITING_RISK_ANALYSIS', 'IN_ANALYSIS',
            'AWAITING_REQUEST', 'SCHEDULED'                             => self::STATUS_EM_PROCESSAMENTO,
            'OVERDUE'                                                   => self::STATUS_PAGAMENTO_VENCIDO,
            'REFUNDED'                                                  => self::STATUS_REEMBOLSADO,
            'PARTIALLY_REFUNDED'                                        => self::STATUS_REEMBOLSADO_PARCIALMENTE,
            'CANCELLED', 'DELETED'                                      => self::STATUS_PAGAMENTO_CANCELADO,
            'CHARGEBACK_REQUESTED', 'CHARGEBACK_DISPUTE', 'REFUSED'     => self::STATUS_FALHA,
            default                                                     => self::STATUS_EM_PROCESSAMENTO,
        };
    }
}
