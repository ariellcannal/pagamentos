<?php

use CANNAL\CannalGateways;
use CANNAL\Factory\WebhookSecurityConfig;

// Se quiser blindar a rota, passe as chaves de assinatura do banco
$security = new WebhookSecurityConfig(
    signatureKeys: ['pagarme' => 'sua_chave_secreta_aqui']
);

// CORREÇÃO: O primeiro parâmetro (credenciais) é null, o segundo é a segurança
$gateways = new CannalGateways(null, $security);

try {
    // Pega o corpo bruto (Raw POST Data) e os headers
    $rawPayload = file_get_contents('php://input');
    $payloadJson = json_decode($rawPayload, true);

    // Fallback amigável caso getallheaders() não exista (ex: Nginx/FPM)
    $headers = function_exists('getallheaders') ? getallheaders() : $_SERVER;

    // A mágica: A biblioteca descobre de quem é, valida a segurança e mapeia para a Entidade Cobrança.
    $cobrancaRecebida = $gateways->webhook($payloadJson, $headers, $rawPayload);

    // O status é padronizado (Ex: EM_PROCESSAMENTO, PAGAMENTO_RECEBIDO, FALHA)
    echo "Gateway: " . $cobrancaRecebida->getOperadora() . "\n";
    echo "ID do Pedido: " . $cobrancaRecebida->getOperadoraCodigo() . "\n";
    echo "Novo Status: " . $cobrancaRecebida->getStatus() . "\n";
} catch (\CANNAL\Exceptions\CANNALGatewaysException $e) {
    http_response_code(401);
    echo "Webhook Rejeitado: " . $e->getMessage();
}
