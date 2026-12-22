<?php

declare(strict_types=1);

namespace CANNAL\Interfaces;

use CANNAL\Entities\Cartao;
use CANNAL\Entities\Cliente;
use CANNAL\Exceptions\CANNALGatewaysException;

/**
 * Contrato para gestão de Cartões de Crédito tokenizados (Vault).
 */
interface CartaoInterface
{
    /**
     * Tokeniza e salva um cartão no cofre do Gateway, vinculando-o ao cliente.
     *
     * @param Cliente &$cliente Entidade do cliente (deve possuir o ID da operadora preenchido).
     * @param Cartao   $cartao  Entidade do cartão com dados sensíveis (Número, CVV, Validade).
     *
     * @return Cartao Entidade do cartão atualizada contendo o ID do Token salvo na operadora.
     *
     * @throws \CANNAL\Exceptions\CANNALGatewaysException Se os dados do cartão forem inválidos ou houver falha de rede.
     */
    public function salvarCartao(Cliente &$cliente, Cartao $cartao): Cartao;

    /**
     * Lista todos os cartões salvos de um cliente específico.
     *
     * @param Cliente &$cliente Entidade do cliente.
     *
     * @return Cartao[] Array com os cartões (normalmente mascarados, apenas últimos 4 dígitos).
     *
     * @throws \CANNAL\Exceptions\CANNALGatewaysException Se a consulta falhar ou a funcionalidade não for suportada.
     */
    public function listarCartoes(Cliente &$cliente): array;

    /**
     * Remove o vínculo e Tokenização de um Cartão armazenado na operadora.
     *
     * @param Cliente $cliente Entidade Cliente contendo o ID da operadora (Customer ID).
     * @param Cartao $cartao Entidade Cartão contendo o ID/Token a ser removido.
     * @return bool Retorna true se a exclusão for bem-sucedida.
     * @throws CANNALGatewaysException Se o cliente não possuir ID da operadora, o cartão não possuir Token, ou a API rejeitar a ação.
     */
    public function deletarCartao(Cliente $cliente, Cartao $cartao): bool;
}
