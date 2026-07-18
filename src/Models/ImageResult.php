<?php

declare(strict_types=1);

namespace FotoHub\Models;

class ImageResult
{
    /** @var array<string> */
    public readonly array $urls;
    public readonly string $model;
    public readonly ?string $seed;
    public readonly float $creditsUsed;
    public readonly ?string $requestId;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->urls = $data['urls'] ?? $data['images'] ?? [];
        $this->model = $data['model'] ?? '';
        $this->seed = $data['seed'] ?? null;
        $this->creditsUsed = (float) ($data['credits_used'] ?? 0);
        $this->requestId = $data['request_id'] ?? null;
    }

    /**
     * Get the first generated image URL.
     */
    public function getUrl(): ?string
    {
        return $this->urls[0] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'urls' => $this->urls,
            'model' => $this->model,
            'seed' => $this->seed,
            'credits_used' => $this->creditsUsed,
            'request_id' => $this->requestId,
        ];
    }
}
