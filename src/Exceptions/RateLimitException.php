<?php

declare(strict_types=1);

namespace FotoHub\Exceptions;

class RateLimitException extends FotoHubException
{
    protected ?int $retryAfter;

    public function __construct(
        string $message = 'Rate limit exceeded.',
        ?int $retryAfter = null,
        ?string $requestId = null,
        ?\Throwable $previous = null
    ) {
        $this->retryAfter = $retryAfter;

        parent::__construct($message, 429, 'rate_limit_error', $requestId, $previous);
    }

    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
