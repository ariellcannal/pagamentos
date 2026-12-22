<?php

declare(strict_types=1);

namespace CANNAL\Entities;

/**
 * Entidade Cartão.
 * Pode representar dados brutos (capturados via formulário) ou um Token armazenado (Cofre).
 */
class Cartao extends AbstractEntity
{
    /** @var string|null Card ID ou Token registrado na operadora */
    protected ?string $id = null;

    /** @var string|null PAN do Cartão completo (não deve ser armazenado localmente) */
    protected ?string $numero = null;

    /** @var string|null Código de Segurança (CVV/CVC) */
    protected ?string $codigo = null;

    /** @var int|null Mês de validade do cartão (01 a 12) */
    protected ?int $vencimentoMes = null;

    /** @var int|null Ano de validade com 2 ou 4 dígitos */
    protected ?int $vencimentoAno = null;

    /** @var string|null Nome impresso no cartão */
    protected ?string $nome = null;

    /** @var bool Flag para sinalizar ao gateway que deseja tokenizar o cartão para futuras compras */
    protected bool $salvar = true;

    /** @var string|null Últimos quatro dígitos (usado em retornos de cofre) */
    protected ?string $ultimosQuatro = null;

    /** @var string|null Bandeira detectada (Visa, Mastercard, Amex, etc) */
    protected ?string $bandeira = null;

    public function __construct() {}

    public function getId(): ?string
    {
        return $this->id;
    }
    public function setId(?string $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getNumero(): ?string
    {
        return $this->numero;
    }
    public function setNumero(string $numero): self
    {
        $this->numero = $numero;
        return $this;
    }

    public function getCodigo(): ?string
    {
        return $this->codigo;
    }
    public function setCodigo(string $codigo): self
    {
        $this->codigo = $codigo;
        return $this;
    }

    public function getVencimentoMes(): ?int
    {
        return $this->vencimentoMes;
    }
    public function setVencimentoMes(int $vencimentoMes): self
    {
        $this->vencimentoMes = $vencimentoMes;
        return $this;
    }

    public function getVencimentoAno(): ?int
    {
        return $this->vencimentoAno;
    }
    public function setVencimentoAno(int $vencimentoAno): self
    {
        $this->vencimentoAno = $vencimentoAno;
        return $this;
    }

    public function getNome(): ?string
    {
        return $this->nome;
    }
    public function setNome(string $nome): self
    {
        $this->nome = $nome;
        return $this;
    }

    public function getSalvar(): bool
    {
        return $this->salvar;
    }
    public function setSalvar(bool $salvar): self
    {
        $this->salvar = $salvar;
        return $this;
    }

    public function getUltimosQuatro(): ?string
    {
        return $this->ultimosQuatro;
    }
    public function setUltimosQuatro(?string $ultimosQuatro): self
    {
        $this->ultimosQuatro = $ultimosQuatro;
        return $this;
    }

    public function getBandeira(): ?string
    {
        return $this->bandeira;
    }
    public function setBandeira(?string $bandeira): self
    {
        $this->bandeira = $bandeira;
        return $this;
    }
}
