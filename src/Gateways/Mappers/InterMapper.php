<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Mappers;

use CANNAL\Entities\Cobranca;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;

/**
 * Mapper para respostas da API Banco Inter v3.
 */
class InterMapper extends AbstractBancoMapper
{
    public function mapearStatus(string $statusOriginal): string
    {
        return self::statusFromString($statusOriginal);
    }

    /**
     * Converte a resposta bruta do Banco Inter para a entidade Cobranca.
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
        $status = (string) ($payload['situacao'] ?? $payload['status'] ?? 'EM_ABERTO');

        // Detecta forma pelo conteÃºdo da resposta
        $hasPix    = !empty($payload['pix']);
        $hasBoleto = !empty($payload['codigoBarras']);
        $forma     = match (true) {
            $hasPix && $hasBoleto => 'bolepix',
            $hasPix               => 'pix',
            default               => 'boleto',
        };

        $cobranca = (new Cobranca())
            ->setOperadoraId((string) ($payload['codigoSolicitacao'] ?? $payload['txid'] ?? ''))
            ->setOperadoraStatus($status)
            ->setStatus(self::statusFromString($status))
            ->setFormaPagamento($forma)
            ->setValorBruto(isset($payload['valorNominal']) ? (float) $payload['valorNominal'] : null)
            ->setDataCriacao((string) ($payload['dataHoraSituacao'] ?? $payload['dataCriacao'] ?? date('Y-m-d H:i:s')))
            ->setDataVencimento((string) ($payload['dataVencimento'] ?? '') ?: null)
            ->setOperadora('Inter')
            ->setConfirmada(in_array(strtoupper($status), ['RECEBIDO', 'PAGO', 'LIQUIDADO'], true))
            ->setPedido($pedido)
            ->setCliente($cliente)
            ->setOperadoraResposta($rawResponse);

        if (!empty($payload['pix']['emv'])) {
            $cobranca->setPixCopiaECola((string) $payload['pix']['emv']);
        }
        if (!empty($payload['pix']['imagemQrcode'])) {
            $cobranca->setPixQrCode((string) $payload['pix']['imagemQrcode']);
        }
        if (!empty($payload['codigoBarras'])) {
            $cobranca->setBoletoLinhaDigitavel((string) $payload['codigoBarras']);
        }

        return $cobranca;
    }

    /**
     * Mapeia status bruto do Inter para constante interna.
     *
     * @param string $statusOriginal Status bruto retornado pelo gateway.
     *
     * @return string Uma das constantes STATUS_* de AbstractBancoMapper.
     */
    private static function statusFromString(string $statusOriginal): string
    {
        return match (strtoupper($statusOriginal)) {
            'RECEBIDO', 'PAGO', 'LIQUIDADO',
            'MARCADO_RECEBIDO', 'APROVADA'          => self::STATUS_PAGAMENTO_RECEBIDO,
            'CRIADO', 'CRIADA', 'EM_PROCESSAMENTO',
            'EM_ABERTO', 'PENDENTE', 'ATIVA',
            'ACPAGAMENTO'                           => self::STATUS_EM_PROCESSAMENTO,
            'VENCIDO', 'EXPIRADO', 'EXPIRADA'       => self::STATUS_PAGAMENTO_VENCIDO,
            'CANCELADO', 'CANCELADA', 'BAIXADO'     => self::STATUS_PAGAMENTO_CANCELADO,
            'ESTORNADO_PARCIAL'                     => self::STATUS_REEMBOLSADO_PARCIALMENTE,
            'ESTORNADO', 'REEMBOLSADO', 'DEVOLVIDO' => self::STATUS_REEMBOLSADO,
            'NEGADO', 'FALHA', 'REJEITADA', 'ERRO'  => self::STATUS_FALHA,
            default                                 => self::STATUS_EM_PROCESSAMENTO,
        };
    }
}
