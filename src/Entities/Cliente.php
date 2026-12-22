<?php

declare(strict_types=1);

namespace CANNAL\Entities;

/**
 * Entidade Cliente (Customer).
 * Utilizada para criação ou sincronização do perfil do pagador junto aos Gateways.
 */
class Cliente extends AbstractEntity
{
    /** @var int|null ID do usuário na base de dados local */
    protected ?int $id = null;

    /** @var string|null Customer ID fornecido pelo gateway após sincronização */
    protected ?string $idOperadora = null;

    /** @var string|null Nome completo ou Razão Social */
    protected ?string $nome = null;

    /** @var string|null Documento nacional de identificação (CPF ou CNPJ) */
    protected ?string $cpf = null;

    /** @var string|null Data de nascimento (Y-m-d) */
    protected ?string $nascimento = null;

    /** @var string|null Endereço de email de contato */
    protected ?string $email = null;

    /** @var string|null Telefone principal / Celular com DDD */
    protected ?string $celular = null;

    /** @var string|null Logradouro do endereço (Rua, Avenida, etc) */
    protected ?string $endereco = null;

    /** @var string|null Número do imóvel */
    protected ?string $enderecoNumero = null;

    /** @var string|null Complemento (Apto, Sala, Bloco) */
    protected ?string $enderecoComplemento = null;

    /** @var string|null Bairro */
    protected ?string $enderecoBairro = null;

    /** @var string|null Cidade */
    protected ?string $enderecoCidade = null;

    /** @var string|null Sigla do Estado com 2 caracteres (UF) */
    protected ?string $enderecoEstado = null;

    /** @var string|null CEP sem formatação */
    protected ?string $enderecoCep = null;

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
    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getIdOperadora(): ?string
    {
        return $this->idOperadora;
    }
    public function setIdOperadora(?string $idOperadora): self
    {
        $this->idOperadora = $idOperadora;
        return $this;
    }

    public function getNome(): ?string
    {
        return $this->nome;
    }
    public function setNome(?string $nome): self
    {
        $this->nome = $nome;
        return $this;
    }

    public function getCpf(): ?string
    {
        return $this->cpf;
    }
    public function setCpf(?string $cpf): self
    {
        $this->cpf = $cpf;
        return $this;
    }

    public function getNascimento(): ?string
    {
        return $this->nascimento;
    }
    public function setNascimento(?string $nascimento): self
    {
        $this->nascimento = $nascimento;
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }
    public function setEmail(?string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getCelular(): ?string
    {
        return $this->celular;
    }
    public function setCelular(?string $celular): self
    {
        $this->celular = $celular;
        return $this;
    }

    public function getEndereco(): ?string
    {
        return $this->endereco;
    }
    public function setEndereco(?string $endereco): self
    {
        $this->endereco = $endereco;
        return $this;
    }

    public function getEnderecoNumero(): ?string
    {
        return $this->enderecoNumero;
    }
    public function setEnderecoNumero(?string $enderecoNumero): self
    {
        $this->enderecoNumero = $enderecoNumero;
        return $this;
    }

    public function getEnderecoComplemento(): ?string
    {
        return $this->enderecoComplemento;
    }
    public function setEnderecoComplemento(?string $enderecoComplemento): self
    {
        $this->enderecoComplemento = $enderecoComplemento;
        return $this;
    }

    public function getEnderecoBairro(): ?string
    {
        return $this->enderecoBairro;
    }
    public function setEnderecoBairro(?string $enderecoBairro): self
    {
        $this->enderecoBairro = $enderecoBairro;
        return $this;
    }

    public function getEnderecoCidade(): ?string
    {
        return $this->enderecoCidade;
    }
    public function setEnderecoCidade(?string $enderecoCidade): self
    {
        $this->enderecoCidade = $enderecoCidade;
        return $this;
    }

    public function getEnderecoEstado(): ?string
    {
        return $this->enderecoEstado;
    }
    public function setEnderecoEstado(?string $enderecoEstado): self
    {
        $this->enderecoEstado = $enderecoEstado;
        return $this;
    }

    public function getEnderecoCep(): ?string
    {
        return $this->enderecoCep;
    }
    public function setEnderecoCep(?string $enderecoCep): self
    {
        $this->enderecoCep = $enderecoCep;
        return $this;
    }
}
