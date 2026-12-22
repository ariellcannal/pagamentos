<?php

declare(strict_types=1);

namespace CANNAL\Interfaces;

use CANNAL\Entities\Cliente;
use CANNAL\Exceptions\CANNALGatewaysException;

/**
 * Contrato para sincronização de Clientes (Customer) entre a biblioteca e a Operadora.
 */
interface ClientesInterface
{
    /**
     * Cadastra um novo cliente no Gateway de pagamento.
     *
     * @param Cliente $cliente Entidade do cliente contendo Nome, CPF/CNPJ, E-mail, etc.
     *
     * @return Cliente O cliente atualizado com o ID externo (ID da Operadora).
     *
     * @throws \CANNAL\Exceptions\CANNALGatewaysException Se os dados do cliente forem rejeitados pelo gateway.
     */
    public function criarCliente(Cliente $cliente): Cliente;

    /**
     * Atualiza os dados cadastrais de um cliente existente na Operadora.
     *
     * @param Cliente $cliente Entidade do cliente (obrigatório possuir o ID da operadora preenchido).
     *
     * @return Cliente O cliente atualizado.
     *
     * @throws \CANNAL\Exceptions\CANNALGatewaysException Se o cliente não existir ou os dados forem inválidos.
     */
    public function atualizarCliente(Cliente $cliente): Cliente;

    /**
     * Consulta as informações de um cliente na operadora.
     *
     * @param string $id ID do cliente na operadora.
     *
     * @return Cliente Entidade populada com os dados recuperados do gateway.
     *
     * @throws \CANNAL\Exceptions\CANNALGatewaysException Se o cliente não for encontrado ou houver falha na rede.
     */
    public function cliente(string $id): Cliente;
}