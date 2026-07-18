<?php

declare(strict_types=1);

namespace FotoHub\Models;

class TranscriptionResult
{
    public readonly string $text;
    public readonly ?string $language;

    /** @var array<array{start: float, end: float, text: string}> */
    public readonly array $segments;

    public readonly ?float $duration;
    public readonly float $creditsUsed;
    public readonly ?string $requestId;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->text = $data['text'] ?? '';
        $this->language = $data['language'] ?? null;
        $this->segments = $data['segments'] ?? [];
        $this->duration = isset($data['duration']) ? (float) $data['duration'] : null;
        $this->creditsUsed = (float) ($data['credits_used'] ?? 0);
        $this->requestId = $data['request_id'] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'language' => $this->language,
            'segments' => $this->segments,
            'duration' => $this->duration,
            'credits_used' => $this->creditsUsed,
            'request_id' => $this->requestId,
        ];
    }
}
