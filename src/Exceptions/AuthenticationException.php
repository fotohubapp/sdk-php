<?php

declare(strict_types=1);

namespace FotoHub\Exceptions;

class AuthenticationException extends FotoHubException
{
    public function __construct(
        string $message = 'Invalid or missing API key.',
        ?string $requestId = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 401, 'authentication_error', $requestId, $previous);
    }
}
