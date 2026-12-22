<?php

declare(strict_types=1);

namespace CANNAL\Interfaces;

use CANNAL\Entities\Cartao;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Entities\Cobranca;
use CANNAL\Entities\Recebivel;
use CANNAL\Exceptions\CANNALGatewaysException;

/**
 * Contrato unificado para operações de transações e cobranças.
 * Todos os gateways devem implementar esta interface garantindo a padronização das requisições (Strategy).
 */
interface CobrancaInterface
{
    /**
     * Retorna o payload bruto da última requisição enviada ao gateway (JSON), ou null se não houver.
     * Útil para auditoria e log no banco de dados.
     *
     * @return string|null
     */
    public function ultimaRequisicao(): ?string;

    /**
     * Retorna o payload bruto da última resposta recebida do gateway (JSON), ou null.
     *
     * @return string|null
     */
    public function ultimaResposta(): ?string;

    /**
     * Processa um pagamento via Cartão de Crédito.
     *
     * @param Cliente &$cliente Entidade do cliente pagador (atualizada por referência se necessário).
     * @param Pedido $pedido Dados do pedido (valor, descrição, parcelas).
     * @param Cartao|string $cartao Objeto Cartão com dados sensíveis ou token/hash (string).
     * @return Cobranca Entidade de cobrança com o status de aprovação ou recusa.
     * @throws CANNALGatewaysException Em caso de falha no antifraude, recusa de saldo ou erro na API.
     */
    public function credito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca;

    /**
     * Processa um pagamento via Cartão de Débito com autenticação 3DS.
     *
     * @param Cliente &$cliente Entidade do cliente pagador.
     * @param Pedido $pedido Dados do pedido.
     * @param Cartao|string $cartao Objeto Cartão ou token.
     * @return Cobranca Entidade de cobrança, geralmente com link de redirecionamento 3DS.
     * @throws CANNALGatewaysException Se a transação for recusada ou não suportada.
     */
    public function debito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca;

    /**
     * Gera uma cobrança exclusiva via Pix (sem boleto atrelado).
     *
     * @param Cliente &$cliente Entidade do cliente pagador.
     * @param Pedido $pedido Dados do pedido (valor nominal, vencimento, descrições).
     * @return Cobranca Entidade de cobrança contendo o payload Copia e Cola e a URL/Base64 do QR Code.
     * @throws CANNALGatewaysException Se os dados forem rejeitados ou houver falha de comunicação.
     */
    public function pix(Cliente &$cliente, Pedido $pedido): Cobranca;

    /**
     * Emite uma cobrança híbrida (Boleto Bancário + QR Code Pix Integrado).
     *
     * @param Cliente &$cliente Entidade do cliente pagador (com endereço validado, dependendo da CIP).
     * @param Pedido $pedido Dados do pedido com valor e regras.
     * @return Cobranca Entidade contendo a linha digitável (Boleto) e payload Copia e Cola (Pix).
     * @throws CANNALGatewaysException Em caso de erro no registro bancário.
     */
    public function bolepix(Cliente &$cliente, Pedido $pedido): Cobranca;

    /**
     * Gera uma URL de Checkout Hospedado pela própria operadora (Link de Pagamento genérico).
     * 
     * @param Cliente &$cliente Entidade do cliente (pré-cadastrada no checkout).
     * @param Pedido $pedido Dados do pedido.
     * @param array|null $opcoes Opções extras (ex: métodos aceitos, data de validade do link).
     * @return Cobranca Entidade contendo o URL de checkout acessível pelo cliente final.
     * @throws CANNALGatewaysException Se a operadora não fornecer página de checkout (ex: Inter/C6 BaaS).
     */
    public function linkPagamento(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca;

    /**
     * Gera uma autorização para Pix Automático (Débito recorrente na conta via Pix).
     *
     * @param Cliente &$cliente Entidade do cliente (Devedor).
     * @param Pedido $pedido Dados do contrato financeiro.
     * @param array|null $opcoes Opções de periodicidade, validade e políticas de retentativa.
     * @return Cobranca Entidade com o status da assinatura/contrato de Pix.
     * @throws CANNALGatewaysException Se a API não suportar ou dados forem inválidos.
     */
    public function pixAutomatico(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca;

    /**
     * Cria uma assinatura/pagamento recorrente avulso.
     *
     * @param Cliente &$cliente Entidade do cliente assinante.
     * @param Pedido $pedido Valor da recorrência/mensalidade.
     * @param string $formaCobranca Meio de cobrança preferencial ('CREDIT_CARD', 'PIX', 'BOLETO').
     * @param Cartao|string|null $cartao Obrigatório se a forma for cartão de crédito.
     * @param array|null $opcoes Configurações de periodicidade (ex: 'ciclo' => 'monthly').
     * @return Cobranca O contrato de assinatura configurado na operadora.
     * @throws CANNALGatewaysException Em falha na criação do plano.
     */
    public function recorrencia(Cliente &$cliente, Pedido $pedido, string $formaCobranca, Cartao|string|null $cartao = null, ?array $opcoes = null): Cobranca;

    /**
     * Consulta o status de uma cobrança específica pelo seu ID.
     *
     * @param string $id Identificador da transação no gateway (ex: ch_123, txid).
     * @return Cobranca|null Entidade atualizada ou null caso inexistente.
     * @throws CANNALGatewaysException Em caso de erro de HTTP/Conexão.
     */
    public function cobranca(string $id): ?Cobranca;

    /**
     * Lista cobranças baseadas em parâmetros/filtros da API.
     *
     * @param array $filtros Array associativo (ex: ['status' => 'paid']).
     * @return Cobranca[] Array populado com entidades Cobranca.
     * @throws CANNALGatewaysException Se a requisição for mal-formada.
     */
    public function cobrancas(array $filtros = []): array;

    /**
     * Consulta o recebível financeiro (Payable) para conciliação.
     *
     * @param int $charge_id ID numérico (ou string convertida) do recebível.
     * @return Recebivel|null Dados da liquidação e taxas.
     * @throws CANNALGatewaysException Se o recurso não existir no gateway.
     */
    public function recebivel(int $charge_id): ?Recebivel;

    /**
     * Lista os recebíveis vinculados a repasses e datas de pagamento.
     *
     * @param string|null $charge_id Opcional. Foca a busca em uma cobrança específica.
     * @param int|null $parcela_id Opcional. Filtro por parcela.
     * @param string|null $status Opcional. 'waiting_funds', 'paid', etc.
     * @param int|null $days Opcional. Janela retroativa de dias.
     * @return Recebivel[]|null Array de Recebíveis.
     * @throws CANNALGatewaysException Em caso de falha de consulta.
     */
    public function recebiveis(string $charge_id = null, int $parcela_id = null, string $status = null, int $days = null): ?array;

    /**
     * Executa o estorno (refund) financeiro de uma cobrança liquidada.
     *
     * @param string $idCobranca ID da cobrança (charge).
     * @param int|float $valor Valor do estorno (parcial ou total).
     * @return Cobranca Status da cobrança (refunded).
     * @throws CANNALGatewaysException Se negado (saldo insuficiente, prazo expirado).
     */
    public function estornar(string $idCobranca, int|float $valor): Cobranca;

    /**
     * Cancela e dá baixa em um título pendente (ex: Boleto não pago).
     *
     * @param string $idCobranca ID da cobrança.
     * @return bool True se a baixa ocorrer com sucesso.
     * @throws CANNALGatewaysException Se o título já constar como pago.
     */
    public function cancelar(string $idCobranca): bool;

    /**
     * Retenta o processamento de uma assinatura ou transação falha com um novo cartão.
     *
     * @param Cliente &$cliente Entidade do cliente.
     * @param Pedido $pedido Pedido vinculado.
     * @param Cartao|string $cartao Novo cartão para processamento.
     * @param array|null $opcoes Opções, exigindo frequentemente o charge_id original.
     * @return Cobranca Novo status processado.
     * @throws CANNALGatewaysException Se rejeitado novamente.
     */
    public function reprocessarCobrancaRecusada(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao, ?array $opcoes = null): Cobranca;
}
