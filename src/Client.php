<?php

declare(strict_types=1);

namespace FotoHub;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException as GuzzleServerException;
use GuzzleHttp\RequestOptions;
use FotoHub\Exceptions\AuthenticationException;
use FotoHub\Exceptions\FotoHubException;
use FotoHub\Exceptions\InsufficientCreditsException;
use FotoHub\Exceptions\RateLimitException;
use FotoHub\Exceptions\ServerException;
use FotoHub\Exceptions\ValidationException;
use FotoHub\Models\AnalysisResult;
use FotoHub\Models\BillingBalance;
use FotoHub\Models\ChatMessage;
use FotoHub\Models\CostEstimate;
use FotoHub\Models\ImageResult;
use FotoHub\Models\StabilityResult;
use FotoHub\Models\TranscriptionResult;
use FotoHub\Models\VideoJob;

/**
 * Official PHP client for the FOTOhub API.
 *
 * Covers all production endpoints: AI generation (image, video, music, speech, SFX, chat),
 * image editing, image analysis, prompt enhancement, Stability AI tools, billing, and webhooks.
 *
 * @see https://docs.fotohub.app
 */
class Client
{
    private const DEFAULT_BASE_URL = 'https://apis.fotohub.app';
    private const DEFAULT_TIMEOUT = 120;
    private const DEFAULT_MAX_RETRIES = 3;
    private const SDK_VERSION = '2.0.0';

    private GuzzleClient $http;
    private string $apiKey;
    private string $baseUrl;
    private int $timeout;
    private int $maxRetries;

    /**
     * Create a new FOTOhub API client.
     *
     * @param string $apiKey Your FOTOhub API key
     * @param array<string, mixed> $options Configuration options:
     *   - base_url (string): Override the API base URL (default: https://apis.fotohub.app)
     *   - timeout (int): Request timeout in seconds (default: 120)
     *   - max_retries (int): Max retry attempts for 429/5xx (default: 3)
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException('API key is required. Get one at https://fotohub.app/settings/api');
        }

        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($options['base_url'] ?? self::DEFAULT_BASE_URL, '/');
        $this->timeout = (int) ($options['timeout'] ?? self::DEFAULT_TIMEOUT);
        $this->maxRetries = (int) ($options['max_retries'] ?? self::DEFAULT_MAX_RETRIES);

        $this->http = new GuzzleClient([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'fotohub-php/' . self::SDK_VERSION . ' PHP/' . PHP_VERSION,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Image Generation
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Generate images from a text prompt.
     *
     * @param string $prompt The text description of the image to generate
     * @param array<string, mixed> $options Generation options:
     *   - model (string): Model ID (default: 'seedream-5-0-260128'). Available:
     *       imagen-4-standard, imagen-4-ultra, imagen-4-fast, imagen-3-fast, imagen-3-standard,
     *       seedream-5-0-260128, flux-2-pro, flux-2-max, flux-kontext-pro, flux-kontext-max,
     *       flux-fill-pro, dall-e-3, dall-e-3-hd, gpt-image-1, grok-imagine-image,
     *       grok-imagine-image-pro, minimax-image-01, kling-v3, kling-v3-omni, kling-v2-1
     *   - width (int): Image width in pixels
     *   - height (int): Image height in pixels
     *   - aspect_ratio (string): Aspect ratio (e.g., '16:9', '1:1', '4:3')
     *   - num_images (int): Number of images to generate (1-4)
     *   - negative_prompt (string): What to avoid in the image
     *   - style (string): Style preset
     *   - seed (int): Random seed for reproducibility
     *
     * @return ImageResult The generated image(s) with URLs
     */
    public function generateImage(string $prompt, array $options = []): ImageResult
    {
        $payload = array_filter([
            'prompt' => $prompt,
            'model' => $options['model'] ?? 'seedream-5-0-260128',
            'width' => $options['width'] ?? null,
            'height' => $options['height'] ?? null,
            'aspect_ratio' => $options['aspect_ratio'] ?? null,
            'num_images' => $options['num_images'] ?? null,
            'negative_prompt' => $options['negative_prompt'] ?? null,
            'style' => $options['style'] ?? null,
            'seed' => $options['seed'] ?? null,
        ], fn ($v) => $v !== null);

        $data = $this->request('POST', '/v1/ai/generate/image', $payload);

        return new ImageResult($data);
    }

    /**
     * Edit an existing image using AI.
     *
     * @param string $imageUrl URL of the source image
     * @param string $prompt Instructions for the edit
     * @param array<string, mixed> $options Edit options:
     *   - mode (string): Edit mode — 'inpaint', 'outpaint', 'bgswap', 'upscale', 'remove_bg'
     *   - mask_url (string): URL of the mask image (required for inpaint)
     *   - model (string): Model to use for editing
     *
     * @return ImageResult The edited image result
     */
    public function editImage(string $imageUrl, string $prompt, array $options = []): ImageResult
    {
        $payload = array_filter([
            'image_url' => $imageUrl,
            'prompt' => $prompt,
            'mode' => $options['mode'] ?? null,
            'mask_url' => $options['mask_url'] ?? null,
            'model' => $options['model'] ?? null,
        ], fn ($v) => $v !== null);

        $data = $this->request('POST', '/v1/ai/edit/image', $payload);

        return new ImageResult($data);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Video Generation
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Start a video generation job.
     *
     * @param string $prompt The text description of the video to generate
     * @param array<string, mixed> $options Generation options:
     *   - model (string): Model ID (default: 'veo-2'). Available:
     *       veo-2, veo-3, wan, kling, hailuo, seedance, sora-2
     *   - duration (int): Video duration in seconds
     *   - aspect_ratio (string): Aspect ratio (e.g., '16:9', '9:16')
     *   - image_url (string): Source image URL for image-to-video generation
     *   - resolution (string): Output resolution (e.g., '1080p', '720p')
     *
     * @return VideoJob The video generation job (poll with getVideoJob or waitForVideo)
     */
    public function generateVideo(string $prompt, array $options = []): VideoJob
    {
        $payload = array_filter([
            'prompt' => $prompt,
            'model' => $options['model'] ?? 'veo-2',
            'duration' => $options['duration'] ?? null,
            'aspect_ratio' => $options['aspect_ratio'] ?? null,
            'image_url' => $options['image_url'] ?? null,
            'resolution' => $options['resolution'] ?? null,
        ], fn ($v) => $v !== null);

        $data = $this->request('POST', '/v1/ai/generate/video', $payload);

        return new VideoJob($data);
    }

    /**
     * Check the status of a video generation job.
     *
     * @param string $jobId The video job ID returned by generateVideo()
     * @return VideoJob Current job state (status, progress, video_url when done)
     */
    public function getVideoJob(string $jobId): VideoJob
    {
        $data = $this->request('GET', "/v1/ai/generate/video/{$jobId}");

        return new VideoJob($data);
    }

    /**
     * Poll a video job until it completes or fails.
     *
     * @param string $jobId The video job ID
     * @param int $timeout Maximum time to wait in seconds (default: 300)
     * @param int $interval Polling interval in seconds (default: 5)
     *
     * @throws FotoHubException When the job fails or times out
     */
    public function waitForVideo(string $jobId, int $timeout = 300, int $interval = 5): VideoJob
    {
        $startTime = time();

        while (true) {
            $job = $this->getVideoJob($jobId);

            if ($job->isCompleted()) {
                return $job;
            }

            if ($job->isFailed()) {
                throw new FotoHubException(
                    'Video generation failed: ' . ($job->error ?? 'Unknown error'),
                    0,
                    'generation_failed'
                );
            }

            if ((time() - $startTime) >= $timeout) {
                throw new FotoHubException(
                    "Video generation timed out after {$timeout} seconds. Job ID: {$jobId}",
                    0,
                    'timeout'
                );
            }

            sleep($interval);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Music Generation
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Generate music from a text prompt.
     *
     * @param string $prompt Description of the music to generate
     * @param array<string, mixed> $options Generation options:
     *   - model (string): Model ID — 'minimax' or 'elevenlabs'
     *   - duration (int): Duration in seconds
     *   - genre (string): Music genre (e.g., 'electronic', 'classical', 'rock')
     *   - mood (string): Mood descriptor (e.g., 'upbeat', 'melancholic', 'energetic')
     *   - tempo (string): Tempo (e.g., 'slow', 'medium', 'fast') or BPM value
     *   - instrumental (bool): Whether to generate instrumental-only (no vocals)
     *
     * @return array<string, mixed> Audio URL, duration, credits used
     */
    public function generateMusic(string $prompt, array $options = []): array
    {
        $payload = array_filter([
            'prompt' => $prompt,
            'model' => $options['model'] ?? null,
            'duration' => $options['duration'] ?? null,
            'genre' => $options['genre'] ?? null,
            'mood' => $options['mood'] ?? null,
            'tempo' => $options['tempo'] ?? null,
            'instrumental' => $options['instrumental'] ?? null,
        ], fn ($v) => $v !== null);

        return $this->request('POST', '/v1/ai/generate/music', $payload);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Sound Effects Generation
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Generate sound effects from a text prompt.
     *
     * @param string $prompt Description of the sound effect (e.g., 'thunder crash', 'door creaking')
     * @param array<string, mixed> $options Generation options:
     *   - duration (int): Duration in seconds
     *
     * @return array<string, mixed> Audio URL, duration, credits used
     */
    public function generateSfx(string $prompt, array $options = []): array
    {
        $payload = array_filter([
            'prompt' => $prompt,
            'duration' => $options['duration'] ?? null,
        ], fn ($v) => $v !== null);

        return $this->request('POST', '/v1/ai/generate/sfx', $payload);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Speech Generation (Text-to-Speech)
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Generate speech from text (text-to-speech).
     *
     * @param string $text The text to convert to speech
     * @param array<string, mixed> $options TTS options:
     *   - voice_id (string): Voice identifier
     *   - model (string): Model — 'google' or 'elevenlabs'
     *   - language (string): Language code (e.g., 'en', 'pl', 'de')
     *   - speed (float): Speech speed multiplier (0.5 - 2.0)
     *   - pitch (float): Pitch adjustment
     *
     * @return array<string, mixed> Audio URL, duration, credits used
     */
    public function generateSpeech(string $text, array $options = []): array
    {
        $payload = array_filter([
            'text' => $text,
            'voice_id' => $options['voice_id'] ?? null,
            'model' => $options['model'] ?? null,
            'language' => $options['language'] ?? null,
            'speed' => $options['speed'] ?? null,
            'pitch' => $options['pitch'] ?? null,
        ], fn ($v) => $v !== null);

        return $this->request('POST', '/v1/ai/generate/speech', $payload);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Audio Transcription
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Transcribe audio to text (speech-to-text).
     *
     * @param string $audioUrl URL of the audio file to transcribe
     * @param array<string, mixed> $options Transcription options:
     *   - language (string): Language hint (ISO 639-1 code, e.g., 'en', 'pl')
     *
     * @return TranscriptionResult Transcription with text, segments, and timing
     */
    public function transcribe(string $audioUrl, array $options = []): TranscriptionResult
    {
        $payload = array_filter([
            'audio_url' => $audioUrl,
            'language' => $options['language'] ?? null,
        ], fn ($v) => $v !== null);

        $data = $this->request('POST', '/v1/ai/transcribe', $payload);

        return new TranscriptionResult($data);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Chat / LLM Completions
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Send a chat completion request (OpenAI-compatible format).
     *
     * @param array<array{role: string, content: string}> $messages Conversation messages
     * @param array<string, mixed> $options Chat options:
     *   - model (string): Model ID (default: 'gemini-flash')
     *   - temperature (float): Sampling temperature (0-2)
     *   - max_tokens (int): Maximum tokens in response
     *   - stream (bool): Whether to stream (use streamChat() instead for streaming)
     *
     * @return array<string, mixed> OpenAI-compatible completion response
     */
    public function chat(array $messages, array $options = []): array
    {
        $payload = array_filter([
            'messages' => $messages,
            'model' => $options['model'] ?? 'gemini-flash',
            'temperature' => $options['temperature'] ?? null,
            'max_tokens' => $options['max_tokens'] ?? null,
            'stream' => false,
        ], fn ($v) => $v !== null);

        return $this->request('POST', '/v1/ai/chat/completions', $payload);
    }

    /**
     * Send a streaming chat completion request.
     *
     * Returns a StreamResponse that can be iterated to receive SSE chunks in real-time.
     *
     * @param array<array{role: string, content: string}> $messages Conversation messages
     * @param array<string, mixed> $options Chat options (same as chat())
     *
     * @return StreamResponse Iterable stream of completion chunks
     */
    public function streamChat(array $messages, array $options = []): StreamResponse
    {
        $payload = array_filter([
            'messages' => $messages,
            'model' => $options['model'] ?? 'gemini-flash',
            'temperature' => $options['temperature'] ?? null,
            'max_tokens' => $options['max_tokens'] ?? null,
            'stream' => true,
        ], fn ($v) => $v !== null);

        $response = $this->http->request('POST', '/v1/ai/chat/completions', [
            RequestOptions::JSON => $payload,
            RequestOptions::STREAM => true,
        ]);

        return new StreamResponse($response);
    }

    /**
     * Send a chat request to AWS Bedrock models.
     *
     * @param array<array{role: string, content: string}> $messages Conversation messages
     * @param array<string, mixed> $options Bedrock options:
     *   - model (string): Bedrock model ID. Available:
     *       claude-sonnet-4.6, claude-haiku-4.5, nova-pro, nova-lite, nova-micro
     *   - temperature (float): Sampling temperature
     *   - max_tokens (int): Maximum tokens in response
     *   - system (string): System prompt
     *
     * @return array<string, mixed> Completion response
     */
    public function chatBedrock(array $messages, array $options = []): array
    {
        $payload = array_filter([
            'messages' => $messages,
            'model' => $options['model'] ?? 'claude-sonnet-4.6',
            'temperature' => $options['temperature'] ?? null,
            'max_tokens' => $options['max_tokens'] ?? null,
            'system' => $options['system'] ?? null,
        ], fn ($v) => $v !== null);

        return $this->request('POST', '/v1/ai/chat/bedrock', $payload);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Image Analysis
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Analyze an image to extract labels, faces, NSFW scores, OCR text, colors, and objects.
     *
     * @param string $imageUrl URL of the image to analyze
     * @param array<string> $features Features to extract. Available:
     *   'labels', 'faces', 'nsfw', 'ocr', 'colors', 'objects'
     *   If empty, all features are extracted.
     *
     * @return AnalysisResult Analysis results with requested features
     */
    public function analyzeImage(string $imageUrl, array $features = []): AnalysisResult
    {
        $payload = ['image_url' => $imageUrl];

        if (!empty($features)) {
            $payload['features'] = $features;
        }

        $data = $this->request('POST', '/v1/ai/analyze/image', $payload);

        return new AnalysisResult($data);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Prompt Enhancement
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Enhance a generation prompt using AI to improve output quality.
     *
     * @param string $prompt The original prompt to enhance
     * @param array<string, mixed> $options Enhancement options:
     *   - style (string): Target style — 'photographic', 'artistic', or 'cinematic'
     *
     * @return array<string, mixed> Enhanced prompt and metadata
     */
    public function enhancePrompt(string $prompt, array $options = []): array
    {
        $payload = array_filter([
            'prompt' => $prompt,
            'style' => $options['style'] ?? null,
        ], fn ($v) => $v !== null);

        return $this->request('POST', '/v1/ai/enhance-prompt', $payload);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Stability AI Tools
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * List available Stability AI tools.
     *
     * Returns the 13 available tools: fast-upscale, creative-upscale, conservative-upscale,
     * remove-background, erase-object, inpaint, outpaint, search-replace, search-recolor,
     * style-transfer, style-guide, control-sketch, control-structure.
     *
     * @return array<array{id: string, name: string, description: string}> List of tools
     */
    public function listStabilityTools(): array
    {
        return $this->request('GET', '/stability/tools');
    }

    /**
     * Execute a Stability AI tool on an image.
     *
     * @param string $toolId Tool identifier. Available tools:
     *   fast-upscale, creative-upscale, conservative-upscale, remove-background,
     *   erase-object, inpaint, outpaint, search-replace, search-recolor,
     *   style-transfer, style-guide, control-sketch, control-structure
     * @param string $image Base64-encoded image data
     * @param array<string, mixed> $options Tool-specific options:
     *   - mask (string): Base64-encoded mask (for inpaint, erase-object)
     *   - prompt (string): Text prompt (for creative tools)
     *   - reference (string): Base64-encoded reference image (for style-transfer, style-guide)
     *   - output_format (string): Output format — 'png' or 'webp'
     *   - seed (int): Random seed for reproducibility
     *   - negative_prompt (string): What to avoid
     *
     * @return StabilityResult Output image URL and metadata
     */
    public function runStabilityTool(string $toolId, string $image, array $options = []): StabilityResult
    {
        $payload = array_filter([
            'image' => $image,
            'mask' => $options['mask'] ?? null,
            'prompt' => $options['prompt'] ?? null,
            'reference' => $options['reference'] ?? null,
            'output_format' => $options['output_format'] ?? null,
            'seed' => $options['seed'] ?? null,
            'negative_prompt' => $options['negative_prompt'] ?? null,
        ], fn ($v) => $v !== null);

        $data = $this->request('POST', "/stability/{$toolId}", $payload);

        return new StabilityResult($data);
    }

    /**
     * Upscale an image using Stability AI (fast mode).
     *
     * Convenience method for runStabilityTool('fast-upscale', ...).
     *
     * @param string $image Base64-encoded image
     * @param string $outputFormat Output format: 'png' or 'webp' (default: 'png')
     *
     * @return StabilityResult Upscaled image
     */
    public function stabilityUpscale(string $image, string $outputFormat = 'png'): StabilityResult
    {
        return $this->runStabilityTool('fast-upscale', $image, [
            'output_format' => $outputFormat,
        ]);
    }

    /**
     * Remove background from an image using Stability AI.
     *
     * Convenience method for runStabilityTool('remove-background', ...).
     *
     * @param string $image Base64-encoded image
     * @param string $outputFormat Output format: 'png' or 'webp' (default: 'png')
     *
     * @return StabilityResult Image with background removed
     */
    public function stabilityRemoveBackground(string $image, string $outputFormat = 'png'): StabilityResult
    {
        return $this->runStabilityTool('remove-background', $image, [
            'output_format' => $outputFormat,
        ]);
    }

    /**
     * Erase an object from an image using a mask.
     *
     * Convenience method for runStabilityTool('erase-object', ...).
     *
     * @param string $image Base64-encoded image
     * @param string $mask Base64-encoded mask (white = area to erase)
     * @param string $outputFormat Output format: 'png' or 'webp'
     *
     * @return StabilityResult Image with object erased
     */
    public function stabilityEraseObject(string $image, string $mask, string $outputFormat = 'png'): StabilityResult
    {
        return $this->runStabilityTool('erase-object', $image, [
            'mask' => $mask,
            'output_format' => $outputFormat,
        ]);
    }

    /**
     * Search and replace content in an image.
     *
     * Convenience method for runStabilityTool('search-replace', ...).
     *
     * @param string $image Base64-encoded image
     * @param string $prompt What to replace the searched content with
     * @param array<string, mixed> $options Additional options (seed, negative_prompt, output_format)
     *
     * @return StabilityResult Modified image
     */
    public function stabilitySearchReplace(string $image, string $prompt, array $options = []): StabilityResult
    {
        return $this->runStabilityTool('search-replace', $image, array_merge($options, [
            'prompt' => $prompt,
        ]));
    }

    /**
     * Apply style transfer from a reference image.
     *
     * Convenience method for runStabilityTool('style-transfer', ...).
     *
     * @param string $image Base64-encoded source image
     * @param string $reference Base64-encoded style reference image
     * @param array<string, mixed> $options Additional options (prompt, seed, output_format)
     *
     * @return StabilityResult Styled image
     */
    public function stabilityStyleTransfer(string $image, string $reference, array $options = []): StabilityResult
    {
        return $this->runStabilityTool('style-transfer', $image, array_merge($options, [
            'reference' => $reference,
        ]));
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Billing & Credits
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Get full pricing catalog for all AI operations.
     *
     * @return array<string, mixed> Pricing by category and model
     */
    public function getPricing(): array
    {
        return $this->request('GET', '/v1/billing/pricing');
    }

    /**
     * Get available subscription plans.
     *
     * @return array<string, mixed> Plan details (name, credits, price, features)
     */
    public function getPlans(): array
    {
        return $this->request('GET', '/v1/billing/plans');
    }

    /**
     * Get current credit balance, overage, and subscription info.
     *
     * @return BillingBalance Balance details
     */
    public function getBalance(): BillingBalance
    {
        $data = $this->request('GET', '/v1/billing/balance');

        return new BillingBalance($data);
    }

    /**
     * Get detailed credit information.
     *
     * @return array<string, mixed> Credits breakdown (plan credits, topup credits, expiry)
     */
    public function getCredits(): array
    {
        return $this->request('GET', '/v1/billing/credits');
    }

    /**
     * Set the hard overage spending limit for a project.
     *
     * @param string $projectId The project identifier
     * @param float $hardLimitPln Maximum overage in PLN
     *
     * @return array<string, mixed> Updated limit confirmation
     */
    public function setOverageLimit(string $projectId, float $hardLimitPln): array
    {
        return $this->request('PUT', '/v1/billing/overage-limit', [
            'project_id' => $projectId,
            'hard_limit_pln' => $hardLimitPln,
        ]);
    }

    /**
     * Get available top-up packages.
     *
     * @return array<string, mixed> List of purchasable credit packages
     */
    public function getTopupPackages(): array
    {
        return $this->request('GET', '/v1/billing/topup/packages');
    }

    /**
     * Purchase a credit top-up package.
     *
     * @param string $package Package identifier (e.g., 'topup-50', 'topup-100', 'topup-200', 'topup-500')
     *
     * @return array<string, mixed> Purchase confirmation with new balance
     */
    public function purchaseTopup(string $package): array
    {
        return $this->request('POST', '/v1/billing/topup', [
            'package' => $package,
        ]);
    }

    /**
     * Get transaction history with pagination.
     *
     * @param array<string, mixed> $options Query options:
     *   - page (int): Page number (default: 1)
     *   - pageSize (int): Results per page (default: 20)
     *   - type (string): Filter by transaction type
     *
     * @return array<string, mixed> Paginated transactions
     */
    public function getTransactions(array $options = []): array
    {
        $query = array_filter([
            'page' => $options['page'] ?? null,
            'pageSize' => $options['pageSize'] ?? null,
            'type' => $options['type'] ?? null,
        ], fn ($v) => $v !== null);

        return $this->request('GET', '/v1/billing/transactions', query: $query);
    }

    /**
     * Estimate the credit cost for a set of operations before executing them.
     *
     * @param array<array{type: string, model: string, count?: int, duration?: int}> $operations
     *   List of operations to estimate. Each operation needs:
     *   - type (string): Operation type (e.g., 'image', 'video', 'chat')
     *   - model (string): Model identifier
     *   - count (int): Number of operations (default: 1)
     *   - duration (int): Duration in seconds (for video/audio)
     *
     * @return CostEstimate Estimated total credits and per-operation breakdown
     */
    public function estimateCost(array $operations): CostEstimate
    {
        $data = $this->request('POST', '/v1/billing/estimate', [
            'operations' => $operations,
        ]);

        return new CostEstimate($data);
    }

    /**
     * Get payment/invoice history.
     *
     * @return array<string, mixed> List of invoices with dates, amounts, and status
     */
    public function getInvoices(): array
    {
        return $this->request('GET', '/v1/billing/invoices');
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // 3D Generation
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Generate a 3D model from an image or text prompt.
     *
     * @param array{mode: string, model: string, image_base64?: string, prompt?: string, quality?: string, format?: string, options?: array} $options
     * @return array<string, mixed> Generation result with id, url, status, billing
     */
    public function generate3D(array $options): array
    {
        return $this->request('POST', '/v1/ai/generate/3d', $options);
    }

    /**
     * Check the status of a 3D generation job.
     *
     * @param string $jobId The generation ID returned from generate3D()
     * @return array<string, mixed> Current status and result if completed
     */
    public function get3DStatus(string $jobId): array
    {
        return $this->request('GET', "/v1/ai/generate/3d/{$jobId}");
    }

    /**
     * Wait for a 3D generation job to complete.
     *
     * @param string $jobId The generation ID
     * @param int $timeout Maximum wait time in seconds (default: 120)
     * @param int $interval Seconds between polls (default: 3)
     * @return array<string, mixed> Completed result with url
     *
     * @throws \FotoHub\Exceptions\TimeoutException If job doesn't complete within timeout
     * @throws \FotoHub\Exceptions\FotoHubException If job fails
     */
    public function waitFor3D(string $jobId, int $timeout = 120, int $interval = 3): array
    {
        $start = time();

        while (true) {
            $elapsed = time() - $start;
            if ($elapsed >= $timeout) {
                throw new \FotoHub\Exceptions\TimeoutException(
                    "3D generation job {$jobId} timed out after {$timeout}s"
                );
            }

            $result = $this->get3DStatus($jobId);
            $status = $result['status'] ?? '';

            if ($status === 'completed') {
                return $result;
            }

            if ($status === 'failed') {
                throw new \FotoHub\Exceptions\FotoHubException(
                    "3D generation job {$jobId} failed"
                );
            }

            sleep($interval);
        }
    }

    /**
     * List available 3D generation models.
     *
     * @return array<int, array<string, mixed>> Models with id, name, credits, speed, mode
     */
    public function list3DModels(): array
    {
        return $this->request('GET', '/v1/ai/generate/3d/models');
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Tier Management
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Get the full tier catalog with all available tiers.
     *
     * @return array<string, mixed> Tier catalog with PAYG and subscription tiers
     */
    public function getTierCatalog(): array
    {
        return $this->request('GET', '/v1/tiers/catalog');
    }

    /**
     * Get the current user's tier, limits, and usage.
     *
     * @return array<string, mixed> Current tier info with rate limits and usage stats
     */
    public function getCurrentTier(): array
    {
        return $this->request('GET', '/v1/tiers/current');
    }

    /**
     * Compare all tiers side-by-side.
     *
     * @return array<string, mixed> Comparison data with current tier indicator
     */
    public function compareTiers(): array
    {
        return $this->request('GET', '/v1/tiers/compare');
    }

    /**
     * Subscribe to a tier (returns checkout URL).
     *
     * @param string $tierSlug Tier identifier (e.g., "sub-developer", "sub-startup")
     * @return array{checkout_url: string} Checkout URL for payment
     */
    public function subscribeTier(string $tierSlug): array
    {
        return $this->request('POST', '/v1/tiers/subscribe', ['tier' => $tierSlug]);
    }

    /**
     * Get the current wallet balance and spending info.
     *
     * @return array{balance: float, currency: string, lifetime_spend: float, auto_topup: bool}
     */
    public function getWallet(): array
    {
        return $this->request('GET', '/v1/tiers/wallet');
    }

    /**
     * Top up wallet balance (returns payment session URL).
     *
     * @param float $amount Amount in PLN to add
     * @return array{session_url: string} Payment session URL
     */
    public function topupWallet(float $amount): array
    {
        return $this->request('POST', '/v1/tiers/wallet/topup', ['amount' => $amount]);
    }

    /**
     * Submit an enterprise tier application.
     *
     * @param array{company_name: string, contact_email: string, expected_usage: string, use_case: string, notes?: string} $application
     * @return array{id: string, status: string} Application ID and status
     */
    public function applyEnterprise(array $application): array
    {
        return $this->request('POST', '/v1/tiers/enterprise/apply', $application);
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Webhooks
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * List all registered webhooks.
     *
     * @return array<string, mixed> List of webhook configurations
     */
    public function listWebhooks(): array
    {
        return $this->request('GET', '/v1/console/webhooks');
    }

    /**
     * Create a new webhook subscription.
     *
     * @param string $name Human-readable name for the webhook
     * @param string $url The URL to receive webhook event POST requests
     * @param array<string> $events Event types to subscribe to
     *   (e.g., 'generation.completed', 'generation.failed', 'credits.low')
     * @param array<string, string> $headers Optional custom headers to include in deliveries
     *
     * @return array<string, mixed> Created webhook with ID
     */
    public function createWebhook(string $name, string $url, array $events, array $headers = []): array
    {
        $payload = array_filter([
            'name' => $name,
            'url' => $url,
            'events' => $events,
            'headers' => !empty($headers) ? $headers : null,
        ], fn ($v) => $v !== null);

        return $this->request('POST', '/v1/console/webhooks', $payload);
    }

    /**
     * Update an existing webhook.
     *
     * @param string $webhookId The webhook ID to update
     * @param array<string, mixed> $updates Fields to update:
     *   - name (string): New name
     *   - url (string): New delivery URL
     *   - events (array): New event subscriptions
     *   - active (bool): Enable/disable the webhook
     *   - headers (array): Custom headers
     *
     * @return array<string, mixed> Updated webhook configuration
     */
    public function updateWebhook(string $webhookId, array $updates): array
    {
        $payload = array_filter([
            'name' => $updates['name'] ?? null,
            'url' => $updates['url'] ?? null,
            'events' => $updates['events'] ?? null,
            'active' => $updates['active'] ?? null,
            'headers' => $updates['headers'] ?? null,
        ], fn ($v) => $v !== null);

        return $this->request('PATCH', "/v1/console/webhooks/{$webhookId}", $payload);
    }

    /**
     * Delete a webhook.
     *
     * @param string $webhookId The webhook ID to delete
     *
     * @return array<string, mixed> Deletion confirmation
     */
    public function deleteWebhook(string $webhookId): array
    {
        return $this->request('DELETE', "/v1/console/webhooks/{$webhookId}");
    }

    /**
     * Send a test event to a webhook to verify delivery.
     *
     * @param string $webhookId The webhook ID to test
     *
     * @return array<string, mixed> Test delivery result (status, response code)
     */
    public function testWebhook(string $webhookId): array
    {
        return $this->request('POST', "/v1/console/webhooks/{$webhookId}/test");
    }

    /**
     * Get delivery logs for a webhook.
     *
     * @param string $webhookId The webhook ID
     *
     * @return array<string, mixed> Delivery history (timestamp, status, response)
     */
    public function getWebhookLogs(string $webhookId): array
    {
        return $this->request('GET', "/v1/console/webhooks/{$webhookId}/logs");
    }

    // ─────────────────────────────────────────────────────────────────────────────
    // Internal HTTP Methods
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Make an authenticated API request with automatic retries and error mapping.
     *
     * @param string $method HTTP method (GET, POST, PUT, PATCH, DELETE)
     * @param string $path API endpoint path
     * @param array<string, mixed> $body Request body (for POST/PUT/PATCH)
     * @param array<string, mixed> $query Query string parameters (for GET)
     *
     * @return array<string, mixed> Decoded JSON response
     *
     * @throws AuthenticationException On 401
     * @throws InsufficientCreditsException On 402
     * @throws ValidationException On 422
     * @throws RateLimitException On 429 after max retries
     * @throws ServerException On 5xx after max retries
     * @throws FotoHubException On other client errors
     */
    private function request(
        string $method,
        string $path,
        array $body = [],
        array $query = []
    ): array {
        $attempt = 0;

        while (true) {
            try {
                $options = [];

                if (!empty($body) && in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
                    $options[RequestOptions::JSON] = $body;
                }

                if (!empty($query)) {
                    $options[RequestOptions::QUERY] = $query;
                }

                $response = $this->http->request($method, $path, $options);
                $responseBody = $response->getBody()->getContents();

                return json_decode($responseBody, true) ?? [];
            } catch (ClientException $e) {
                $this->handleClientException($e, $attempt);
            } catch (GuzzleServerException $e) {
                $attempt++;
                if ($attempt >= $this->maxRetries) {
                    $this->handleServerException($e);
                }
                $this->backoff($attempt);
            } catch (ConnectException $e) {
                $attempt++;
                if ($attempt >= $this->maxRetries) {
                    throw new ServerException(
                        'Connection failed: ' . $e->getMessage(),
                        0,
                        null,
                        $e
                    );
                }
                $this->backoff($attempt);
            }
        }
    }

    /**
     * @throws AuthenticationException
     * @throws InsufficientCreditsException
     * @throws ValidationException
     * @throws RateLimitException
     * @throws FotoHubException
     */
    private function handleClientException(ClientException $e, int &$attempt): void
    {
        $response = $e->getResponse();
        $statusCode = $response->getStatusCode();
        $body = json_decode($response->getBody()->getContents(), true) ?? [];
        $message = $body['error'] ?? $body['message'] ?? $e->getMessage();
        $requestId = $response->getHeaderLine('x-request-id') ?: null;

        match ($statusCode) {
            401 => throw new AuthenticationException($message, $requestId, $e),
            402 => throw new InsufficientCreditsException(
                $message,
                $body['credits_required'] ?? null,
                $body['credits_available'] ?? null,
                $requestId,
                $e
            ),
            422 => throw new ValidationException(
                $message,
                $body['errors'] ?? [],
                $requestId,
                $e
            ),
            429 => $this->handleRateLimit($response, $message, $requestId, $attempt, $e),
            default => throw new FotoHubException($message, $statusCode, null, $requestId, $e),
        };
    }

    private function handleRateLimit(
        \Psr\Http\Message\ResponseInterface $response,
        string $message,
        ?string $requestId,
        int &$attempt,
        \Throwable $previous
    ): void {
        $retryAfter = (int) ($response->getHeaderLine('Retry-After') ?: 0);
        $attempt++;

        if ($attempt >= $this->maxRetries) {
            throw new RateLimitException($message, $retryAfter ?: null, $requestId, $previous);
        }

        // Use Retry-After header if available, otherwise exponential backoff
        $waitTime = $retryAfter > 0 ? $retryAfter : $this->calculateBackoff($attempt);
        sleep($waitTime);
    }

    private function handleServerException(GuzzleServerException $e): never
    {
        $response = $e->getResponse();
        $statusCode = $response->getStatusCode();
        $body = json_decode($response->getBody()->getContents(), true) ?? [];
        $message = $body['error'] ?? $body['message'] ?? 'Internal server error';
        $requestId = $response->getHeaderLine('x-request-id') ?: null;

        throw new ServerException($message, $statusCode, $requestId, $e);
    }

    private function backoff(int $attempt): void
    {
        sleep($this->calculateBackoff($attempt));
    }

    private function calculateBackoff(int $attempt): int
    {
        // Exponential backoff: 1s, 2s, 4s, 8s... with jitter
        $baseDelay = (int) pow(2, $attempt - 1);
        $jitter = random_int(0, 500) / 1000;

        return (int) ceil($baseDelay + $jitter);
    }
}
