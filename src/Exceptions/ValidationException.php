<?php

declare(strict_types=1);

namespace FotoHub\Exceptions;

class ValidationException extends FotoHubException
{
    /** @var array<string, array<string>> */
    protected array $errors;

    /**
     * @param array<string, array<string>> $errors
     */
    public function __construct(
        string $message = 'Validation failed.',
        array $errors = [],
        ?string $requestId = null,
        ?\Throwable $previous = null
    ) {
        $this->errors = $errors;

        parent::__construct($message, 422, 'validation_error', $requestId, $previous);
    }

    /**
     * @return array<string, array<string>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
