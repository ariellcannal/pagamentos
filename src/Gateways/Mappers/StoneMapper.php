<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Mappers;

use CANNAL\Entities\Cobranca;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Exceptions\CANNALGatewaysException;

/**
 * Mapper para respostas da API Pagar.me v5 (Stone).
 */
class StoneMapper extends AbstractBancoMapper
{
    public function mapearStatus(string $statusOriginal): string
    {
        return self::statusFromString($statusOriginal);
    }

    /**
     * Converte a resposta bruta da Order da Stone para a entidade Cobranca.
     *
     * @param array<string, mixed>      $payload        Resposta decodificada da API.
     * @param array<string, mixed>|null $requestPayload Payload original da requisiÃ§Ã£o.
     * @param string|null               $rawResponse    Resposta JSON bruta.
     * @param Pedido|null               $pedido         Entidade do pedido de origem.
     * @param Cliente|null              $cliente        Entidade do cliente pagador.
     *
     * @return Cobranca
     *
     * @throws CANNALGatewaysException Se a cobranÃ§a for recusada ou a estrutura for invÃ¡lida.
     */
    public static function map(
        array $payload,
        ?array $requestPayload = null,
        ?string $rawResponse = null,
        ?Pedido $pedido = null,
        ?Cliente $cliente = null
    ): Cobranca {
        $charge = $payload['charges'][0] ?? null;
        if ($charge === null) {
            throw new CANNALGatewaysException('Nenhuma cobranÃ§a (charge) gerada na resposta da Stone.');
        }

        $status      = strtolower((string) ($charge['status'] ?? 'failed'));
        $transaction = $charge['last_transaction'] ?? [];
        $statusFalha = ['failed', 'refused', 'chargedback', 'with_error'];

        $cobranca = (new Cobranca())
            ->setOperadoraId($charge['id'] ?? $payload['id'] ?? null)
            ->setOperadoraStatus($charge['status'] ?? null)
            ->setStatus(self::statusFromString($charge['status'] ?? ''))
            ->setValorBruto(isset($payload['amount']) ? (float) ($payload['amount'] / 100) : 0.0)
            ->setDataCriacao($charge['created_at'] ?? null)
            ->setDataPagamento($charge['paid_at'] ?? null)
            ->setOperadora('Stone')
            ->setConfirmada(in_array($status, ['paid', 'overpaid', 'underpaid'], true))
            ->setPedido($pedido)
            ->setCliente($cliente)
            ->setOperadoraResposta($rawResponse);

        if (in_array($status, $statusFalha, true)) {
            $erros = [];
            foreach ($transaction['gateway_response']['errors'] ?? [] as $err) {
                $erros[] = $err['message'] ?? 'Erro desconhecido';
            }
            if (empty($erros) && ($transaction['antifraud_response']['status'] ?? '') === 'reproved') {
                $erros[] = 'Reprovado pelo Antifraude';
            }
            if (empty($erros)) {
                $erros[] = ucfirst($status);
            }
            $cobranca->setErros($erros);
            throw new CANNALGatewaysException('TransaÃ§Ã£o recusada: ' . implode(' | ', $erros));
        }

        $method = strtolower((string) ($transaction['transaction_type'] ?? ''));

        if ($method === 'pix') {
            $cobranca
                ->setFormaPagamento('pix')
                ->setPixCopiaECola($transaction['qr_code'] ?? null)
                ->setDataVencimento($transaction['expires_at'] ?? null);

            if (!empty($transaction['qr_code_url'])) {
                $cobranca->setPixQrCode(self::downloadAsBase64((string) $transaction['qr_code_url']));
            }
        } elseif ($method === 'boleto') {
            $cobranca
                ->setFormaPagamento('boleto')
                ->setBoletoLinhaDigitavel($transaction['line'] ?? null)
                ->setBoletoCodigoDeBarras($transaction['barcode'] ?? null)
                ->setBoletoPdf($transaction['pdf'] ?? null)
                ->setBoletoNossoNumero($transaction['nosso_numero'] ?? null)
                ->setDataVencimento($transaction['due_at'] ?? null);

            if (!empty($transaction['qr_code'])) {
                $cobranca->setPixCopiaECola((string) $transaction['qr_code']);
            }
        } else {
            $card  = $transaction['card'] ?? [];
            $brand = (string) ($card['brand'] ?? '');
            $last4 = (string) ($card['last_four_digits'] ?? '');

            $cobranca
                ->setFormaPagamento('cartao')
                ->setParcelas((int) ($transaction['installments'] ?? 1))
                ->setCartaoBandeira($brand ?: null)
                ->setCartaoMascara($brand && $last4 ? "$brand final $last4" : null);
        }

        return $cobranca;
    }

    /**
     * Baixa uma imagem via URL e retorna a string Base64 com prefixo Data URI.
     *
     * @param string $url URL da imagem.
     *
     * @return string|null Data URI base64, ou null em caso de falha.
     */
    private static function downloadAsBase64(string $url): ?string
    {
        try {
            $ctx  = stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true]]);
            $data = @file_get_contents($url, false, $ctx);
            return ($data !== false && $data !== '') ? 'data:image/png;base64,' . base64_encode($data) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Mapeia status bruto da Stone para constante interna.
     *
     * @param string $statusOriginal Status bruto retornado pelo gateway.
     *
     * @return string Uma das constantes STATUS_* de AbstractBancoMapper.
     */
    private static function statusFromString(string $statusOriginal): string
    {
        return match (strtoupper($statusOriginal)) {
            'PAID', 'OVERPAID'                                        => self::STATUS_PAGAMENTO_RECEBIDO,
            'CREATED'                                                 => self::STATUS_CRIADA,
            'PENDING', 'PROCESSING', 'WAITING_PAYMENT', 'AUTHORIZED' => self::STATUS_EM_PROCESSAMENTO,
            'CANCELED', 'CANCELLED', 'UNDERPAID'                     => self::STATUS_PAGAMENTO_CANCELADO,
            'EXPIRED'                                                 => self::STATUS_PAGAMENTO_VENCIDO,
            'FAILED', 'REFUSED', 'CHARGEDBACK', 'WITH_ERROR'         => self::STATUS_FALHA,
            'PARTIAL_REFUNDED'                                        => self::STATUS_REEMBOLSADO_PARCIALMENTE,
            'REFUNDED'                                                => self::STATUS_REEMBOLSADO,
            default                                                   => self::STATUS_EM_PROCESSAMENTO,
        };
    }
}
