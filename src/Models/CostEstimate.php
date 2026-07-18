<?php

declare(strict_types=1);

namespace FotoHub\Models;

class CostEstimate
{
    public readonly float $totalCredits;

    /** @var array<array{type: string, model: string, count: int, credits: float}> */
    public readonly array $breakdown;

    public readonly ?string $currency;
    public readonly ?float $totalPrice;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->totalCredits = (float) ($data['total_credits'] ?? $data['total'] ?? 0);
        $this->breakdown = $data['breakdown'] ?? $data['operations'] ?? [];
        $this->currency = $data['currency'] ?? null;
        $this->totalPrice = isset($data['total_price']) ? (float) $data['total_price'] : null;
    }

    /**
     * Check if user has enough credits for this estimate.
     */
    public function isAffordable(float $availableCredits): bool
    {
        return $availableCredits >= $this->totalCredits;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'total_credits' => $this->totalCredits,
            'breakdown' => $this->breakdown,
            'currency' => $this->currency,
            'total_price' => $this->totalPrice,
        ];
    }
}
