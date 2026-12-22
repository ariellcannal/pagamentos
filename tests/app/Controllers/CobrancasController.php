<?php

declare(strict_types=1);

namespace App\Controllers;

require_once __DIR__ . '/BaseController.php';

use App\Support\Storage;
use CANNAL\CannalGateways;
use CANNAL\Entities\Cartao;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\DTO\CredenciaisAutenticacao;
use Throwable;

class CobrancasController extends BaseController
{
    private function normalizarTipo(string $tipo): string
    {
        $tipo = strtolower(trim($tipo));

        return match ($tipo) {
            'credit_card', 'cartao_credito', 'credito_avista', 'credit_card_avista' => 'credit_card_avista',
            'credit_card_parcelado', 'cartao_credito_parcelado', 'credito_parcelado' => 'credit_card_parcelado',
            'debit_card', 'cartao_debito', 'debito', 'debit' => 'debit_card',
            'pix' => 'pix',
            'boleto' => 'boleto',
            'recorrencia', 'assinatura', 'subscription' => 'recorrencia',
            'pix_automatico', 'pixautomatico', 'pix-automatico', 'automatic_pix', 'pix_automatic' => 'pix_automatico',
            default => 'bolepix',
        };
    }

    private function isJsonRequest(): bool
    {
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        return str_contains($contentType, 'application/json') || str_contains($accept, 'application/json');
    }

    private function responder(array $payload): string
    {
        if ($this->isJsonRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            return $this->response->setJSON($payload);
        }

        $_SESSION['sandbox_last_exec'] = $payload;
        header('Location: /index.php', true, 303);
        exit;
    }

    private function jsonEncode(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    private function montarCliente(array $input): Cliente
    {
        return (new Cliente())
            ->setId((int) ($input['cliente_id'] ?? 1))
            ->setNome((string) ($input['cliente_nome'] ?? 'Cliente Sandbox'))
            ->setCpf((string) ($input['cliente_cpf'] ?? '11144477735'))
            ->setEmail((string) ($input['cliente_email'] ?? 'sandbox@local.test'))
            ->setCelular((string) ($input['cliente_celular'] ?? '11999999999'))
            ->setEndereco((string) ($input['cliente_endereco'] ?? 'Rua Exemplo'))
            ->setEnderecoNumero((string) ($input['cliente_numero'] ?? '100'))
            ->setEnderecoComplemento((string) ($input['cliente_complemento'] ?? ''))
            ->setEnderecoBairro((string) ($input['cliente_bairro'] ?? 'Centro'))
            ->setEnderecoCidade((string) ($input['cliente_cidade'] ?? 'Sao Paulo'))
            ->setEnderecoEstado((string) ($input['cliente_estado'] ?? 'SP'))
            ->setEnderecoCep((string) ($input['cliente_cep'] ?? '01001000'));
    }

    private function montarPedido(array $input, string $descricaoPadrao): Pedido
    {
        return new Pedido(
            id: (string) ($input['pedido_id'] ?? uniqid('ped_', true)),
            valor: (float) ($input['valor'] ?? 10.00),
            parcelas: (int) ($input['parcelas'] ?? 1),
            descricaoFatura: (string) ($input['descricao'] ?? $descricaoPadrao),
            descricaoPedido: (string) ($input['descricao_pedido'] ?? $input['item'] ?? 'Item sandbox')
        );
    }

    private function montarCartao(array $input): Cartao
    {
        return (new Cartao())
            ->setNome((string) ($input['cartao_nome'] ?? 'CLIENTE SANDBOX'))
            ->setNumero((string) ($input['cartao_numero'] ?? '4111111111111111'))
            ->setVencimentoMes((int) ($input['cartao_mes'] ?? 12))
            ->setVencimentoAno((int) ($input['cartao_ano'] ?? 2030))
            ->setCodigo((string) ($input['cartao_cvv'] ?? '123'));
    }

    private function montarOpcoesPixAutomatico(array $input, Pedido $pedido): array
    {
        $paymentCreationMode = strtoupper((string) ($input['pix_automatico_payment_creation_mode'] ?? 'MANUAL'));
        $fixedValue = trim((string) ($input['pix_automatico_valor_fixo'] ?? ''));
        $immediateValue = trim((string) ($input['pix_automatico_immediate_value'] ?? ''));

        return [
            'frequency' => strtoupper((string) ($input['pix_automatico_frequency'] ?? 'MONTHLY')),
            'contract_id' => (string) ($input['pix_automatico_contract_id'] ?? $pedido->getId()),
            'start_date' => (string) ($input['pix_automatico_start_date'] ?? date('Y-m-d', strtotime('+1 day'))),
            'finish_date' => (string) ($input['pix_automatico_finish_date'] ?? ''),
            'description' => (string) ($input['pix_automatico_description'] ?? $pedido->getDescricaoFatura()),
            'payment_creation_mode' => $paymentCreationMode,
            'retry_policy' => strtoupper((string) ($input['pix_automatico_retry_policy'] ?? 'NOT_ALLOWED')),
            'fixed_value' => $fixedValue === '' ? null : (float) $fixedValue,
            'immediate_value' => $immediateValue === '' ? $pedido->getValor() : (float) $immediateValue,
            'immediate_description' => (string) ($input['pix_automatico_immediate_description'] ?? $pedido->getDescricaoFatura()),
            'min_limit_value' => trim((string) ($input['pix_automatico_min_limit_value'] ?? '')),
        ];
    }

    public function criar()
    {
        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $_SESSION['sandbox_last_form'] = is_array($input) ? $input : [];

        $banco = strtolower((string) ($input['banco'] ?? 'stone'));
        $tipo = $this->normalizarTipo((string) ($input['tipo'] ?? 'bolepix'));

        try {
            $credenciais = CredenciaisAutenticacao::fromEnv($banco);
            $cannal = new CannalGateways($credenciais);
            $gateway = $cannal->gateway();

            $cliente = $this->montarCliente($input);
            $pedido = $this->montarPedido($input, 'Teste sandbox');

            if ($tipo === 'credit_card_avista') {
                $pedido->setParcelas(1);
                $response = $gateway->credito($cliente, $pedido, $this->montarCartao($input));
            } elseif ($tipo === 'credit_card_parcelado') {
                $parcelas = max(2, (int) ($input['parcelas'] ?? 2));
                $pedido->setParcelas($parcelas);
                $response = $gateway->credito($cliente, $pedido, $this->montarCartao($input));
            } elseif ($tipo === 'debit_card') {
                $response = $gateway->debito($cliente, $pedido, $this->montarCartao($input));
            } elseif ($tipo === 'recorrencia') {
                $formaRecorrencia = strtoupper((string) ($input['recorrencia_forma'] ?? 'credit_card'));
                $cartao = in_array($formaRecorrencia, ['CREDIT_CARD', 'DEBIT_ACCOUNT', 'DEBIT_CARD'], true)
                    ? $this->montarCartao($input) : null;

                $response = $gateway->recorrencia($cliente, $pedido, $formaRecorrencia, $cartao, ['ciclo' => strtoupper((string) ($input['recorrencia_ciclo'] ?? 'MONTHLY'))]);
            } elseif ($tipo === 'pix_automatico') {
                $response = $gateway->pixAutomatico($cliente, $pedido, $this->montarOpcoesPixAutomatico(is_array($input) ? $input : [], $pedido));
            } elseif ($tipo === 'pix') {
                $response = $gateway->pix($cliente, $pedido);
            } elseif ($tipo === 'boleto') {
                $response = $gateway->bolepix($cliente, $pedido);
            } else {
                $response = $gateway->bolepix($cliente, $pedido);
            }

            $requisicao = $gateway->ultimaRequisicao() ?? "";
            $resposta = $gateway->ultimaResposta() ?? "";
            $mensagemErros = implode(' | ', $response->getErros() ?? []);

            // Serializar resposta completa da lib
            $responseArray = [
                'status' => $response->getStatus() ?? $response->getOperadoraStatus(),
                'operadoraId' => $response->getOperadoraId(),
                'operadora' => $response->getOperadora(),
                'confirmada' => $response->isConfirmada(),
                'erros' => $response->getErros() ?? [],
                'resposta' => $response->toArray()
            ];

            // Inserção com Nomes de Colunas Exatos
            $txId = Storage::insertCobranca([
                'banco' => $response->getOperadora(),
                'operadora_id' => $response->getOperadoraId(),
                'status' => $response->getStatus(),
                'forma' => $tipo,
                'valor' => (float) ($input['valor'] ?? 0),
                'payload_request' => $requisicao,
                'payload_response' => $resposta,
                'payload_lib_response' => $this->jsonEncode($responseArray),
                'erro_mensagem' => $mensagemErros,
            ]);

            $responseArray['transacaoIdLocal'] = $txId;
            $responseArray['payloadLibResponse'] = $this->jsonEncode($responseArray);

            return $this->responder($responseArray);
        } catch (Throwable $e) {
            $erroMensagemLimpa = $e->getMessage();

            // Captura payloads da lib mesmo em caso de erro
            $requisicaoErro = isset($gateway) ? ($gateway->ultimaRequisicao() ?? $this->jsonEncode($input)) : $this->jsonEncode($input);
            $respostaErro   = isset($gateway) ? ($gateway->ultimaResposta()   ?? '{}') : '{}';

            $erro = [
                'ok' => false,
                'status' => 'FALHA',
                'operadoraId' => null,
                'banco' => $banco,
                'erroMensagem' => $erroMensagemLimpa,
                'erroCodigo' => (string) $e->getCode(),
            ];

            $txId = Storage::insertCobranca([
                'banco' => $banco,
                'operadora_id' => null,
                'status' => 'FALHA',
                'forma' => $tipo,
                'valor' => (float) ($input['valor'] ?? 0),
                'payload_request' => $requisicaoErro,
                'payload_response' => $respostaErro,
                'payload_lib_response' => $this->jsonEncode($erro),
                'erro_mensagem' => $erroMensagemLimpa,
            ]);

            $erro['transacaoIdLocal'] = $txId;
            $erro['payloadLibResponse'] = $this->jsonEncode($erro);

            return $this->responder($erro);
        }
    }

    public function reprocessar()
    { 
        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $banco = strtolower((string) ($input['banco'] ?? 'stone'));

        $credenciais = CredenciaisAutenticacao::fromEnv($banco);
        $cannal = new CannalGateways($credenciais);
        $gateway = $cannal->gateway();

        $cliente = $this->montarCliente($input);
        $pedido = $this->montarPedido($input, 'Teste reprocessamento');
        $cartao = $this->montarCartao($input);

        $response = $gateway->reprocessarCobrancaRecusada($cliente, $pedido, $cartao);

        $requisicao = $gateway->ultimaRequisicao() ?? "";
        $resposta = $gateway->ultimaResposta() ?? "";
        $mensagemErros = implode(' | ', $response->getErros() ?? []);

        $libResponse = [
            'ok' => $response->isConfirmada() || strtoupper((string) $response->getStatus()) !== 'FALHA',
            'status' => $response->getStatus() ?? $response->getOperadoraStatus(),
            'idOperadora' => $response->getOperadoraId(),
            'banco' => $response->getOperadora(),
            'erroMensagem' => $mensagemErros,
        ];

        Storage::insertCobranca([
            'banco' => $banco,
            'operadora_id' => $response->getOperadoraId(),
            'status' => $response->getStatus(),
            'forma' => 'reprocessamento',
            'valor' => (float) ($input['valor'] ?? 0),
            'payload_request' => $requisicao,
            'payload_response' => $resposta,
            'payload_lib_response' => $this->jsonEncode($libResponse),
            'erro_mensagem' => $mensagemErros,
        ]);

        return $this->responder($libResponse);
    }

    public function ultimaRequisicao(int $id): string
    {
        $cobranca = Storage::getCobrancaById($id);

        if (!$cobranca) {
            return $this->response->setJSON(['payload' => null]);
        }

        return $this->response->setJSON(['payload' => $cobranca['payload_request'] ?? null]);
    }

    public function ultimaResposta(int $id): string
    {
        $cobranca = Storage::getCobrancaById($id);

        if (!$cobranca) {
            return $this->response->setJSON(['payload' => null]);
        }

        return $this->response->setJSON(['payload' => $cobranca['payload_response'] ?? null]);
    }

    public function ultimaRespostaLib(int $id): string
    {
        $cobranca = Storage::getCobrancaById($id);

        if (!$cobranca) {
            return $this->response->setJSON(['payload' => null]);
        }

        return $this->response->setJSON(['payload' => $cobranca['payload_lib_response'] ?? null]);
    }

    public function listar(string $banco): string
    {
        try {
            $credenciais = CredenciaisAutenticacao::fromEnv(strtolower($banco));
            $cannal      = new CannalGateways($credenciais);
            $gateway     = $cannal->gateway();
            $lista       = $gateway->cobrancas();
            $items       = array_values(array_map(fn($c) => $c->toArray(false), $lista));
            return $this->response->setJSON(['ok' => true, 'data' => $items, 'total' => count($items)]);
        } catch (Throwable $e) {
            return $this->response->setJSON(['ok' => false, 'erro' => $e->getMessage()]);
        }
    }

    public function consultar(string $banco, string $id): string
    {
        try {
            $credenciais = CredenciaisAutenticacao::fromEnv(strtolower($banco));
            $cannal      = new CannalGateways($credenciais);
            $cobranca    = $cannal->gateway()->cobranca($id);
            return $this->response->setJSON(['ok' => true, 'data' => $cobranca?->toArray(false)]);
        } catch (Throwable $e) {
            return $this->response->setJSON(['ok' => false, 'erro' => $e->getMessage()]);
        }
    }

    public function cancelar(string $banco, string $id): string
    {
        try {
            $credenciais = CredenciaisAutenticacao::fromEnv(strtolower($banco));
            $cannal      = new CannalGateways($credenciais);
            $ok          = $cannal->gateway()->cancelar($id);
            return $this->response->setJSON(['ok' => $ok]);
        } catch (Throwable $e) {
            return $this->response->setJSON(['ok' => false, 'erro' => $e->getMessage()]);
        }
    }

    public function estornar(string $banco, string $id): string
    {
        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $valor = (float) ($input['valor'] ?? 0);
        try {
            $credenciais = CredenciaisAutenticacao::fromEnv(strtolower($banco));
            $cannal      = new CannalGateways($credenciais);
            $cobranca    = $cannal->gateway()->estornar($id, $valor);
            return $this->response->setJSON(['ok' => true, 'data' => $cobranca->toArray(false)]);
        } catch (Throwable $e) {
            return $this->response->setJSON(['ok' => false, 'erro' => $e->getMessage()]);
        }
    }

    public function alterar(string $banco, string $id): string
    {
        $input      = $this->request->getJSON(true) ?: $this->request->getPost();
        $novosDados = array_filter([
            'dueDate'     => $input['vencimento'] ?? null,
            'value'       => isset($input['valor']) ? (float) $input['valor'] : null,
            'description' => $input['descricao'] ?? null,
        ], fn($v) => $v !== null && $v !== '');
        try {
            $credenciais = CredenciaisAutenticacao::fromEnv(strtolower($banco));
            $cannal      = new CannalGateways($credenciais);
            $gateway     = $cannal->gateway();
            // Usa makeRequest diretamente pois atualizarCobranca não é interface padrão
            if (!method_exists($gateway, 'atualizarCobranca')) {
                throw new \CANNAL\Exceptions\CANNALGatewaysException("Gateway '{$banco}' não suporta alteração de cobrança.");
            }
            $cobranca = $gateway->atualizarCobranca($id, $novosDados);
            return $this->response->setJSON(['ok' => true, 'data' => $cobranca->toArray(false)]);
        } catch (Throwable $e) {
            return $this->response->setJSON(['ok' => false, 'erro' => $e->getMessage()]);
        }
    }
}
