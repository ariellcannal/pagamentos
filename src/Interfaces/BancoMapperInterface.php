<?php

declare(strict_types=1);

namespace CANNAL\Interfaces;

use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Entities\Cobranca;

/**
 * Contrato para mapeamento de status e normalização das respostas de Gateway.
 *
 * Todo Mapper concreto (AsaasMapper, StoneMapper, etc.) deve implementar a
 * tradução do vocabulário específico da operadora para as constantes padronizadas
 * definidas em {@see \CANNAL\Gateways\Mappers\AbstractBancoMapper}.
 */
interface BancoMapperInterface
{
    /**
     * Enriquece e padroniza uma entidade Cobrança gerada pelo Gateway.
     *
     * @param Cobranca    $cobranca Entidade bruta retornada pelo gateway.
     * @param Pedido|null $pedido   Pedido de origem (opcional).
     * @param Cliente|null $cliente Cliente pagador (opcional).
     * @param string|null $banco   Nome do banco/gateway para sobrescrever o campo operadora.
     *
     * @return Cobranca A mesma instância enriquecida com status padronizado.
     */
    public function mapearCobranca(
        Cobranca $cobranca,
        ?Pedido $pedido = null,
        ?Cliente $cliente = null,
        ?string $banco = null
    ): Cobranca;

    /**
     * Traduz o status bruto da operadora para uma constante padronizada.
     *
     * @param string $statusOriginal Status literal retornado pela API do gateway.
     *
     * @return string Uma das constantes STATUS_* de {@see \CANNAL\Gateways\Mappers\AbstractBancoMapper}.
     */
    public function mapearStatus(string $statusOriginal): string;

    /**
     * Retorna uma descrição legível em português para um status padronizado.
     *
     * @param string $statusPadronizado Uma das constantes STATUS_* do AbstractBancoMapper.
     *
     * @return string Texto descritivo (ex: 'Pagamento recebido').
     */
    public function descricaoStatus(string $statusPadronizado): string;
}
