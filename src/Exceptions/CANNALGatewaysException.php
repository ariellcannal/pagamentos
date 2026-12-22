<?php

declare(strict_types=1);

namespace CANNAL\Exceptions;

use RuntimeException;

/**
 * Exceção base para todos os erros gerados pelos Gateways da biblioteca CANNAL.
 *
 * Lançada quando uma API de pagamento rejeita dados, a comunicação falha
 * ou a configuração da integração está incorreta.
 *
 * @package CANNAL\Exceptions
 */
class CANNALGatewaysException extends RuntimeException
{
}