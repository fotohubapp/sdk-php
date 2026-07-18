<?php

declare(strict_types=1);

namespace FotoHub\Models;

class ChatMessage
{
    public readonly string $role;
    public readonly string $content;
    public readonly ?string $model;
    public readonly ?int $promptTokens;
    public readonly ?int $completionTokens;
    public readonly ?int $totalTokens;
    public readonly float $creditsUsed;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $choice = $data['choices'][0] ?? [];
        $message = $choice['message'] ?? $data;
        $usage = $data['usage'] ?? [];

        $this->role = $message['role'] ?? 'assistant';
        $this->content = $message['content'] ?? '';
        $this->model = $data['model'] ?? null;
        $this->promptTokens = isset($usage['prompt_tokens']) ? (int) $usage['prompt_tokens'] : null;
        $this->completionTokens = isset($usage['completion_tokens']) ? (int) $usage['completion_tokens'] : null;
        $this->totalTokens = isset($usage['total_tokens']) ? (int) $usage['total_tokens'] : null;
        $this->creditsUsed = (float) ($data['credits_used'] ?? 0);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'role' => $this->role,
            'content' => $this->content,
            'model' => $this->model,
            'usage' => [
                'prompt_tokens' => $this->promptTokens,
                'completion_tokens' => $this->completionTokens,
                'total_tokens' => $this->totalTokens,
            ],
            'credits_used' => $this->creditsUsed,
        ];
    }
}
