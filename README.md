# FOTOhub PHP SDK

Official PHP SDK for the [FOTOhub AI platform](https://fotohub.app). Generate images, videos, music, speech, and chat with AI models through a simple, type-safe interface.

## Requirements

- PHP 8.1 or higher
- Composer

## Installation

```bash
composer require fotohub/fotohub-php
```

## Quick Start

```php
<?php

require_once 'vendor/autoload.php';

use FotoHub\Client;

$client = new Client('your-api-key');

// Generate an image
$result = $client->generateImage('A futuristic cityscape at sunset, cyberpunk style');

echo $result->getUrl(); // URL of the generated image
```

## Configuration

```php
$client = new Client('your-api-key', [
    'base_url' => 'https://apis.fotohub.app',  // default
    'timeout' => 120,                            // seconds
    'max_retries' => 3,                          // auto-retry on 429/5xx
]);
```

## Image Generation

```php
$result = $client->generateImage('A mountain landscape at golden hour', [
    'model' => 'seedream-5-0-260128',
    'width' => 1024,
    'height' => 768,
    'num_images' => 2,
    'negative_prompt' => 'blurry, low quality',
    'seed' => 42,
]);

// Access results
echo $result->getUrl();           // First image URL
print_r($result->urls);           // All image URLs
echo $result->creditsUsed;        // Credits consumed
echo $result->seed;               // Seed used
```

## Video Generation

```php
// Start a video job
$job = $client->generateVideo('A drone flying over a mountain range', [
    'duration' => 5,
    'aspect_ratio' => '16:9',
]);

echo $job->id;      // Job ID
echo $job->status;  // 'pending'

// Wait for completion (polls automatically)
$completed = $client->waitForVideo($job->id, timeout: 300);
echo $completed->videoUrl;

// Or check status manually
$job = $client->getVideoJob($job->id);
if ($job->isCompleted()) {
    echo $job->videoUrl;
}
```

### Image to Video

```php
$job = $client->generateVideo('Animate this photo with gentle motion', [
    'image_url' => 'https://example.com/photo.jpg',
    'duration' => 4,
]);
```

## Chat / LLM

```php
$response = $client->chat([
    ['role' => 'user', 'content' => 'Explain quantum computing in simple terms'],
], [
    'model' => 'claude-sonnet-4-20250514',
    'max_tokens' => 1024,
]);

echo $response['choices'][0]['message']['content'];
```

### Streaming

```php
$stream = $client->streamChat([
    ['role' => 'system', 'content' => 'You are a helpful assistant.'],
    ['role' => 'user', 'content' => 'Write a poem about the ocean'],
]);

foreach ($stream as $chunk) {
    echo $chunk['content']; // Print tokens as they arrive
    flush();
}

// Or collect the full response
$stream = $client->streamChat($messages);
$fullText = $stream->collect();
```

## Music Generation

```php
$result = $client->generateMusic('Upbeat electronic track with synth leads', [
    'duration' => 30,
]);

echo $result['url'];  // Generated audio URL
```

## Speech (Text-to-Speech)

```php
$result = $client->generateSpeech('Hello, welcome to FOTOhub!', [
    'voice' => 'alloy',
    'language' => 'en',
]);

echo $result['url'];  // Generated speech URL
```

## Image Processing

```php
// Remove background
$result = $client->removeBackground('https://example.com/photo.jpg');
echo $result['url'];  // Transparent background image

// Upscale image
$result = $client->upscaleImage('https://example.com/photo.jpg', scale: 4);
echo $result['url'];  // Upscaled image URL
```

## Models

```php
// List all available models
$models = $client->listModels();

// Filter by category
$imageModels = $client->listModels(['category' => 'image']);
$chatModels = $client->listModels(['category' => 'chat']);
```

## Billing

```php
// Check balance
$balance = $client->getBalance();
echo $balance->credits;         // Available credits
echo $balance->plan;            // Subscription plan
echo $balance->usedThisMonth;   // Credits used this month

// Check if you have enough credits
if ($balance->hasCredits(10.0)) {
    // Proceed with generation
}

// View usage history
$usage = $client->getUsage([
    'start_date' => '2026-01-01',
    'end_date' => '2026-01-31',
    'category' => 'image',
]);
```

## Storage (S3)

```php
// List buckets
$buckets = $client->listBuckets();

// Create a bucket
$bucket = $client->createBucket('my-assets', ['public' => true]);

// Get presigned upload URL
$presign = $client->presignUpload($bucket['id'], 'images/photo.jpg');
// Use $presign['url'] to upload directly via PUT request

// Get presigned download URL
$download = $client->presignDownload($bucket['id'], 'images/photo.jpg');
echo $download['url'];
```

## Webhooks

```php
// Register a webhook
$webhook = $client->createWebhook('https://your-app.com/webhook', [
    'video.completed',
    'batch.completed',
]);

// List webhooks
$webhooks = $client->listWebhooks();
```

## Batch Generation

```php
$results = $client->batchGenerate([
    ['type' => 'image', 'prompt' => 'A sunset over mountains'],
    ['type' => 'image', 'prompt' => 'A cat sitting on a bookshelf'],
    ['type' => 'image', 'prompt' => 'Abstract geometric art'],
]);
```

## Error Handling

The SDK throws specific exceptions for different error types:

```php
use FotoHub\Client;
use FotoHub\Exceptions\AuthenticationException;
use FotoHub\Exceptions\InsufficientCreditsException;
use FotoHub\Exceptions\RateLimitException;
use FotoHub\Exceptions\ValidationException;
use FotoHub\Exceptions\ServerException;
use FotoHub\Exceptions\FotoHubException;

try {
    $result = $client->generateImage('A beautiful landscape');
} catch (AuthenticationException $e) {
    // Invalid or missing API key (401)
    echo "Auth error: " . $e->getMessage();
} catch (InsufficientCreditsException $e) {
    // Not enough credits (402)
    echo "Need {$e->getCreditsRequired()} credits, have {$e->getCreditsAvailable()}";
} catch (RateLimitException $e) {
    // Too many requests (429)
    echo "Rate limited. Retry after: {$e->getRetryAfter()} seconds";
} catch (ValidationException $e) {
    // Invalid parameters (422)
    echo "Validation: " . $e->getMessage();
    print_r($e->getErrors());
} catch (ServerException $e) {
    // Server error (5xx) — after all retries exhausted
    echo "Server error: " . $e->getMessage();
} catch (FotoHubException $e) {
    // Any other API error
    echo "Error [{$e->getStatusCode()}]: " . $e->getMessage();
    echo "Request ID: " . $e->getRequestId();
}
```

### Automatic Retries

The SDK automatically retries requests on:
- **429 (Rate Limited)** — respects `Retry-After` header
- **5xx (Server Error)** — exponential backoff with jitter

Configure retry behavior:

```php
$client = new Client('your-api-key', [
    'max_retries' => 5,  // More retries for batch workloads
]);
```

## License

MIT
