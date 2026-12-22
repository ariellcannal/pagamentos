<?php

declare(strict_types=1);

namespace CANNAL\Gateways\Mappers;

use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Entities\Cobranca;
use CANNAL\Interfaces\BancoMapperInterface;

/**
 * Classe abstrata responsável por traduzir e padronizar as respostas cruas
 * dos Gateways de pagamento para o ecossistema interno da aplicação.
 */
abstract class AbstractBancoMapper implements BancoMapperInterface
{
    // constantes PSR-3-like de status padronizados
    /** @var string Cobrança recém-criada, aguardando ação do pagador. */
    public const STATUS_CRIADA = 'CRIADA';
    /** @var string Cobrança em processamento ou aguardando confirmação. */
    public const STATUS_EM_PROCESSAMENTO = 'EM_PROCESSAMENTO';
    /** @var string Pagamento confirmado e dinheiro garantido. */
    public const STATUS_PAGAMENTO_RECEBIDO = 'PAGAMENTO_RECEBIDO';
    /** @var string Cobrança expirada após o vencimento sem pagamento. */
    public const STATUS_PAGAMENTO_VENCIDO = 'PAGAMENTO_VENCIDO';
    /** @var string Cobrança cancelada ou baixada manualmente. */
    public const STATUS_PAGAMENTO_CANCELADO = 'PAGAMENTO_CANCELADO';
    /** @var string Falha na autorização, recusa bancaria ou antifraude. */
    public const STATUS_FALHA = 'FALHA';
    /** @var string Cobrança totalmente estornada. */
    public const STATUS_REEMBOLSADO = 'REEMBOLSADO';
    /** @var string Cobrança parcialmente estornada. */
    public const STATUS_REEMBOLSADO_PARCIALMENTE = 'REEMBOLSADO_PARCIALMENTE';

    /**
     * Todo mapper concreto (StoneMapper, AsaasMapper…) deve implementar
     * a tradução dos status literais da API para as constantes desta classe.
     *
     * @param string $statusOriginal Status bruto retornado pelo gateway.
     *
     * @return string Uma das constantes STATUS_* definidas nesta classe.
     */
    abstract public function mapearStatus(string $statusOriginal): string;

    /**
     * Enriquece e padroniza a entidade Cobrança gerada pelo Gateway.
     *
     * @param Cobranca     $cobranca Entidade bruta retornada pelo gateway.
     * @param Pedido|null  $pedido   Entidade do pedido de origem.
     * @param Cliente|null $cliente  Entidade do cliente pagador.
     * @param string|null  $banco    Nome do banco/gateway para sobrescrever o campo operadora.
     *
     * @return Cobranca A mesma instância enriquecida com status padronizado e erros extraídos.
     */
    public function mapearCobranca(
        Cobranca $cobranca,
        ?Pedido $pedido = null,
        ?Cliente $cliente = null,
        ?string $banco = null
    ): Cobranca {
        // 1. Padronização de Status
        $statusOriginal = (string) $cobranca->getOperadoraStatus();
        $statusPadronizado = $this->mapearStatus($statusOriginal);
        $cobranca->setStatus($statusPadronizado);

        // 2. Extração de Erros a partir do Array Nativo de Payload
        $dadosOperadora = [];
        $motivoFalha = $this->extrairMotivoFalha($cobranca, $dadosOperadora);

        if ($motivoFalha !== null) {
            // Unifica os erros em um array, caso já existam erros formatados na entidade
            $errosAtuais = $cobranca->getErros() ?? [];
            $errosAtuais[] = $motivoFalha;
            $cobranca->setErros(array_unique($errosAtuais));
        }

        // 3. Atualização de Relacionamentos e Metadados
        if ($banco !== null) {
            $cobranca->setOperadora($banco);
        }

        if ($pedido !== null) {
            $cobranca->setPedido($pedido);
        }

        if ($cliente !== null) {
            $cobranca->setCliente($cliente);
        }

        return $cobranca;
    }

    /**
     * Busca recursiva nos nós de erro das respostas para extrair a causa da falha.
     *
     * @param Cobranca             $cobranca       Entidade com possíveis erros já formatados.
     * @param array<string, mixed> $dadosOperadora Payload de resposta decodificado.
     *
     * @return string|null O motivo da falha formatado, ou null se não houver erro.
     */
    private function extrairMotivoFalha(Cobranca $cobranca, array $dadosOperadora): ?string
    {
        // Se a classe do Gateway já formatou os erros no array nativo
        $errosGateway = $cobranca->getErros();
        if (!empty($errosGateway) && is_array($errosGateway)) {
            return implode(' | ', $errosGateway);
        }

        $responseNode = (isset($dadosOperadora['response']) && is_array($dadosOperadora['response']))
            ? $dadosOperadora['response']
            : $dadosOperadora;

        $lastTransaction = (isset($responseNode['last_transaction']) && is_array($responseNode['last_transaction']))
            ? $responseNode['last_transaction']
            : [];

        // Árvore de busca por chaves comuns de erro em APIs de Gateways
        $candidatos = [
            $dadosOperadora['error'] ?? null,
            $dadosOperadora['message'] ?? null,
            $dadosOperadora['reason'] ?? null,
            $dadosOperadora['error_description'] ?? null,
            $dadosOperadora['detail'] ?? null,
            $dadosOperadora['description'] ?? null,
            $dadosOperadora['title'] ?? null,
            $responseNode['message'] ?? null,
            $responseNode['detail'] ?? null,
            $lastTransaction['status'] ?? null,
        ];

        // Busca em arrays de erro (Comum no Asaas e Stone v5)
        $this->buscarErrosEmNode($dadosOperadora['errors'] ?? null, $candidatos);
        $this->buscarErrosEmNode($responseNode['errors'] ?? null, $candidatos);
        $this->buscarErrosEmNode($dadosOperadora['gateway_response']['errors'] ?? null, $candidatos);
        $this->buscarErrosEmNode($responseNode['gateway_response']['errors'] ?? null, $candidatos);
        $this->buscarErrosEmNode($lastTransaction['gateway_response']['errors'] ?? null, $candidatos);

        // Tratamento específico de Antifraude (Pagar.me / C6 PayGo)
        $statusAntifraude1 = strtolower((string) ($dadosOperadora['antifraud_response']['status'] ?? ''));
        $statusAntifraude2 = strtolower((string) ($lastTransaction['antifraud_response']['status'] ?? ''));

        if (in_array($statusAntifraude1, ['reproved', 'refused', 'denied'], true)) {
            $msg = (string) ($dadosOperadora['antifraud_response']['return_message'] ?? 'Cobrança recusada no antifraude.');
            return 'Antifraude: ' . trim($msg);
        }

        if (in_array($statusAntifraude2, ['reproved', 'refused', 'denied'], true)) {
            $msg = (string) ($lastTransaction['antifraud_response']['return_message'] ?? 'Cobrança recusada no antifraude.');
            return 'Antifraude: ' . trim($msg);
        }

        // Retorna o primeiro candidato válido que for uma string preenchida
        foreach ($candidatos as $candidato) {
            if (is_string($candidato) && trim($candidato) !== '') {
                return trim($candidato);
            }
        }

        return null;
    }

    /**
     * Percorre um nó de erros da API e adiciona candidatos à lista de mensagens.
     *
     * @param mixed              $node       Nó a inspecionar (array ou null).
     * @param array<int, string> $candidatos Lista de candidatos passada por referência.
     */
    private function buscarErrosEmNode(mixed $node, array &$candidatos): void
    {
        if (is_array($node)) {
            foreach ($node as $item) {
                if (is_array($item)) {
                    if (!empty($item['message'])) {
                        $candidatos[] = $item['message'];
                    }
                    if (!empty($item['detail'])) {
                        $candidatos[] = $item['detail'];
                    }
                    if (!empty($item['description'])) {
                        $candidatos[] = $item['description'];
                    }
                    if (!empty($item['code'])) {
                        $candidatos[] = 'Código: ' . $item['code'];
                    }
                }
            }
        }
    }

    /**
     * Converte a constante de status para uma descrição legível em português.
     *
     * @param string $statusPadronizado Uma das constantes STATUS_* desta classe.
     *
     * @return string Descrição humanizada para exibição na camada de apresentação.
     */
    public function descricaoStatus(string $statusPadronizado): string
    {
        return match ($statusPadronizado) {
            self::STATUS_EM_PROCESSAMENTO => 'Em processamento',
            self::STATUS_CRIADA => 'Cobrança criada',
            self::STATUS_PAGAMENTO_RECEBIDO => 'Pagamento recebido',
            self::STATUS_PAGAMENTO_VENCIDO => 'Pagamento vencido',
            self::STATUS_PAGAMENTO_CANCELADO => 'Pagamento cancelado',
            self::STATUS_FALHA => 'Falha',
            self::STATUS_REEMBOLSADO => 'Reembolsado',
            self::STATUS_REEMBOLSADO_PARCIALMENTE => 'Reembolsado parcialmente',
            default => 'Status desconhecido',
        };
    }
}
