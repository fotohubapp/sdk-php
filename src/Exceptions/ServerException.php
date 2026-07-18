<?php

declare(strict_types=1);

namespace FotoHub\Exceptions;

class ServerException extends FotoHubException
{
    public function __construct(
        string $message = 'An internal server error occurred.',
        int $statusCode = 500,
        ?string $requestId = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, 'server_error', $requestId, $previous);
    }
}
