<?php

use CANNAL\CannalGateways;
use CANNAL\DTO\CredenciaisAutenticacao;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;
use CANNAL\Entities\Cartao;

$gateways = new CannalGateways();

// Pode ser preenchido lendo seu arquivo .env automaticamente

$credenciaisPagarme = CredenciaisAutenticacao::fromEnv('pagarme');

$cannal = new CannalGateways($credenciaisPagarme); // <--- Passa credenciais aqui
$gateway = $cannal->gateway();

// 1. Prepara as Entidades do Domínio
$cliente = (new Cliente())
    ->setNome('João da Silva')
    ->setCpf('12345678909')
    ->setEmail('joao@teste.com');

$pedido = new Pedido(
    id: 'PED-9988',
    valor: 150.50,
    parcelas: 1,
    descricaoFatura: 'CANNAL DEV',
    descricaoPedido: 'Licença Anual'
);

$cartao = (new Cartao())
    ->setNumero('4111111111111111')
    ->setNome('JOAO SILVA')
    ->setVencimentoMes(12)
    ->setVencimentoAno(28)
    ->setCodigo('123');

try {
    // Processa no Asaas
    $cobranca = $gateway->credito($cliente, $pedido, $cartao);

    if ($cobranca->isConfirmada()) {
        echo "Pagamento aprovado! ID: " . $cobranca->getOperadoraId();
    }
} catch (\CANNAL\Exceptions\CANNALGatewaysException $e) {
    echo "Falha na transação: " . $e->getMessage();
}
