# CANNAL Gateways

Biblioteca Agnóstica e unificada para processamento de pagamentos no Brasil.
Suporta **Pagar.me (v5)**, **Asaas**, **Banco Inter** e **C6 Bank (BaaS)** de forma transparente, utilizando o padrão Strategy.

---

## 1. Inicialização da Biblioteca

A biblioteca é orquestrada pela Facade principal `CannalGateways`. O fluxo consiste em instanciar as credenciais e "registrar" o banco que deseja utilizar na sessão atual.

```php
use CANNAL\CannalGateways;
use CANNAL\DTO\CredenciaisAutenticacao;

$gateways = new CannalGateways();

// Pode ser preenchido lendo seu arquivo .env automaticamente
$credenciaisPagarme = CredenciaisAutenticacao::fromEnv('pagarme');

// Ou fornecido manualmente
$credenciaisAsaas = new CredenciaisAutenticacao(
    banco: 'asaas',
    chavePublica: '',
    chavePrivada: 'sua_api_key_aqui',
    sandbox: true // Ambiente de Testes
);

// Registra os bancos para ficarem disponíveis na Facade
$cannal = new CannalGateways($credenciais);
$gateway = $cannal->gateway();
