<?php

declare(strict_types=1);

namespace FotoHub;

use Generator;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\StreamInterface;

/**
 * Handles Server-Sent Events (SSE) streaming responses from the chat API.
 *
 * Usage:
 *   $stream = $client->streamChat($messages);
 *   foreach ($stream as $chunk) {
 *       echo $chunk['content'] ?? '';
 *   }
 */
class StreamResponse implements \IteratorAggregate
{
    private StreamInterface $stream;
    private bool $consumed = false;

    public function __construct(Response $response)
    {
        $this->stream = $response->getBody();
    }

    /**
     * Iterate over SSE chunks from the streaming response.
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function getIterator(): Generator
    {
        if ($this->consumed) {
            throw new \RuntimeException('Stream has already been consumed.');
        }

        $this->consumed = true;
        $buffer = '';

        while (!$this->stream->eof()) {
            $chunk = $this->stream->read(8192);
            if ($chunk === '') {
                break;
            }

            $buffer .= $chunk;
            $lines = explode("\n", $buffer);
            $buffer = array_pop($lines); // Keep incomplete line in buffer

            foreach ($lines as $line) {
                $line = trim($line);

                if ($line === '') {
                    continue;
                }

                if ($line === 'data: [DONE]') {
                    return;
                }

                if (str_starts_with($line, 'data: ')) {
                    $json = substr($line, 6);
                    $data = json_decode($json, true);

                    if ($data !== null) {
                        $delta = $data['choices'][0]['delta'] ?? [];
                        yield [
                            'content' => $delta['content'] ?? '',
                            'role' => $delta['role'] ?? null,
                            'finish_reason' => $data['choices'][0]['finish_reason'] ?? null,
                            'model' => $data['model'] ?? null,
                            'id' => $data['id'] ?? null,
                        ];
                    }
                }
            }
        }

        // Process remaining buffer
        if ($buffer !== '') {
            $line = trim($buffer);
            if ($line !== '' && $line !== 'data: [DONE]' && str_starts_with($line, 'data: ')) {
                $json = substr($line, 6);
                $data = json_decode($json, true);
                if ($data !== null) {
                    $delta = $data['choices'][0]['delta'] ?? [];
                    yield [
                        'content' => $delta['content'] ?? '',
                        'role' => $delta['role'] ?? null,
                        'finish_reason' => $data['choices'][0]['finish_reason'] ?? null,
                        'model' => $data['model'] ?? null,
                        'id' => $data['id'] ?? null,
                    ];
                }
            }
        }
    }

    /**
     * Collect all streamed content into a single string.
     */
    public function collect(): string
    {
        $content = '';
        foreach ($this as $chunk) {
            $content .= $chunk['content'] ?? '';
        }
        return $content;
    }

    public function __destruct()
    {
        if ($this->stream->isReadable()) {
            $this->stream->close();
        }
    }
}
