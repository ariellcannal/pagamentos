<?php

declare(strict_types=1);

namespace CANNAL\Gateways;

use CANNAL\Interfaces\CobrancaInterface;
use CANNAL\Interfaces\ClientesInterface;
use CANNAL\Interfaces\CartaoInterface;
use CANNAL\Entities\Cartao;
use CANNAL\Entities\Pedido;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Recebivel;
use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;
use CANNAL\Gateways\Mappers\StoneMapper;

/**
 * Integração com Stone via API Pagar.me v5.
 */
class Stone extends AbstractGateway implements CobrancaInterface, ClientesInterface, CartaoInterface
{
    /**
     * Retorna o nome padrão do Gateway.
     *
     * @return string
     */
    protected function getDefaultName(): string
    {
        return 'Stone';
    }

    /**
     * URL base da API Pagar.me v5 (antigo api.stone.com.br, descontinuado em jun/2025).
     */
    protected function getBaseUrl(): string
    {
        return 'https://api.pagar.me/core/v5/';
    }

    /**
     * Gera o header de autenticação (Basic Auth) exigido pela API.
     *
     * @return array<string, string>
     */
    private function getHeaders(): array
    {
        return [
            'Authorization' => 'Basic ' . base64_encode($this->key . ':')
        ];
    }

    /**
     * Helper para formatar o endereço no padrão esperado pela Pagar.me v5.
     *
     * @param Cliente $cliente Entidade de origem.
     * @return array Array associativo com chaves de endereço.
     */
    private function buildAddress(Cliente $cliente): array
    {
        return [
            'line_1' => $cliente->getEnderecoNumero() . ', ' . $cliente->getEndereco(),
            'line_2' => $cliente->getEnderecoComplemento() ?? '',
            'zip_code' => str_pad($this->cleanDocument($cliente->getEnderecoCep()), 8, '0', STR_PAD_LEFT),
            'city' => $this->limitText($cliente->getEnderecoCidade() ?? '', 64),
            'state' => strtoupper(substr($cliente->getEnderecoEstado() ?? '', 0, 2)),
            'country' => 'BR'
        ];
    }

    /**
     * Cria um Customer na API v5.
     *
     * @param Cliente $cliente Dados do cliente.
     * @return Cliente O cliente atualizado com o customer_id (id da operadora).
     * @throws CANNALGatewaysException Se rejeitado pela API.
     */
    public function criarCliente(Cliente $cliente): Cliente
    {
        $payload = array_filter([
            'name'          => $cliente->getNome(),
            'email'         => $cliente->getEmail(),
            'type'          => 'individual',
            'document'      => $this->cleanDocument($cliente->getCpf()),
            'document_type' => 'CPF',
            'code'          => (string) $cliente->getId()
        ]);

        if ($cliente->getCelular()) {
            $celular = $this->cleanDocument($cliente->getCelular());
            if (strlen($celular) >= 10) {
                $payload['phones'] = [
                    'mobile_phone' => [
                        'country_code' => '55',
                        'area_code' => substr($celular, 0, 2),
                        'number' => substr($celular, 2)
                    ]
                ];
            }
        }

        if ($cliente->getEnderecoCep()) {
            $payload['address'] = $this->buildAddress($cliente);
        }

        $response = $this->makeRequest('POST', 'customers', $payload, $this->getHeaders());

        if (isset($response['id'])) {
            $cliente->setIdOperadora($response['id']);
        }
        return $cliente;
    }

    /**
     * Atualiza dados de um Customer já criado.
     *
     * @param Cliente $cliente Entidade contendo o IdOperadora preenchido.
     * @return Cliente
     * @throws CANNALGatewaysException Erro de comunicação HTTP.
     */
    public function atualizarCliente(Cliente $cliente): Cliente
    {
        if (!$cliente->getIdOperadora()) {
            return $this->criarCliente($cliente);
        }

        $payload = array_filter([
            'name' => $cliente->getNome(),
            'email' => $cliente->getEmail(),
            'type' => 'individual',
            'document' => $this->cleanDocument($cliente->getCpf())
        ]);

        $this->makeRequest('PUT', "customers/{$cliente->getIdOperadora()}", $payload, $this->getHeaders());
        return $cliente;
    }

    /**
     * Busca dados do Customer na Stone.
     *
     * @param string $id O cus_XXXXXX.
     * @return Cliente
     * @throws CANNALGatewaysException Cliente não encontrado (404).
     */
    public function cliente(string $id): Cliente
    {
        $response = $this->makeRequest('GET', "customers/{$id}", null, $this->getHeaders());

        $cliente = new Cliente();
        $cliente->setIdOperadora($response['id'] ?? '')
            ->setNome($response['name'] ?? '')
            ->setEmail($response['email'] ?? '');

        return $cliente;
    }

    /**
     * Executa Venda (Order) com Cartão de Crédito. Suporta Antifraude automático via Stone.
     *
     * @param Cliente &$cliente Referência.
     * @param Pedido $pedido Dados do Pedido.
     * @param Cartao|string $cartao Objeto ou token card_id.
     * @return Cobranca Detalhes da autorização e status ('paid', 'failed').
     * @throws CANNALGatewaysException Se a transação for reprovada.
     */
    public function credito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca
    {
        $this->atualizarCliente($cliente);

        $payment = [
            'payment_method' => 'credit_card',
            'credit_card' => [
                'capture' => true,
                'statement_descriptor' => $this->limitText($pedido->getDescricaoFatura() ?? 'PAGAMENTO', 13),
                'installments' => $pedido->getParcelas() > 0 ? $pedido->getParcelas() : 1,
            ]
        ];

        if ($cartao instanceof Cartao) {
            $payment['credit_card']['card'] = [
                'number' => $this->cleanDocument($cartao->getNumero()),
                'holder_name' => $cartao->getNome(),
                'exp_month' => $cartao->getVencimentoMes(),
                'exp_year' => $cartao->getVencimentoAno(),
                'cvv' => $cartao->getCodigo(),
                'billing_address' => $this->buildAddress($cliente)
            ];
        } else {
            $payment['credit_card']['card_id'] = $cartao;
        }

        $payload = [
            'customer_id' => $cliente->getIdOperadora(),
            'items' => [
                [
                    'amount' => (int) round($pedido->getValor() * 100),
                    'description' => $this->limitText($pedido->getNomeDoItem() ?? 'Item', 255),
                    'quantity' => 1,
                    'code' => (string) $pedido->getId()
                ]
            ],
            'payments' => [$payment],
            'closed' => true
        ];

        $response = $this->makeRequest('POST', 'orders', $payload, $this->getHeaders());
        return StoneMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /**
     * Cria uma Order de Venda com liquidação exclusiva via Pix na Stone/Pagar.me v5.
     *
     * @param Cliente &$cliente Referência de Cliente.
     * @param Pedido $pedido Dados do pedido.
     * @return Cobranca Retorna a Entidade contendo o payload Copia e Cola e a URL da imagem do QR Code.
     * @throws CANNALGatewaysException Se a API rejeitar a requisição.
     */
    public function pix(Cliente &$cliente, Pedido $pedido): Cobranca
    {
        $this->atualizarCliente($cliente);

        $payload = [
            'customer_id' => $cliente->getIdOperadora(),
            'items' => [
                [
                    'amount' => (int) round($pedido->getValor() * 100),
                    'description' => $this->limitText((string) $pedido->getNomeDoItem() ?: 'Pedido', 255),
                    'quantity' => 1,
                    'code' => (string) $pedido->getId()
                ]
            ],
            'payments' => [
                [
                    'payment_method' => 'pix',
                    'pix' => [
                        'expires_in' => 86400, // Pix expira em 24h
                        'additional_information' => [
                            [
                                'name' => 'Pedido',
                                'value' => (string) $pedido->getId()
                            ]
                        ]
                    ]
                ]
            ],
            'closed' => true
        ];

        $response = $this->makeRequest('POST', 'orders', $payload, $this->getHeaders());

        // O mapeador extrai qr_code e faz download do qr_code_url como base64
        return StoneMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /**
     * Executa Venda com Cartão de Débito via Pagar.me v5.
     *
     * @param Cliente &$cliente Referência.
     * @param Pedido $pedido Dados do Pedido.
     * @param Cartao|string $cartao Objeto Cartão ou Token.
     * @return Cobranca Cobrança gerada com link de redirect (3DS authentication).
     * @throws CANNALGatewaysException Se erro de API.
     */
    public function debito(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao): Cobranca
    {
        $this->atualizarCliente($cliente);

        $payment = [
            'payment_method' => 'debit_card',
            'debit_card' => [
                'statement_descriptor' => $this->limitText($pedido->getDescricaoFatura() ?? 'PAGAMENTO', 13),
            ]
        ];

        if ($cartao instanceof Cartao) {
            $payment['debit_card']['card'] = [
                'number' => $this->cleanDocument($cartao->getNumero()),
                'holder_name' => $cartao->getNome(),
                'exp_month' => $cartao->getVencimentoMes(),
                'exp_year' => $cartao->getVencimentoAno(),
                'cvv' => $cartao->getCodigo(),
                'billing_address' => $this->buildAddress($cliente)
            ];
        } else {
            $payment['debit_card']['card_id'] = $cartao;
        }

        $payload = [
            'customer_id' => $cliente->getIdOperadora(),
            'items' => [
                [
                    'amount' => (int) round($pedido->getValor() * 100),
                    'description' => $this->limitText($pedido->getNomeDoItem() ?? 'Item', 255),
                    'quantity' => 1,
                    'code' => (string) $pedido->getId()
                ]
            ],
            'payments' => [$payment],
            'closed' => true
        ];

        $response = $this->makeRequest('POST', 'orders', $payload, $this->getHeaders());
        return StoneMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /**
     * Cria uma Order de Venda via Boleto Bancário Híbrido (Bolepix) na Stone/Pagar.me v5.
     * A presença do QR Code no layout final do boleto depende da habilitação prévia na dashboard da Stone.
     *
     * @param Cliente &$cliente Referência de Cliente; será atualizada com CustomerID caso ainda não exista no gateway.
     * @param Pedido $pedido Dados financeiros da Order.
     * @return Cobranca Retorna a Linha Digitável e a URL de acesso ao PDF do Boleto.
     * @throws CANNALGatewaysException Em caso de dados cadastrais inválidos ou falhas de comunicação com a Stone.
     */
    public function bolepix(Cliente &$cliente, Pedido $pedido): Cobranca
    {
        $this->atualizarCliente($cliente);

        $payload = [
            'customer_id' => $cliente->getIdOperadora(),
            'items' => [
                [
                    'amount' => (int) round($pedido->getValor() * 100),
                    'description' => $this->limitText((string) $pedido->getNomeDoItem() ?: 'Item', 255),
                    'quantity' => 1,
                    'code' => (string) $pedido->getId()
                ]
            ],
            'payments' => [
                [
                    'payment_method' => 'boleto',
                    'boleto' => [
                        'bank'           => '197',
                        'instructions'   => $this->limitText((string) $pedido->getDescricaoFatura() ?: 'Pagamento', 256),
                        'due_at'         => date('Y-m-d\TH:i:s\Z', strtotime('+3 days')),
                        'document_number'=> $this->limitText(preg_replace('/\D/', '', (string) $pedido->getId()) ?: '1', 16),
                        'type'           => 'DM',
                    ]
                ]
            ],
            'closed' => true
        ];

        $response = $this->makeRequest('POST', 'orders', $payload, $this->getHeaders());

        return StoneMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);
    }

    /**
     * Gera uma URL de Checkout Hospedado Seguro (Link de Pagamento) na infraestrutura da Stone/Pagar.me v5.
     *
     * @param Cliente &$cliente Referência do cliente. O vínculo impede que outra pessoa preencha o checkout com dados divergentes.
     * @param Pedido $pedido Dados financeiros (valor nominal sem formatação, convertido internamente para centavos).
     * @param array<string, mixed>|null $opcoes Suporta as chaves: 'validade_segundos' (int), 'metodos_aceitos' (array) e 'url_sucesso' (string).
     * @return Cobranca Entidade contendo a URL de pagamento segura gerada (payment_url).
     * @throws CANNALGatewaysException Se a API rejeitar os parâmetros do checkout ou o tempo de validade solicitado.
     */
    public function linkPagamento(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca
    {
        $this->atualizarCliente($cliente);

        $payload = [
            'customer_id' => $cliente->getIdOperadora(),
            'items' => [
                [
                    'amount' => (int) round($pedido->getValor() * 100),
                    'description' => $this->limitText((string) $pedido->getNomeDoItem() ?: 'Item', 255),
                    'quantity' => 1,
                    'code' => (string) $pedido->getId()
                ]
            ],
            'checkout' => [
                'expires_in' => (int) ($opcoes['validade_segundos'] ?? 86400),
                'billing_address_editable' => false,
                'customer_editable' => false,
                'accepted_payment_methods' => (array) ($opcoes['metodos_aceitos'] ?? ['credit_card', 'pix', 'boleto']),
                'success_url' => (string) ($opcoes['url_sucesso'] ?? 'https://seusite.com.br/sucesso'),
            ],
            'closed' => true
        ];

        $response = $this->makeRequest('POST', 'orders', $payload, $this->getHeaders());
        $cobranca = StoneMapper::map($response, $payload, $this->ultimaResposta(), $pedido, $cliente);

        if (isset($response['checkouts'][0]['payment_url'])) {
            $cobranca->setLinkPagamento((string) $response['checkouts'][0]['payment_url']);
        }

        return $cobranca;
    }

    /**
     * Cria uma assinatura (Subscription) Pagar.me v5 (Recorrência Avulsa sem Plano).
     *
     * @param Cliente &$cliente Referência.
     * @param Pedido $pedido Valor da Mensalidade ou Valor Total a ser dividido em Parcelas.
     * @param string $formaCobranca Cartão ou Boleto.
     * @param Cartao|string|null $cartao Objeto Cartão ou Token.
     * @param array|null $opcoes Ciclo de recorrência.
     * @return Cobranca Cobrança (Subscription) vinculada.
     * @throws CANNALGatewaysException Falha ao gerar o contrato recorrente.
     */
    public function recorrencia(Cliente &$cliente, Pedido $pedido, string $formaCobranca, Cartao|string|null $cartao = null, ?array $opcoes = null): Cobranca
    {
        $this->atualizarCliente($cliente);

        $valorMensalidade = $pedido->getParcelas() > 1 ? ($pedido->getValor() / $pedido->getParcelas()) : $pedido->getValor();

        $payload = [
            'customer_id' => $cliente->getIdOperadora(),
            'payment_method' => strtolower($formaCobranca) === 'boleto' ? 'boleto' : 'credit_card',
            'interval' => $opcoes['ciclo'] ?? 'month',
            'interval_count' => 1,
            'billing_type' => 'prepaid',
            'pricing_scheme' => [
                'scheme_type' => 'unit',
                'price' => (int) round($valorMensalidade * 100)
            ],
            'currency' => 'BRL'
        ];

        if ($payload['payment_method'] === 'credit_card' && $cartao) {
            if ($cartao instanceof Cartao) {
                $payload['card'] = [
                    'number' => $this->cleanDocument($cartao->getNumero()),
                    'holder_name' => $cartao->getNome(),
                    'exp_month' => $cartao->getVencimentoMes(),
                    'exp_year' => $cartao->getVencimentoAno(),
                    'cvv' => $cartao->getCodigo(),
                    'billing_address' => $this->buildAddress($cliente)
                ];
            } else {
                $payload['card_id'] = $cartao;
            }
        }

        $response = $this->makeRequest('POST', 'subscriptions', $payload, $this->getHeaders());

        $cobranca = new Cobranca();
        return $cobranca->setFormaPagamento('recorrencia')
            ->setOperadoraID($response['id'] ?? null)
            ->setConfirmada(($response['status'] ?? '') === 'active')
            ->setOperadora('Pagarme');
    }

    /**
     * Realiza um estorno/reembolso na charge informada.
     *
     * @param string $idCobranca O 'ch_XXXX' do Pagar.me.
     * @param int|float $valor Se o valor for menor que o total, efetua estorno parcial.
     * @return Cobranca Cobrança de estorno.
     * @throws CANNALGatewaysException Se já estiver estornado ou ID for inválido.
     */
    public function estornar(string $idCobranca, int|float $valor): Cobranca
    {
        $payload = [];
        if ($valor > 0) {
            $payload['amount'] = (int) round($valor * 100);
        }

        $response = $this->makeRequest('DELETE', "charges/{$idCobranca}", empty($payload) ? null : $payload, $this->getHeaders());

        $cobranca = new Cobranca();
        return $cobranca->setOperadoraID($response['id'] ?? null)
            ->setOperadoraStatus($response['status'] ?? 'canceled')
            ->setValorCancelado(isset($response['canceled_amount']) ? ($response['canceled_amount'] / 100) : (float) $valor)
            ->setConfirmada(true)
            ->setOperadora('Pagarme');
    }

    /**
     * Cancela uma Charge através de estorno com valor 0 (Delete total).
     *
     * @param string $idCobranca O 'ch_XXXX' da Order.
     * @return bool True se cancelado (estornado total).
     * @throws CANNALGatewaysException Nunca propaga a exceção, retorna bool (false) em caso de falha silenciosa.
     */
    public function cancelar(string $idCobranca): bool
    {
        try {
            $this->estornar($idCobranca, 0);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Consulta uma cobrança (charge).
     *
     * @param string $id ID da charge (ch_xxx).
     * @return Cobranca|null Entidade de cobrança com os dados atualizados.
     * @throws CANNALGatewaysException Em caso de erro na comunicação.
     */
    public function cobranca(string $id): ?Cobranca
    {
        $response = $this->makeRequest('GET', "charges/{$id}", null, $this->getHeaders());

        $cobranca = new Cobranca();
        return $cobranca->setOperadoraID($response['id'] ?? null)
            ->setOperadoraStatus($response['status'] ?? null)
            ->setValorBruto(isset($response['amount']) ? ($response['amount'] / 100) : 0)
            ->setConfirmada(in_array($response['status'] ?? '', ['paid', 'overpaid', 'underpaid']));
    }

    /**
     * Lista cobranças com paginação ou filtros HTTP.
     *
     * @param array $filtros Array associativo de parâmetros da URL.
     * @return Cobranca[] Lista de Cobranças.
     * @throws CANNALGatewaysException Em caso de erro na comunicação.
     */
    public function cobrancas(array $filtros = []): array
    {
        $queryString = http_build_query($filtros);
        $response = $this->makeRequest('GET', "charges?{$queryString}", null, $this->getHeaders());

        $lista = [];
        foreach ($response['data'] ?? [] as $charge) {
            $cobranca = new Cobranca();
            $cobranca->setOperadoraID($charge['id'] ?? null)
                ->setOperadoraStatus($charge['status'] ?? null)
                ->setValorBruto(isset($charge['amount']) ? ($charge['amount'] / 100) : 0);
            $lista[] = $cobranca;
        }
        return $lista;
    }

    /**
     * Recupera dados de liquidação financeira (Payable) do Pagar.me.
     *
     * @param int $charge_id ID do recebível.
     * @return Recebivel|null Entidade com as datas de pagamento e valor líquido.
     * @throws CANNALGatewaysException Caso o endpoint retorne erro.
     */
    public function recebivel(int $charge_id): ?Recebivel
    {
        $response = $this->makeRequest('GET', "payables/{$charge_id}", null, $this->getHeaders());

        $rec = new Recebivel();
        return $rec->setOperadoraId($response['id'])
            ->setValorBruto(isset($response['amount']) ? ($response['amount'] / 100) : 0)
            ->setValorLiquido(isset($response['net_amount']) ? ($response['net_amount'] / 100) : 0)
            ->setDataRecebimento(substr($response['payment_date'] ?? '', 0, 10))
            ->setStatus($response['status'] ?? 'waiting_funds');
    }

    /**
     * Retorna a lista de recebíveis conciliados via Pagar.me V5 vinculados a uma Charge.
     *
     * @param string|null $charge_id Identificador da Charge (ch_xxx).
     * @param int|null $parcela_id Parcela específica.
     * @param string|null $status Status do repasse (paid, waiting_funds).
     * @param int|null $days Retroação em dias.
     * @return array|null
     * @throws CANNALGatewaysException Caso o endpoint retorne erro.
     */
    public function recebiveis(string $charge_id = null, int $parcela_id = null, string $status = null, int $days = null): ?array
    {
        $filtros = [];
        if ($charge_id) $filtros['charge_id'] = $charge_id;
        if ($status) $filtros['status'] = $status;

        $queryString = http_build_query($filtros);
        $response = $this->makeRequest('GET', "payables?{$queryString}", null, $this->getHeaders());

        $lista = [];
        foreach ($response['data'] ?? [] as $payable) {
            $rec = new Recebivel();
            $rec->setOperadoraId($payable['id'])
                ->setValorBruto(isset($payable['amount']) ? ($payable['amount'] / 100) : 0)
                ->setValorLiquido(isset($payable['net_amount']) ? ($payable['net_amount'] / 100) : 0)
                ->setParcela($payable['installment'] ?? 1)
                ->setDataRecebimento(substr($payable['payment_date'] ?? '', 0, 10))
                ->setStatus($payable['status'] ?? 'waiting_funds');
            $lista[] = $rec;
        }
        return $lista;
    }

    /**
     * Registra o Cartão de Crédito no Cofre (Card Token).
     *
     * @param Cliente &$cliente Obrigatório ter o IdOperadora (Customer ID).
     * @param Cartao $cartao Dados brutos a tokenizar.
     * @return Cartao Entidade Cartão atualizada com o "card_id" gravado pelo Pagar.me.
     * @throws CANNALGatewaysException Se houver erro de formatação do cartão na API.
     */
    public function salvarCartao(Cliente &$cliente, Cartao $cartao): Cartao
    {
        if (!$cliente->getIdOperadora()) {
            throw new CANNALGatewaysException("Cliente não cadastrado na operadora para salvar cartão.");
        }

        $payload = [
            'number' => $this->cleanDocument($cartao->getNumero()),
            'holder_name' => $cartao->getNome(),
            'exp_month' => $cartao->getVencimentoMes(),
            'exp_year' => $cartao->getVencimentoAno(),
            'cvv' => $cartao->getCodigo(),
            'billing_address' => $this->buildAddress($cliente)
        ];

        $response = $this->makeRequest('POST', "customers/{$cliente->getIdOperadora()}/cards", $payload, $this->getHeaders());

        if (isset($response['id'])) {
            $cartao->setId($response['id']);
        }

        return $cartao;
    }

    /**
     * Retorna um Array de Objetos "Cartão" associados ao Customer fornecido.
     *
     * @param Cliente &$cliente Entidade Cliente com IdOperadora válido.
     * @return Cartao[] Lista de cartões salvos.
     * @throws CANNALGatewaysException Em caso de erro na obtenção da lista via API.
     */
    public function listarCartoes(Cliente &$cliente): array
    {
        if (!$cliente->getIdOperadora()) {
            return [];
        }

        $response = $this->makeRequest('GET', "customers/{$cliente->getIdOperadora()}/cards", null, $this->getHeaders());

        $cards = [];
        foreach ($response['data'] ?? [] as $cardData) {
            $cartao = new Cartao();
            $cartao->setId($cardData['id'])
                ->setNome($cardData['holder_name'] ?? '')
                ->setUltimosQuatro($cardData['last_four_digits'] ?? '')
                ->setBandeira($cardData['brand'] ?? '');
            $cards[] = $cartao;
        }

        return $cards;
    }

    /**
     * Remove o vínculo e Tokenização de um Cartão armazenado na Stone (Pagar.me v5).
     * Agora totalmente funcional graças à injeção da entidade Cliente.
     *
     * @param Cliente $cliente Entidade Cliente contendo o ID da operadora obrigatório.
     * @param Cartao $cartao Entidade Cartão contendo o ID/Token a ser excluído.
     * @return bool Retorna true em caso de sucesso na deleção (HTTP 200).
     * @throws CANNALGatewaysException Se o cliente/cartão não possuírem identificadores válidos ou a API retornar erro.
     */
    public function deletarCartao(Cliente $cliente, Cartao $cartao): bool
    {
        if (!$cliente->getIdOperadora()) {
            throw new CANNALGatewaysException('O cliente informado não possui ID de operadora (Customer ID) vinculado na Stone.');
        }

        if (!$cartao->getId()) {
            throw new CANNALGatewaysException('O cartão informado não possui um ID ou Token válido para exclusão.');
        }

        $customerId = $cliente->getIdOperadora();
        $cardId = $cartao->getId();

        // O Pagar.me V5 exige o Customer ID e o Card ID na mesma rota para exclusão segura
        $this->makeRequest('DELETE', "customers/{$customerId}/cards/{$cardId}", null, $this->getHeaders());

        return true;
    }

    /**
     * Força a retentativa de cobrança de uma Charge recusada.
     *
     * @param Cliente &$cliente Entidade Cliente.
     * @param Pedido $pedido Dados do Pedido.
     * @param Cartao|string $cartao O novo cartão para tentar autorizar.
     * @param array|null $opcoes Deve obrigatoriamente conter a chave 'charge_id' da transação falha original.
     * @return Cobranca Cobrança atualizada.
     * @throws CANNALGatewaysException Em caso de rejeição no novo cartão.
     */
    public function reprocessarCobrancaRecusada(Cliente &$cliente, Pedido $pedido, Cartao|string $cartao, ?array $opcoes = null): Cobranca
    {
        $idCobranca = $opcoes['charge_id'] ?? null;
        if (!$idCobranca) {
            throw new CANNALGatewaysException('O charge_id é obrigatório nas $opcoes para retentativa no Pagar.me.');
        }

        $payload = [];
        if ($cartao instanceof Cartao) {
            $payload['card'] = [
                'number' => $this->cleanDocument($cartao->getNumero()),
                'holder_name' => $cartao->getNome(),
                'exp_month' => $cartao->getVencimentoMes(),
                'exp_year' => $cartao->getVencimentoAno(),
                'cvv' => $cartao->getCodigo()
            ];
        } else {
            $payload['card_id'] = $cartao;
        }

        $response = $this->makeRequest('POST', "charges/{$idCobranca}/retry", $payload, $this->getHeaders());

        $cobranca = new Cobranca();
        return $cobranca->setOperadoraID($response['id'] ?? null)
            ->setOperadoraStatus($response['status'] ?? null)
            ->setConfirmada(in_array($response['status'] ?? '', ['paid', 'overpaid']));
    }

    /** Stone não suporta Pix Automático nesta integração. */
    public function pixAutomatico(Cliente &$cliente, Pedido $pedido, ?array $opcoes = null): Cobranca
    {
        throw new CANNALGatewaysException('Stone não suporta Pix Automático neste gateway.');
    }
}
