<?php

declare(strict_types=1);

namespace FotoHub\Models;

class AnalysisResult
{
    /** @var array<string, mixed> */
    public readonly array $labels;

    /** @var array<string, mixed> */
    public readonly array $faces;

    /** @var array<string, mixed> */
    public readonly array $nsfw;

    /** @var array<string, mixed> */
    public readonly array $ocr;

    /** @var array<string, mixed> */
    public readonly array $colors;

    /** @var array<string, mixed> */
    public readonly array $objects;

    public readonly float $creditsUsed;
    public readonly ?string $requestId;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->labels = $data['labels'] ?? [];
        $this->faces = $data['faces'] ?? [];
        $this->nsfw = $data['nsfw'] ?? [];
        $this->ocr = $data['ocr'] ?? [];
        $this->colors = $data['colors'] ?? [];
        $this->objects = $data['objects'] ?? [];
        $this->creditsUsed = (float) ($data['credits_used'] ?? 0);
        $this->requestId = $data['request_id'] ?? null;
    }

    /**
     * Check if image is safe (no NSFW content detected).
     */
    public function isSafe(): bool
    {
        $score = $this->nsfw['score'] ?? $this->nsfw['probability'] ?? 0;
        return (float) $score < 0.5;
    }

    /**
     * Get extracted text from OCR.
     */
    public function getText(): string
    {
        return $this->ocr['text'] ?? implode(' ', array_column($this->ocr['blocks'] ?? [], 'text'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'labels' => $this->labels,
            'faces' => $this->faces,
            'nsfw' => $this->nsfw,
            'ocr' => $this->ocr,
            'colors' => $this->colors,
            'objects' => $this->objects,
            'credits_used' => $this->creditsUsed,
            'request_id' => $this->requestId,
        ];
    }
}
