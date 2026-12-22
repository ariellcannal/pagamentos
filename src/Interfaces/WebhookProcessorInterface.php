<?php

declare(strict_types=1);

namespace CANNAL\Interfaces;

use CANNAL\Entities\Cobranca;
use CANNAL\Exceptions\CANNALGatewaysException;

/**
 * Contrato para processadores de Webhook de cada Gateway.
 *
 * Cada implementação é responsável por interpretar o payload bruto de um
 * fornecedor específico e retornar uma entidade {@see Cobranca} normalizada.
 */
interface WebhookProcessorInterface
{
    /**
     * Processa o payload bruto de um Webhook e retorna a Cobrança normalizada.
     *
     * @param array<string, mixed>  $payload O corpo JSON decodificado recebido do Gateway.
     * @param array<string, string> $headers Os cabeçalhos HTTP da requisição para validação de segurança.
     *
     * @return Cobranca A entidade de Cobrança padronizada.
     *
     * @throws CANNALGatewaysException Em caso de falha na validação ou payload malformado.
     */
    public function process(array $payload, array $headers): Cobranca;
}
