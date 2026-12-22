<?php

declare(strict_types=1);

namespace CANNAL\Entities;

/**
 * Entidade central de Cobrança (Transação).
 * Representa o estado financeiro de um pedido após comunicação com o Gateway.
 */
class Cobranca extends AbstractEntity
{
    /** @var int|null ID interno no seu banco de dados */
    protected ?int $id = null;

    /** @var string|null Nome do gateway de pagamento (ex: 'Asaas', 'Stone', 'Inter') */
    protected ?string $operadora = null;

    /** @var string|null ID único da transação ou cobrança gerado pelo gateway */
    protected ?string $operadoraId = null;

    /** @var string|null Resposta bruta (JSON serializado) recebida do gateway */
    protected ?string $operadoraResposta = null;

    /** @var string|null Forma de pagamento ('pix', 'boleto', 'cartao', 'recorrencia') */
    protected ?string $formaPagamento = null;

    /** @var string|null Status interno normalizado da sua aplicação (ex: 'PENDENTE', 'PAGO') */
    protected ?string $status = null;

    /** @var string|null Status bruto retornado pelo gateway (ex: 'WAITING_FUNDS', 'CONFIRMED') */
    protected ?string $operadoraStatus = null;

    /** @var bool Flag que indica se o dinheiro está garantido (transação aprovada/paga) */
    protected bool $confirmada = false;

    /** @var float|null Valor total cobrado do cliente */
    protected ?float $valorBruto = null;

    /** @var float|null Valor líquido a receber (após taxas) */
    protected ?float $valorLiquido = null;

    /** @var float|null Valor retido em taxas pelo gateway */
    protected ?float $valorTaxa = null;

    /** @var float|null Valor que foi estornado ou cancelado */
    protected ?float $valorCancelado = null;

    /** @var string|null Data de criação da cobrança (Y-m-d H:i:s) */
    protected ?string $dataCriacao = null;

    /** @var string|null Data limite para pagamento de boletos ou pix (Y-m-d H:i:s) */
    protected ?string $dataVencimento = null;

    /** @var string|null Data em que o pagamento foi efetivado (Y-m-d H:i:s) */
    protected ?string $dataPagamento = null;

    /** @var string|null Data em que a cobrança foi cancelada ou estornada (Y-m-d H:i:s) */
    protected ?string $dataCancelamento = null;

    /** @var string|null Payload copia e cola do Pix */
    protected ?string $pixCopiaECola = null;

    /** @var string|null Imagem do QR Code Pix em Base64 (formato data:image/png;base64,...) */
    protected ?string $pixQrCode = null;

    /** @var string|null URL da fatura ou link de pagamento público do gateway */
    protected ?string $linkPagamento = null;

    /** @var string|null Linha digitável do boleto bancário */
    protected ?string $boletoLinhaDigitavel = null;

    /** @var string|null Código de barras do boleto bancário */
    protected ?string $boletoCodigoDeBarras = null;

    /** @var string|null URL pública para o PDF do boleto */
    protected ?string $boletoPdf = null;

    /** @var string|null Número de identificação único do boleto (nosso número) */
    protected ?string $boletoNossoNumero = null;

    /** @var string|null Máscara do cartão de crédito usado (ex: Visa final 1234) */
    protected ?string $cartaoMascara = null;

    /** @var string|null Bandeira do cartão (Visa, Mastercard, etc) */
    protected ?string $cartaoBandeira = null;

    /** @var int|null Número de parcelas escolhidas no cartão */
    protected ?int $parcelas = null;

    /** @var array|null Lista de erros retornados pela API ou antifraude */
    protected ?array $erros = null;

    /** @var Pedido|null Pedido que originou esta cobrança */
    protected ?Pedido $pedido = null;

    /** @var Cliente|null Cliente pagador */
    protected ?Cliente $cliente = null;

    /**
     * Construtor com hidratação opcional.
     *
     * @param array|null $array Array associativo de dados.
     * @param string|null $prefix Prefixo das chaves do array (opcional).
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

    public function getOperadora(): ?string
    {
        return $this->operadora;
    }
    public function setOperadora(?string $operadora): self
    {
        $this->operadora = $operadora;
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

    public function getOperadoraResposta(): ?string
    {
        return $this->operadoraResposta;
    }
    public function setOperadoraResposta(?string $operadoraResposta): self
    {
        $this->operadoraResposta = $operadoraResposta;
        return $this;
    }

    public function getFormaPagamento(): ?string
    {
        return $this->formaPagamento;
    }
    public function setFormaPagamento(?string $formaPagamento): self
    {
        $this->formaPagamento = $formaPagamento;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }
    public function setStatus(?string $status): self
    {
        $this->status = $status;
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

    public function isConfirmada(): bool
    {
        return $this->confirmada;
    }
    public function setConfirmada(bool $confirmada): self
    {
        $this->confirmada = $confirmada;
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

    public function getValorTaxa(): ?float
    {
        return $this->valorTaxa;
    }
    public function setValorTaxa(?float $valorTaxa): self
    {
        $this->valorTaxa = $valorTaxa;
        return $this;
    }

    public function getValorCancelado(): ?float
    {
        return $this->valorCancelado;
    }
    public function setValorCancelado(?float $valorCancelado): self
    {
        $this->valorCancelado = $valorCancelado;
        return $this;
    }

    public function getDataCriacao(): ?string
    {
        return $this->dataCriacao;
    }
    public function setDataCriacao(?string $dataCriacao): self
    {
        $this->dataCriacao = $dataCriacao;
        return $this;
    }

    public function getDataVencimento(): ?string
    {
        return $this->dataVencimento;
    }
    public function setDataVencimento(?string $dataVencimento): self
    {
        $this->dataVencimento = $dataVencimento;
        return $this;
    }

    public function getDataPagamento(): ?string
    {
        return $this->dataPagamento;
    }
    public function setDataPagamento(?string $dataPagamento): self
    {
        $this->dataPagamento = $dataPagamento;
        return $this;
    }

    public function getDataCancelamento(): ?string
    {
        return $this->dataCancelamento;
    }
    public function setDataCancelamento(?string $dataCancelamento): self
    {
        $this->dataCancelamento = $dataCancelamento;
        return $this;
    }

    public function getPixCopiaECola(): ?string
    {
        return $this->pixCopiaECola;
    }
    public function setPixCopiaECola(?string $pixCopiaECola): self
    {
        $this->pixCopiaECola = $pixCopiaECola;
        return $this;
    }

    public function getPixQrCode(): ?string
    {
        return $this->pixQrCode;
    }
    public function setPixQrCode(?string $pixQrCode): self
    {
        $this->pixQrCode = $pixQrCode;
        return $this;
    }

    public function getLinkPagamento(): ?string
    {
        return $this->linkPagamento;
    }
    public function setLinkPagamento(?string $linkPagamento): self
    {
        $this->linkPagamento = $linkPagamento;
        return $this;
    }

    public function getBoletoLinhaDigitavel(): ?string
    {
        return $this->boletoLinhaDigitavel;
    }
    public function setBoletoLinhaDigitavel(?string $boletoLinhaDigitavel): self
    {
        $this->boletoLinhaDigitavel = $boletoLinhaDigitavel;
        return $this;
    }

    public function getBoletoCodigoDeBarras(): ?string
    {
        return $this->boletoCodigoDeBarras;
    }
    public function setBoletoCodigoDeBarras(?string $boletoCodigoDeBarras): self
    {
        $this->boletoCodigoDeBarras = $boletoCodigoDeBarras;
        return $this;
    }

    public function getBoletoPdf(): ?string
    {
        return $this->boletoPdf;
    }
    public function setBoletoPdf(?string $boletoPdf): self
    {
        $this->boletoPdf = $boletoPdf;
        return $this;
    }

    public function getBoletoNossoNumero(): ?string
    {
        return $this->boletoNossoNumero;
    }
    public function setBoletoNossoNumero(?string $boletoNossoNumero): self
    {
        $this->boletoNossoNumero = $boletoNossoNumero;
        return $this;
    }

    public function getCartaoMascara(): ?string
    {
        return $this->cartaoMascara;
    }
    public function setCartaoMascara(?string $cartaoMascara): self
    {
        $this->cartaoMascara = $cartaoMascara;
        return $this;
    }

    public function getCartaoBandeira(): ?string
    {
        return $this->cartaoBandeira;
    }
    public function setCartaoBandeira(?string $cartaoBandeira): self
    {
        $this->cartaoBandeira = $cartaoBandeira;
        return $this;
    }

    public function getParcelas(): ?int
    {
        return $this->parcelas;
    }
    public function setParcelas(?int $parcelas): self
    {
        $this->parcelas = $parcelas;
        return $this;
    }

    public function getErros(): ?array
    {
        return $this->erros;
    }

    public function setErros(?array $erros): self
    {
        $this->erros = $erros;
        return $this;
    }

    /**
     * Compat: aceita a string legada separada por ' | ' ou um array de erros.
     *
     * @param string|array<int, string> $erros
     *
     * @return static
     */
    public function setOperadoraErros(string|array $erros): self
    {
        if (is_string($erros)) {
            $this->erros = explode(' | ', $erros);
        } else {
            $this->erros = $erros;
        }
        return $this;
    }

    public function getPedido(): ?Pedido
    {
        return $this->pedido;
    }
    public function setPedido(?Pedido $pedido): self
    {
        $this->pedido = $pedido;
        return $this;
    }

    public function getCliente(): ?Cliente
    {
        return $this->cliente;
    }
    public function setCliente(?Cliente $cliente): self
    {
        $this->cliente = $cliente;
        return $this;
    }
}
