<?php

declare(strict_types=1);

namespace CANNAL\Contracts;

use CANNAL\Entities\Cartao;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Interfaces\CobrancaInterface;

/**
 * Contrato enriquecido que inclui operações de gestão de Clientes e Cartões
 * além do contrato base de Cobrança.
 *
 * Implementado por Gateways que oferecem cofre de cartões e sincronização
 * nativa de clientes (ex: Stone, Asaas).
 *
 * @see CobrancaInterface
 */
interface CobrancaInterfaceV2 extends CobrancaInterface
{
    /**
     * Retorna o nome de exibição do gateway.
     *
     * @return string Ex: 'Stone', 'Asaas'.
     */
    public function obterNome(): string;

    /**
     * Cadastra um novo cliente no gateway.
     *
     * @param Cliente $cliente Entidade do cliente a ser sincronizada.
     *
     * @return Cliente Cliente atualizado com o ID externo da operadora.
     */
    public function criarCliente(\CANNAL\Entities\Cliente $cliente): \CANNAL\Entities\Cliente;

    /**
     * Atualiza os dados de um cliente existente na operadora.
     *
     * @param Cliente $cliente Entidade com o ID da operadora preenchido.
     *
     * @return Cliente Cliente atualizado.
     */
    public function atualizarCliente(\CANNAL\Entities\Cliente $cliente): \CANNAL\Entities\Cliente;

    /**
     * Consulta os dados de um cliente pelo ID da operadora.
     *
     * @param string $id ID do cliente na operadora.
     *
     * @return Cliente Entidade populada.
     */
    public function obterCliente(string $id): \CANNAL\Entities\Cliente;

    /**
     * Tokeniza e salva um cartão no cofre da operadora.
     *
     * @param Cliente &$cliente Entidade do cliente (deve ter o ID da operadora preenchido).
     * @param Cartao   $cartao  Cartão com dados sensíveis.
     *
     * @return Cartao Cartão atualizado com o token/ID do cofre.
     */
    public function salvarCartao(\CANNAL\Entities\Cliente &$cliente, \CANNAL\Entities\Cartao $cartao): \CANNAL\Entities\Cartao;

    /**
     * Lista os cartões salvos de um cliente.
     *
     * @param Cliente &$cliente Entidade do cliente.
     *
     * @return Cartao[] Array de cartões mascarados.
     */
    public function listarCartoes(\CANNAL\Entities\Cliente &$cliente): array;

    /**
     * Remove um token de cartão do cofre.
     *
     * @param string $id ID/Token do cartão a remover.
     *
     * @return bool True se removido com sucesso.
     */
    public function deletarCartao(string $id): bool;
}