<?php

use CANNAL\CannalGateways;
use CANNAL\DTO\CredenciaisAutenticacao;
use CANNAL\Entities\Cliente;
use CANNAL\Entities\Pedido;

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

// 2. Executa a cobrança no gateway escolhido
$cobranca = $gateway->pix($cliente, $pedido);

echo "Copia e Cola: " . $cobranca->getPixCopiaECola() . "\n";
echo "QR Code URL: " . $cobranca->getPixQrCodeUrl() . "\n";
