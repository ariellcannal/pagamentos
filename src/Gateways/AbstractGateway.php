<?php

declare(strict_types=1);

namespace CANNAL\Gateways;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use CANNAL\Exceptions\CANNALGatewaysException;
use Throwable;

/**
 * Classe base abstrata para todos os Gateways de Pagamento.
 * Fornece a infraestrutura comum de requisições HTTP e formatação de dados.
 */
abstract class AbstractGateway
{
    protected string $key;
    protected string $nome;
    protected bool $sandbox;
    protected LoggerInterface $logger;
    protected ?Client $httpClient = null;
    private ?string $ultimaRequisicao = null;
    private ?string $ultimaResposta = null;

    /**
     * Inicializa a infraestrutura básica do Gateway.
     *
     * @param string $key Chave de API, Token ou Client ID principal.
     * @param string|null $nome Nome customizado da operadora (ex: "Pagarme Loja 1").
     * @param LoggerInterface|null $logger Instância do Logger PSR-3 para rastreabilidade.
     * @param bool $sandbox Define se o gateway deve operar no ambiente de testes (true) ou produção (false).
     */
    public function __construct(
        string $key,
        ?string $nome = null,
        ?LoggerInterface $logger = null,
        bool $sandbox = true
    ) {
        $this->key = $key;
        $this->nome = $nome ?: $this->getDefaultName();
        $this->logger = $logger ?? new NullLogger();
        $this->sandbox = $sandbox;
    }

    /**
     * Retorna o nome padrão do Gateway (ex: 'Asaas', 'Inter', 'Pagarme').
     *
     * @return string
     */
    abstract protected function getDefaultName(): string;

    /**
     * Retorna a URL base (Base URI) da API do Gateway.
     * Deve considerar a propriedade $this->sandbox para retornar o endpoint correto.
     *
     * @return string
     */
    abstract protected function getBaseUrl(): string;

    /**
     * Obtém o nome definido para a operadora.
     *
     * @return string
     */
    public function getNome(): string
    {
        return $this->nome;
    }

    /**
     * Retorna a instância do cliente Guzzle (Singleton por requisição).
     *
     * @return Client
     */
    protected function getHttpClient(): Client
    {
        if ($this->httpClient === null) {
            $env = getenv('ENVIRONMENT') ?: getenv('APP_ENV') ?: 'production';
            $verifySsl = (strtolower($env) !== 'development');

            $this->httpClient = new Client([
                'base_uri' => rtrim($this->getBaseUrl(), '/') . '/',
                'verify' => $verifySsl,
                'timeout' => 30.0,
            ]);
        }
        return $this->httpClient;
    }

    /**
     * Executa a requisição HTTP centralizada e padronizada via Guzzle.
     * Transforma erros de API em Exceções controladas da biblioteca.
     *
     * @param string $method Verbo HTTP ('GET', 'POST', 'PUT', 'DELETE', 'PATCH').
     * @param string $endpoint Caminho relativo do endpoint (ex: 'v3/payments').
     * @param array|null $payload Dados que serão enviados no corpo da requisição (convertidos para JSON).
     * @param array $headers Cabeçalhos HTTP adicionais exigidos pelo gateway (ex: ['Authorization' => 'Bearer token']).
     * @param array $extraOptions Opções extras nativas do Guzzle (ex: certificados SSL locais via ['cert' => 'caminho.pem']).
     * 
     * @return array Resposta da API decodificada de JSON para Array associativo. Retorna array vazio em caso de resposta sem corpo.
     * 
     * @throws CANNALGatewaysException Quando o Gateway retorna um erro HTTP (400, 401, 500, etc).
     * @throws CANNALGatewaysException Quando ocorre falha de conexão, DNS ou Timeout.
     */
    protected function makeRequest(
        string $method,
        string $endpoint,
        ?array $payload = null,
        array $headers = [],
        array $extraOptions = []
    ): array {
        try {
            $options = $extraOptions;

            $headers['Accept'] = $headers['Accept'] ?? 'application/json';

            if ($payload !== null && in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'])) {
                $headers['Content-Type'] = $headers['Content-Type'] ?? 'application/json';
                $options['json'] = $payload;
            }

            $options['headers'] = $headers;

            // Não sobrescreve com null — GETs sem corpo preservam o último payload registrado
            if ($payload !== null) {
                $this->ultimaRequisicao = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            $response = $this->getHttpClient()->request($method, ltrim($endpoint, '/'), $options);

            $content = (string) $response->getBody();
            $this->ultimaResposta = $content;
            $decoded = json_decode($content, true);

            return is_array($decoded) ? $decoded : [];
        } catch (RequestException $e) {
            $responseBody = $e->hasResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;

            $this->logger->error("Erro HTTP ({$statusCode}) no gateway {$this->nome}: {$responseBody}");

            throw new CANNALGatewaysException(
                "Falha na comunicação com {$this->nome}: {$responseBody}",
                $statusCode,
                $e
            );
        } catch (Throwable $e) {
            $this->logger->error("Erro interno no gateway {$this->nome}: " . $e->getMessage());

            throw new CANNALGatewaysException(
                "Erro inesperado ao conectar com {$this->nome}: " . $e->getMessage(),
                0,
                $e
            );
        }
    }

    public function ultimaRequisicao(): ?string
    {
        return $this->ultimaRequisicao;
    }

    public function ultimaResposta(): ?string
    {
        return $this->ultimaResposta;
    }

    /**
     * Empacota o Payload de envio e a Resposta do Gateway em uma única string JSON.
     * Ideal para salvar no banco de dados na entidade de Cobrança para auditoria.
     *
     * @param array|null $requestPayload Dados enviados à operadora.
     * @param array|string $responsePayload Resposta bruta ou decodificada da operadora.
     * 
     * @return string String em formato JSON estruturado sem barras de escape.
     */
    protected function wrapRequestResponse(?array $requestPayload, array|string $responsePayload): string
    {
        return json_encode([
            'request' => $requestPayload,
            'response' => $responsePayload,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Remove formatações de CPF ou CNPJ (pontos, traços, barras), mantendo apenas os números.
     *
     * @param string|null $document Documento formatado ou não.
     * 
     * @return string Apenas os dígitos numéricos.
     */
    protected function cleanDocument(?string $document): string
    {
        return preg_replace('/\D+/', '', (string) $document);
    }

    /**
     * Limita uma string a um número máximo de caracteres, cortando-a de forma segura (Multi-byte).
     * Útil para obedecer limites estritos de campos descritivos de bancos (ex: 80 caracteres em Boletos).
     *
     * @param string $text O texto original a ser limitado.
     * @param int $max O limite máximo de caracteres permitidos.
     * 
     * @return string O texto sanitizado e cortado.
     */
    protected function limitText(string $text, int $max): string
    {
        $text = trim($text);
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $max);
        }
        return substr($text, 0, $max);
    }
}
