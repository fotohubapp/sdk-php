<?php

declare(strict_types=1);

namespace FotoHub\Exceptions;

class InsufficientCreditsException extends FotoHubException
{
    protected ?float $creditsRequired;
    protected ?float $creditsAvailable;

    public function __construct(
        string $message = 'Insufficient credits to complete this request.',
        ?float $creditsRequired = null,
        ?float $creditsAvailable = null,
        ?string $requestId = null,
        ?\Throwable $previous = null
    ) {
        $this->creditsRequired = $creditsRequired;
        $this->creditsAvailable = $creditsAvailable;

        parent::__construct($message, 402, 'insufficient_credits', $requestId, $previous);
    }

    public function getCreditsRequired(): ?float
    {
        return $this->creditsRequired;
    }

    public function getCreditsAvailable(): ?float
    {
        return $this->creditsAvailable;
    }
}
