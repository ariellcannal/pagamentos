<?php

declare(strict_types=1);

namespace App\Controllers;

require_once __DIR__ . '/BaseController.php';

use App\Support\Storage;
use CANNAL\CannalGateways;
use CANNAL\Factory\WebhookSecurityConfig;

class WebhookController extends BaseController
{
    public function receber()
    {
        $rawPayload = (string) $this->request->getBody();
        $decodedPayload = json_decode($rawPayload, true);
        $payload = is_array($decodedPayload) ? $decodedPayload : [];
        $headers = array_change_key_case($this->request->headers(), CASE_LOWER);

        $normalizedHeaders = [];
        foreach ($headers as $name => $value) {
            $normalizedHeaders[$name] = is_array($value)
                ? implode(',', array_map('strval', $value))
                : (string) $value;
        }

        $isSimulation = strtolower($normalizedHeaders['x-sandbox-simulation'] ?? '') === 'true';
        $bankHint = strtolower(trim($normalizedHeaders['x-webhook-bank'] ?? ''));
        $registroLocalId = null;

        if ($isSimulation) {
            $bancosSuportados = ['stone', 'asaas', 'c6', 'inter'];
            if (!in_array($bankHint, $bancosSuportados, true)) {
                throw new \InvalidArgumentException('Gateway de simulação inválido.');
            }

            $registroIdHeader = trim($normalizedHeaders['x-sandbox-record-id'] ?? '');
            if ($registroIdHeader !== '') {
                $registroIdValidado = filter_var($registroIdHeader, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($registroIdValidado === false) {
                    throw new \InvalidArgumentException('Registro de teste inválido.');
                }
                $registroLocalId = (int) $registroIdValidado;
            }

            unset(
                $normalizedHeaders['x-sandbox-simulation'],
                $normalizedHeaders['x-sandbox-record-id'],
                $normalizedHeaders['x-webhook-bank'],
                $normalizedHeaders['x-webhook-token'],
                $normalizedHeaders['x-webhook-signature'],
                $normalizedHeaders['x-webhook-timestamp']
            );

            $token = getenv('WEBHOOK_TOKEN_' . strtoupper($bankHint));
            if (is_string($token) && $token !== '') {
                $normalizedHeaders['x-webhook-token'] = $token;
            }

            $signatureKey = getenv('WEBHOOK_SIGNATURE_KEY_' . strtoupper($bankHint));
            if (is_string($signatureKey) && $signatureKey !== '') {
                $normalizedHeaders['x-webhook-timestamp'] = (string) time();
                $normalizedHeaders['x-webhook-signature'] = 'sha256=' . hash_hmac('sha256', $rawPayload, $signatureKey);
            }
        }

        $security = new WebhookSecurityConfig(
            tokens: [
                'stone' => (string) getenv('WEBHOOK_TOKEN_STONE'),
                'c6' => (string) getenv('WEBHOOK_TOKEN_C6'),
                'inter' => (string) getenv('WEBHOOK_TOKEN_INTER'),
                'asaas' => (string) getenv('WEBHOOK_TOKEN_ASAAS'),
            ],
            signatureKeys: [
                'stone' => (string) getenv('WEBHOOK_SIGNATURE_KEY_STONE'),
                'c6' => (string) getenv('WEBHOOK_SIGNATURE_KEY_C6'),
                'inter' => (string) getenv('WEBHOOK_SIGNATURE_KEY_INTER'),
                'asaas' => (string) getenv('WEBHOOK_SIGNATURE_KEY_ASAAS'),
            ]
        );

        // Inicialização limpa apenas para Webhooks (sem credenciais atreladas a um banco específico)
        $cannal = new CannalGateways(null, $security);
        $response = $cannal->webhook($payload, $normalizedHeaders, $rawPayload);

        if ($isSimulation && strtolower((string) $response->getOperadora()) !== $bankHint) {
            throw new \RuntimeException('O payload não corresponde ao gateway selecionado.');
        }

        // Extrai evento do payload (campo 'type') quando não está nos headers
        $evento = $normalizedHeaders['x-event']
            ?? $normalizedHeaders['event']
            ?? (string) ($payload['event'] ?? $payload['type'] ?? '');

        $resultadoArray = $response->toArray();

        $json = [
            'ok' => true,
            'banco' => $response->getOperadora(),
            'evento' => $evento,
            'status' => $response->getStatus(),
            'statusOriginal' => $response->getOperadoraStatus(),
            'idOperadora' => $response->getOperadoraId(),
            'resultado' => $resultadoArray,
        ];

        $headersParaAuditoria = $normalizedHeaders;
        unset($headersParaAuditoria['x-webhook-token'], $headersParaAuditoria['x-webhook-signature']);

        $registroAtualizadoId = Storage::persistirWebhookProcessado([
            'banco' => $response->getOperadora(),
            'evento' => $evento ?: null,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'headers_json' => json_encode($headersParaAuditoria, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'resultado' => json_encode($resultadoArray, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'status_processamento' => 'processado',
        ], strtolower((string) $response->getOperadora()), (string) $response->getOperadoraId(), $response->getStatus(),
            implode(' | ', $response->getErros() ?? []) ?: null, $registroLocalId);

        $json['registroAtualizado'] = $registroAtualizadoId !== null;
        $json['registroLocalId'] = $registroAtualizadoId;

        return $this->response->setJSON($json);
    }
}
