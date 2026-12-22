<?php

declare(strict_types=1);

namespace CANNAL\Entities;

/**
 * Entidade Pedido.
 * Contém as informações transacionais e financeiras de origem antes do processamento.
 */
class Pedido extends AbstractEntity
{
    /** @var string Identificador único do pedido no sistema */
    protected string $id;

    /** @var float Valor financeiro total do pedido */
    protected float $valor;

    /** @var int Número de parcelas (1 para à vista) */
    protected int $parcelas;

    /** @var string Soft descriptor para faturas de cartão (geralmente limitado a 13 char) */
    protected string $descricaoFatura;

    /** @var string Descrição detalhada do item/carrinho (Usado em boletos) */
    protected string $descricaoPedido;

    /** @var string|null Data de vencimento customizada para boleto/pix (Y-m-d) */
    protected ?string $vencimento = null;

    /** @var array Instruções dinâmicas para boleto (máximo de 4 linhas recomendável) */
    protected array $instrucoes = [];

    /**
     * Inicializa o Pedido.
     *
     * @param string $id Identificador único do pedido no sistema.
     * @param float $valor Valor financeiro total.
     * @param int $parcelas Número de parcelas (1 para à vista).
     * @param string $descricaoFatura Soft descriptor para faturas de cartão.
     * @param string $descricaoPedido Descrição detalhada do item/carrinho.
     */
    public function __construct(string $id, float $valor, int $parcelas, string $descricaoFatura, string $descricaoPedido)
    {
        $this->id = $id;
        $this->valor = $valor;
        $this->parcelas = $parcelas;
        $this->descricaoFatura = $descricaoFatura;
        $this->descricaoPedido = $descricaoPedido;
    }

    public function getId(): string
    {
        return $this->id;
    }
    public function setId(string $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getValor(): float
    {
        return $this->valor;
    }
    public function setValor(float $valor): self
    {
        $this->valor = $valor;
        return $this;
    }

    public function getParcelas(): int
    {
        return $this->parcelas;
    }
    public function setParcelas(int $parcelas): self
    {
        $this->parcelas = $parcelas;
        return $this;
    }

    public function getDescricaoFatura(): string
    {
        return $this->descricaoFatura;
    }
    public function setDescricaoFatura(string $descricaoFatura): self
    {
        $this->descricaoFatura = $descricaoFatura;
        return $this;
    }

    public function getDescricaoPedido(): string
    {
        return $this->descricaoPedido;
    }
    public function setDescricaoPedido(string $descricaoPedido): self
    {
        $this->descricaoPedido = $descricaoPedido;
        return $this;
    }

    public function getNomeDoItem(): string
    {
        return $this->getDescricaoPedido();
    }
    public function setNomeDoItem(string $nomeDoItem): self
    {
        return $this->setDescricaoPedido($nomeDoItem);
    }

    public function getVencimento(): ?string
    {
        return $this->vencimento;
    }
    public function setVencimento(?string $vencimento): self
    {
        $this->vencimento = $vencimento;
        return $this;
    }

    public function getInstrucoes(): array
    {
        return $this->instrucoes;
    }

    /**
     * Define as instruções do boleto, limitando a 4 itens.
     *
     * @param array $instrucoes
     * @return self
     */
    public function setInstrucoes(array $instrucoes): self
    {
        $this->instrucoes = array_slice(array_values($instrucoes), 0, 4);
        return $this;
    }

    /**
     * Adiciona uma instrução se o limite de 4 não for excedido.
     *
     * @param string $instrucao
     * @return self
     */
    public function adicionarInstrucao(string $instrucao): self
    {
        if (count($this->instrucoes) >= 4) {
            return $this;
        }

        $this->instrucoes[] = $instrucao;
        return $this;
    }

    /**
     * Remove uma instrução específica.
     *
     * @param string $instrucao
     * @return self
     */
    public function removerInstrucao(string $instrucao): self
    {
        $this->instrucoes = array_values(array_filter(
            $this->instrucoes,
            static fn(string $item): bool => $item !== $instrucao
        ));
        return $this;
    }

    /**
     * Alias para adicionar instrução.
     *
     * @param string $instrucao
     *
     * @return static
     */
    public function addInstrucao(string $instrucao): self
    {
        return $this->adicionarInstrucao($instrucao);
    }

    /**
     * Limpa todas as instruções.
     *
     * @return self
     */
    public function limparInstrucoes(): self
    {
        $this->instrucoes = [];
        return $this;
    }
}
