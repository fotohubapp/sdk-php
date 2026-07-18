<?php

declare(strict_types=1);

namespace FotoHub\Exceptions;

use RuntimeException;

class FotoHubException extends RuntimeException
{
    protected int $statusCode;
    protected ?string $errorType;
    protected ?string $requestId;

    public function __construct(
        string $message = '',
        int $statusCode = 0,
        ?string $errorType = null,
        ?string $requestId = null,
        ?\Throwable $previous = null
    ) {
        $this->statusCode = $statusCode;
        $this->errorType = $errorType;
        $this->requestId = $requestId;

        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getErrorType(): ?string
    {
        return $this->errorType;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }
}
