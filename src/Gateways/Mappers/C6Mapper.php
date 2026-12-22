<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Mappers;

use CANNAL\Entities\Cobranca;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Exceptions\CANNALGatewaysException;

/**
 * Mapper para respostas da API C6 Bank.
 */
class C6Mapper extends AbstractBancoMapper
{
    public function mapearStatus(string $statusOriginal): string
    {
        return self::statusFromString($statusOriginal);
    }

    /**
     * Converte a resposta bruta do C6 para a entidade Cobranca.
     * Detecta automaticamente se Ã© resposta de cartÃ£o/dÃ©bito ou boleto/pix.
     *
     * @param array<string, mixed>      $payload        Resposta decodificada da API.
     * @param array<string, mixed>|null $requestPayload Payload original da requisiÃ§Ã£o.
     * @param string|null               $rawResponse    Resposta JSON bruta.
     * @param Pedido|null               $pedido         Entidade do pedido de origem.
     * @param Cliente|null              $cliente        Entidade do cliente pagador.
     *
     * @return Cobranca
     *
     * @throws CANNALGatewaysException Se a transaÃ§Ã£o for negada.
     */
    public static function map(
        array $payload,
        ?array $requestPayload = null,
        ?string $rawResponse = null,
        ?Pedido $pedido = null,
        ?Cliente $cliente = null
    ): Cobranca {
        // Detecta pelo campo discriminador: cartÃ£o vs boleto/pix
        if (isset($payload['transaction_id']) || isset($payload['payment']['card'])) {
            return self::mapCard($payload, $requestPayload, $rawResponse, $pedido, $cliente);
        }
        return self::mapBolepix($payload, $requestPayload, $rawResponse, $pedido, $cliente);
    }

    /**
     * Mapeia resposta de cartÃ£o de crÃ©dito ou dÃ©bito do C6.
     *
     * @param array<string, mixed>      $payload        Resposta decodificada.
     * @param array<string, mixed>|null $requestPayload Payload original.
     * @param string|null               $rawResponse    Resposta bruta.
     * @param Pedido|null               $pedido         Pedido de origem.
     * @param Cliente|null              $cliente        Cliente pagador.
     *
     * @return Cobranca
     *
     * @throws CANNALGatewaysException Se a transaÃ§Ã£o for negada.
     */
    private static function mapCard(
        array $payload,
        ?array $requestPayload,
        ?string $rawResponse,
        ?Pedido $pedido,
        ?Cliente $cliente
    ): Cobranca {
        $status    = (string) ($payload['status'] ?? 'DENIED');
        $confirmed = in_array(strtoupper($status), ['APPROVED', 'CAPTURED'], true);

        $tipo  = isset($payload['payment']['card']['type'])
            ? strtolower((string) $payload['payment']['card']['type'])
            : 'cartao';
        $forma = str_contains($tipo, 'debit') ? 'debito' : 'cartao';

        $cobranca = (new Cobranca())
            ->setOperadoraId((string) ($payload['transaction_id'] ?? ''))
            ->setOperadoraStatus($status)
            ->setStatus(self::statusFromString($status))
            ->setFormaPagamento($forma)
            ->setValorBruto((float) ($payload['amount'] ?? 0))
            ->setDataCriacao((string) ($payload['created_at'] ?? date('Y-m-d H:i:s')))
            ->setParcelas((int) ($payload['installments'] ?? $requestPayload['payment']['card']['installments'] ?? 1))
            ->setOperadora('C6')
            ->setConfirmada($confirmed)
            ->setPedido($pedido)
            ->setCliente($cliente)
            ->setOperadoraResposta($rawResponse);

        $cardData = $payload['card'] ?? $payload['payment']['card'] ?? [];
        if (!empty($cardData['brand'])) {
            $brand = (string) $cardData['brand'];
            $last4 = (string) ($cardData['last_four_digits'] ?? '');
            $cobranca->setCartaoBandeira($brand)
                ->setCartaoMascara($last4 ? "$brand final $last4" : null);
        }

        if (!$confirmed) {
            throw new CANNALGatewaysException('TransaÃ§Ã£o negada: ' . ($payload['message'] ?? 'Recusada.'));
        }

        return $cobranca;
    }

    /**
     * Mapeia resposta de boleto ou pix do C6.
     *
     * @param array<string, mixed>      $payload        Resposta decodificada.
     * @param array<string, mixed>|null $requestPayload Payload original.
     * @param string|null               $rawResponse    Resposta bruta.
     * @param Pedido|null               $pedido         Pedido de origem.
     * @param Cliente|null              $cliente        Cliente pagador.
     *
     * @return Cobranca
     */
    private static function mapBolepix(
        array $payload,
        ?array $requestPayload,
        ?string $rawResponse,
        ?Pedido $pedido,
        ?Cliente $cliente
    ): Cobranca {
        $paymentMethod = $payload['payment_method'] ?? [];
        $pixInfo       = $paymentMethod['pix'] ?? [];
        $status        = (string) ($payload['status'] ?? 'CREATED');

        // Detecta forma de pagamento pelo conteÃºdo
        $hasPix    = !empty($pixInfo);
        $hasBoleto = !empty($payload['bar_code']) || !empty($payload['digitable_line']);
        $forma     = match (true) {
            $hasPix && $hasBoleto => 'bolepix',
            $hasPix               => 'pix',
            default               => 'boleto',
        };

        $cobranca = (new Cobranca())
            ->setOperadoraId((string) ($payload['external_reference_id'] ?? ''))
            ->setOperadoraStatus($status)
            ->setStatus(self::statusFromString($status))
            ->setFormaPagamento($forma)
            ->setValorBruto((float) ($payload['amount'] ?? 0))
            ->setBoletoCodigoDeBarras((string) ($payload['bar_code'] ?? '') ?: null)
            ->setBoletoLinhaDigitavel((string) ($payload['digitable_line'] ?? '') ?: null)
            ->setDataCriacao((string) ($payload['emission_date'] ?? date('Y-m-d H:i:s')))
            ->setDataVencimento((string) ($payload['due_date'] ?? '') ?: null)
            ->setOperadora('C6')
            ->setConfirmada(in_array(strtoupper($status), ['PAID', 'APPROVED', 'RECEIVED'], true))
            ->setPedido($pedido)
            ->setCliente($cliente)
            ->setOperadoraResposta($rawResponse);

        if (!empty($pixInfo['qr_code'])) {
            $cobranca->setPixCopiaECola((string) $pixInfo['qr_code']);
        }
        if (!empty($pixInfo['image_content'])) {
            $mimeType = (string) ($pixInfo['mime_type'] ?? 'image/png');
            $cobranca->setPixQrCode('data:' . $mimeType . ';base64,' . $pixInfo['image_content']);
        }

        return $cobranca;
    }

    /**
     * Mapeia status bruto do C6 para constante interna.
     *
     * @param string $statusOriginal Status bruto retornado pelo gateway.
     *
     * @return string Uma das constantes STATUS_* de AbstractBancoMapper.
     */
    private static function statusFromString(string $statusOriginal): string
    {
        return match (strtoupper($statusOriginal)) {
            'PAID', 'APPROVED', 'RECEIVED', 'SETTLED' => self::STATUS_PAGAMENTO_RECEBIDO,
            'CREATED'                                  => self::STATUS_CRIADA,
            'PROCESSING', 'PENDING',
            'WAITING_AUTHORIZATION'                    => self::STATUS_EM_PROCESSAMENTO,
            'EXPIRED'                                  => self::STATUS_PAGAMENTO_VENCIDO,
            'CANCELED', 'CANCELLED'                    => self::STATUS_PAGAMENTO_CANCELADO,
            'PARTIALLY_REFUNDED'                       => self::STATUS_REEMBOLSADO_PARCIALMENTE,
            'REFUNDED'                                 => self::STATUS_REEMBOLSADO,
            'FAILED', 'DENIED', 'REFUSED', 'ERROR'    => self::STATUS_FALHA,
            default                                    => self::STATUS_EM_PROCESSAMENTO,
        };
    }
}
