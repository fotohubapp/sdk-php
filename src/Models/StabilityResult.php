<?php

declare(strict_types=1);

namespace FotoHub\Models;

class StabilityResult
{
    public readonly string $outputUrl;
    public readonly ?string $seed;
    public readonly string $tool;
    public readonly float $creditsUsed;
    public readonly ?string $requestId;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->outputUrl = $data['output_url'] ?? $data['url'] ?? $data['image'] ?? '';
        $this->seed = isset($data['seed']) ? (string) $data['seed'] : null;
        $this->tool = $data['tool'] ?? $data['tool_id'] ?? '';
        $this->creditsUsed = (float) ($data['credits_used'] ?? 0);
        $this->requestId = $data['request_id'] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'output_url' => $this->outputUrl,
            'seed' => $this->seed,
            'tool' => $this->tool,
            'credits_used' => $this->creditsUsed,
            'request_id' => $this->requestId,
        ];
    }
}
