<?php

declare(strict_types=1);

namespace FotoHub\Models;

class VideoJob
{
    public readonly string $id;
    public readonly string $status;
    public readonly ?string $videoUrl;
    public readonly ?string $thumbnailUrl;
    public readonly string $model;
    public readonly float $creditsUsed;
    public readonly ?int $progress;
    public readonly ?string $error;
    public readonly ?string $requestId;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? $data['job_id'] ?? '';
        $this->status = $data['status'] ?? 'pending';
        $this->videoUrl = $data['video_url'] ?? $data['url'] ?? null;
        $this->thumbnailUrl = $data['thumbnail_url'] ?? null;
        $this->model = $data['model'] ?? '';
        $this->creditsUsed = (float) ($data['credits_used'] ?? 0);
        $this->progress = isset($data['progress']) ? (int) $data['progress'] : null;
        $this->error = $data['error'] ?? null;
        $this->requestId = $data['request_id'] ?? null;
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'processing', 'queued'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'video_url' => $this->videoUrl,
            'thumbnail_url' => $this->thumbnailUrl,
            'model' => $this->model,
            'credits_used' => $this->creditsUsed,
            'progress' => $this->progress,
            'error' => $this->error,
            'request_id' => $this->requestId,
        ];
    }
}
