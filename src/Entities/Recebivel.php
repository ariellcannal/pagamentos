<?php

declare(strict_types=1);

namespace CANNAL\Entities;

/**
 * Entidade Recebível.
 * Representa a liquidação financeira (Payable) que efetivamente cai na conta bancária.
 */
class Recebivel extends AbstractEntity
{
    /** @var int|null ID local no sistema */
    protected ?int $id = null;

    /** @var string|null ID da parcela ou recebível no gateway */
    protected ?string $operadoraId = null;

    /** @var string|null Status do recebível ('waiting_funds', 'paid', etc.) */
    protected ?string $operadoraStatus = null;

    /** @var float|null Valor cheio da parcela */
    protected ?float $valorBruto = null;

    /** @var float|null Valor com desconto das taxas do gateway */
    protected ?float $valorLiquido = null;

    /** @var float|null Custo da transação / MDR */
    protected ?float $taxa = null;

    /** @var float|null Valor estornado desta parcela específica */
    protected ?float $estornoValor = null;

    /** @var string|null Data prevista para o dinheiro cair na conta (Y-m-d) */
    protected ?string $dataPrevista = null;

    /** @var string|null Data em que o pagamento foi liquidado de fato (Y-m-d) */
    protected ?string $dataRecebimento = null;

    /** @var int|null Número da parcela referente (ex: 1 para PIX, 1 a 12 para Cartão) */
    protected ?int $parcela = null;

    /** @var string|null ID da Cobrança original que gerou este recebível */
    protected ?string $idCobrancaOriginal = null;

    /**
     * Construtor com hidratação opcional.
     *
     * @param array|null $array
     * @param string|null $prefix
     */
    public function __construct(?array $array = null, ?string $prefix = null)
    {
        if ($array) {
            $this->importArray($array, $prefix);
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }
    public function setId(?int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getOperadoraId(): ?string
    {
        return $this->operadoraId;
    }
    public function setOperadoraId(?string $operadoraId): self
    {
        $this->operadoraId = $operadoraId;
        return $this;
    }

    public function getOperadoraStatus(): ?string
    {
        return $this->operadoraStatus;
    }
    public function setOperadoraStatus(?string $operadoraStatus): self
    {
        $this->operadoraStatus = $operadoraStatus;
        return $this;
    }

    public function getValorBruto(): ?float
    {
        return $this->valorBruto;
    }
    public function setValorBruto(?float $valorBruto): self
    {
        $this->valorBruto = $valorBruto;
        return $this;
    }

    public function getValorLiquido(): ?float
    {
        return $this->valorLiquido;
    }
    public function setValorLiquido(?float $valorLiquido): self
    {
        $this->valorLiquido = $valorLiquido;
        return $this;
    }

    public function getTaxa(): ?float
    {
        return $this->taxa;
    }
    public function setTaxa(?float $taxa): self
    {
        $this->taxa = $taxa;
        return $this;
    }

    public function getEstornoValor(): ?float
    {
        return $this->estornoValor;
    }
    public function setEstornoValor(?float $estornoValor): self
    {
        $this->estornoValor = $estornoValor;
        return $this;
    }

    public function getDataPrevista(): ?string
    {
        return $this->dataPrevista;
    }
    public function setDataPrevista(?string $dataPrevista): self
    {
        $this->dataPrevista = $dataPrevista;
        return $this;
    }

    public function getDataRecebimento(): ?string
    {
        return $this->dataRecebimento;
    }
    public function setDataRecebimento(?string $dataRecebimento): self
    {
        $this->dataRecebimento = $dataRecebimento;
        return $this;
    }

    public function getParcela(): ?int
    {
        return $this->parcela;
    }
    public function setParcela(?int $parcela): self
    {
        $this->parcela = $parcela;
        return $this;
    }

    public function getIdCobrancaOriginal(): ?string
    {
        return $this->idCobrancaOriginal;
    }
    public function setIdCobrancaOriginal(?string $idCobrancaOriginal): self
    {
        $this->idCobrancaOriginal = $idCobrancaOriginal;
        return $this;
    }

    /**
     * Alias de retrocompatibilidade
     */
    public function setStatus(?string $status): self
    {
        return $this->setOperadoraStatus($status);
    }
}
