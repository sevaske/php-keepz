<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Keepz error codes an application is most likely to handle ("statusCode" in the error body). The full list is in the Keepz docs.
 */
final class ErrorCode
{
    public const ORDER_EXPIRED = 6003;
    public const INTEGRATOR_ORDER_NOT_FOUND = 6005;
    public const ORDER_CANNOT_BE_CANCELED = 6006;
    public const REFUND_AMOUNT_OUT_OF_RANGE = 6007;
    public const FAILED_TO_ENCRYPT = 6009;
    public const FAILED_TO_DECRYPT = 6010;
    public const FAILED_TO_PARSE = 6011;
    public const FAILED_TO_DECRYPT_AES = 6013;
    public const FAILED_TO_ENCRYPT_AES = 6014;
    public const ORDER_NOT_VALID_ANYMORE = 6015;
    public const ORDER_ALREADY_PAID = 6016;
    public const ORDER_ALREADY_EXISTS = 6023;
    public const AMOUNT_OUT_OF_LIMIT = 6026;
    public const NO_PERMISSION_TO_SAVE_CARD = 6031;
    public const NO_PERMISSION_FOR_DYNAMIC_REDIRECT = 6036;
    public const NO_PERMISSION_TO_REFUND = 6038;
    public const ORDER_NOT_FOUND = 6046;
    public const NO_PERMISSION_FOR_DYNAMIC_CALLBACK = 6056;
    public const CARD_NOT_FOUND = 6075;
    public const SUBSCRIPTION_NOT_FOUND = 6100;
    public const BALANCE_NOT_FOUND = 5015;
    public const TRANSACTION_ALREADY_EXISTS = 5017;
    public const INCORRECT_CREDENTIALS = 5021;
    public const INVALID_IBAN = 5023;
    public const INSUFFICIENT_BALANCE = 5038;
}
