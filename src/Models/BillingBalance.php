<?php

declare(strict_types=1);

namespace FotoHub\Models;

class BillingBalance
{
    public readonly float $credits;
    public readonly ?string $plan;
    public readonly ?float $monthlyAllowance;
    public readonly ?float $usedThisMonth;
    public readonly ?string $renewsAt;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->credits = (float) ($data['credits'] ?? $data['balance'] ?? 0);
        $this->plan = $data['plan'] ?? $data['subscription_tier'] ?? null;
        $this->monthlyAllowance = isset($data['monthly_allowance']) ? (float) $data['monthly_allowance'] : null;
        $this->usedThisMonth = isset($data['used_this_month']) ? (float) $data['used_this_month'] : null;
        $this->renewsAt = $data['renews_at'] ?? null;
    }

    public function hasCredits(float $amount = 1.0): bool
    {
        return $this->credits >= $amount;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'credits' => $this->credits,
            'plan' => $this->plan,
            'monthly_allowance' => $this->monthlyAllowance,
            'used_this_month' => $this->usedThisMonth,
            'renews_at' => $this->renewsAt,
        ];
    }
}
