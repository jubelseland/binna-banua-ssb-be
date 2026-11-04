<?php

namespace App\Exceptions;

use RuntimeException;

class BtnSnapException extends RuntimeException
{
    /**
     * @param  array<string, mixed>|null  $errorContext
     */
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly ?string $responseCode = null,
        public readonly ?string $responseMessage = null,
        public readonly ?string $errorCode = null,
        public readonly ?array $errorContext = null,
    ) {
        parent::__construct($message);
    }
}
