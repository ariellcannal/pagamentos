<?php

declare(strict_types=1);

namespace CANNAL\Factory;

use CANNAL\Exceptions\CANNALGatewaysException;
use CANNAL\Gateways\AbstractGateway;
use CANNAL\Gateways\Asaas;
use CANNAL\Gateways\C6;
use CANNAL\Gateways\Inter;
use CANNAL\Gateways\Stone;
use CANNAL\DTO\CredenciaisAutenticacao;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Fábrica responsável por instanciar a classe correta do Gateway
 * baseada no DTO de Credenciais fornecido.
 */
class BancoFactory
{
    /**
     * Cria e retorna a instância configurada do Gateway solicitado.
     *
     * @param CredenciaisAutenticacao $credenciais DTO validado com os dados do banco.
     * @param LoggerInterface|null $logger Logger PSR-3 para injeção na classe abstrata.
     * @return AbstractGateway Retorna a classe concreta (Asaas, Inter, C6, Stone).
     * @throws CANNALGatewaysException Se o banco informado não possuir uma classe mapeada.
     */
    public static function criar(
        CredenciaisAutenticacao $credenciais,
        ?LoggerInterface $logger = null
    ): AbstractGateway {
        $logger = $logger ?? new NullLogger();

        return match ($credenciais->getBanco()) {
            CredenciaisAutenticacao::BANCO_STONE => new Stone(
                key: $credenciais->getChavePrivada(),
                nome: $credenciais->getNomeOperadora(),
                logger: $logger,
                sandbox: $credenciais->isSandbox()
            ),
            CredenciaisAutenticacao::BANCO_ASAAS => new Asaas(
                key: $credenciais->getChavePrivada(),
                nome: $credenciais->getNomeOperadora(),
                logger: $logger,
                sandbox: $credenciais->isSandbox()
            ),
            CredenciaisAutenticacao::BANCO_C6 => new C6(
                key: $credenciais->getChavePublica(),
                nome: $credenciais->getNomeOperadora(),
                logger: $logger,
                clientSecret: $credenciais->getChavePrivada(),
                sandbox: $credenciais->isSandbox(),
                certificatePath: $credenciais->getCertificado(),
                privateKeyPath: $credenciais->getChaveArquivo(),
                privateKeyPassphrase: $credenciais->getSenhaCertificado()
            ),
            CredenciaisAutenticacao::BANCO_INTER => new Inter(
                key: $credenciais->getChavePublica(),
                nome: $credenciais->getNomeOperadora(),
                logger: $logger,
                clientSecret: $credenciais->getChavePrivada(),
                certificatePath: $credenciais->getCertificado(),
                certificatePassword: $credenciais->getSenhaCertificado(),
                sandbox: $credenciais->isSandbox()
            ),
            default => throw new CANNALGatewaysException('Banco não suportado: ' . $credenciais->getTipo()),
        };
    }
}
