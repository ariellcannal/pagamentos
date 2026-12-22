<?php

declare(strict_types=1);

namespace CANNAL\DTO;

use CANNAL\Exceptions\CANNALGatewaysException;

/**
 * Data Transfer Object (DTO) para armazenamento e validação de credenciais
 * dos gateways de pagamento. Garante que os dados obrigatórios para cada banco
 * estejam presentes antes da instanciação.
 */
class CredenciaisAutenticacao
{
    public const BANCO_STONE = 'stone';
    public const BANCO_ASAAS = 'asaas';
    public const BANCO_C6 = 'c6';
    public const BANCO_INTER = 'inter';

    private string $banco;
    private string $chavePublica;
    private string $chavePrivada;
    private ?string $certificado;
    private ?string $chaveArquivo;
    private ?string $senhaCertificado;
    private ?string $nomeOperadora;
    private bool $sandbox;

    /**
     * @param string $banco Nome identificador do banco (ex: 'pagarme', 'inter').
     * @param string $chavePublica Chave pública, Client ID ou token genérico.
     * @param string $chavePrivada Chave privada, Secret Key ou Client Secret.
     * @param bool $sandbox True para ambiente de testes, False para produção.
     * @param string|null $nomeOperadora Nome de exibição da operadora.
     * @param string|null $certificado Caminho físico para o certificado (.crt/.pem) para mTLS.
     * @param string|null $chaveArquivo Caminho físico para a chave privada do certificado.
     * @param string|null $senhaCertificado Senha do certificado mTLS (se aplicável).
     * @throws CANNALGatewaysException Se as credenciais mínimas para o banco não forem fornecidas.
     */
    public function __construct(
        string $banco,
        string $chavePublica,
        string $chavePrivada,
        bool $sandbox = true,
        ?string $nomeOperadora = null,
        ?string $certificado = null,
        ?string $chaveArquivo = null,
        ?string $senhaCertificado = null
    ) {
        $this->banco = strtolower(trim($banco));
        $this->chavePublica = trim($chavePublica);
        $this->chavePrivada = trim($chavePrivada);
        $this->sandbox = $sandbox;
        $this->nomeOperadora = $nomeOperadora;
        $this->certificado = $this->resolvePath($certificado);
        $this->chaveArquivo = $this->resolvePath($chaveArquivo);
        $this->senhaCertificado = $senhaCertificado;

        $this->validate();
    }

    /**
     * Valida as regras de negócio e obrigatoriedade de credenciais por banco.
     *
     * @throws CANNALGatewaysException Caso os requisitos de autenticação do banco não sejam cumpridos.
     */
    public function validate(): void
    {
        $bancosValidos = [
            self::BANCO_STONE,
            self::BANCO_ASAAS,
            self::BANCO_C6,
            self::BANCO_INTER,
        ];

        if (!in_array($this->banco, $bancosValidos, true)) {
            throw new CANNALGatewaysException('Banco inválido: ' . $this->banco);
        }

        if ($this->banco === self::BANCO_STONE || $this->banco === self::BANCO_ASAAS) {
            if ($this->chavePrivada === '') {
                throw new CANNALGatewaysException('A chavePrivada é obrigatória para ' . $this->banco . '.');
            }
        }

        if ($this->banco === self::BANCO_INTER) {
            if ($this->chavePublica === '' || $this->chavePrivada === '') {
                throw new CANNALGatewaysException('As chaves Pública e Privada são obrigatórias para o Inter.');
            }

            if ($this->certificado === null || trim($this->certificado) === '') {
                throw new CANNALGatewaysException('O Banco Inter exige o caminho do certificado mTLS (.crt/.pem).');
            }
        }

        if ($this->banco === self::BANCO_C6) {
            $temCredenciaisHeader = $this->chavePublica !== '' && $this->chavePrivada !== '';
            $temCredenciaisMtls = ($this->certificado !== null && trim($this->certificado) !== '')
                && ($this->chaveArquivo !== null && trim($this->chaveArquivo) !== '');

            if (! $temCredenciaisHeader && ! $temCredenciaisMtls) {
                throw new CANNALGatewaysException('Para o C6 Bank, informe (chavePublica + chavePrivada) ou (certificado + chaveArquivo).');
            }
        }
    }

    /**
     * Instancia o DTO lendo automaticamente as variáveis de ambiente.
     *
     * @param string $banco O nome do banco.
     * @param string|null $prefixo Prefixo das variáveis (ex: 'ASAAS_'). Se nulo, assume "BANCO_".
     * @return self
     * @throws CANNALGatewaysException
     */
    public static function fromEnv(string $banco, ?string $prefixo = null): self
    {
        $bancoNormalizado = strtolower(trim($banco));
        $prefixoFinal = $prefixo ?: strtoupper($bancoNormalizado) . '_';

        $chavePublica = (string) getenv($prefixoFinal . 'CHAVE_PUBLICA');
        // Fallback para gateways que usam chave única (ex: ASAAS_CHAVE_API)
        $chavePrivada = (string) (getenv($prefixoFinal . 'CHAVE_PRIVADA') ?: getenv($prefixoFinal . 'CHAVE_API') ?: '');
        $sandboxRaw = getenv($prefixoFinal . 'SANDBOX');
        $sandbox = $sandboxRaw === false ? true : filter_var($sandboxRaw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        if ($sandbox === null) {
            $sandbox = true;
        }

        return new self(
            banco: $bancoNormalizado,
            chavePublica: $chavePublica,
            chavePrivada: $chavePrivada,
            sandbox: $sandbox,
            nomeOperadora: getenv($prefixoFinal . 'NOME_OPERADORA') ?: null,
            certificado: getenv($prefixoFinal . 'CERTIFICADO') ?: null,
            chaveArquivo: getenv($prefixoFinal . 'CHAVE_ARQUIVO') ?: null,
            senhaCertificado: getenv($prefixoFinal . 'SENHA_CERTIFICADO') ?: null,
        );
    }

    /**
     * Tenta resolver caminhos relativos (ex: ./cert.pem) para o caminho absoluto
     * exigido pelo motor HTTP (cURL/Guzzle).
     *
     * @param string|null $path Caminho informado no .env ou construtor.
     * @return string|null Caminho absoluto caso o arquivo exista.
     */
    private function resolvePath(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $realPath = realpath($path);

        // Retorna o caminho absoluto (se achou) ou a string original (para facilitar o debug se falhar)
        return $realPath !== false ? $realPath : trim($path);
    }

    public function getBanco(): string
    {
        return $this->banco;
    }
    public function getTipo(): string
    {
        return $this->getBanco();
    }
    public function getChavePublica(): string
    {
        return $this->chavePublica;
    }
    public function getChavePrivada(): string
    {
        return $this->chavePrivada;
    }
    public function getCertificado(): ?string
    {
        return $this->certificado;
    }
    public function getSenhaCertificado(): ?string
    {
        return $this->senhaCertificado;
    }
    public function getChaveArquivo(): ?string
    {
        return $this->chaveArquivo;
    }
    public function getNomeOperadora(): ?string
    {
        return $this->nomeOperadora;
    }
    public function isSandbox(): bool
    {
        return $this->sandbox;
    }
}
