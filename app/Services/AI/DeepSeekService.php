<?php

namespace App\Services\AI;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DeepSeekService
{
    protected string $baseUrl = 'https://api.deepseek.com/chat/completions';

    /**
     * Get configured API key from settings.
     */
    public function getApiKey(): ?string
    {
        $key = Setting::get('deepseek_api_key');

        return ! empty($key) ? trim($key) : null;
    }

    /**
     * Get configured model.
     */
    public function getModel(): string
    {
        return Setting::get('deepseek_model', 'deepseek-chat') ?: 'deepseek-chat';
    }

    /**
     * Check if DeepSeek is enabled and configured.
     */
    public function isEnabled(): bool
    {
        $enabled = Setting::get('gemini_auto_generate', '1');

        return in_array($enabled, [true, 1, '1', 'true'], true) && ! empty($this->getApiKey());
    }

    /**
     * Test DeepSeek API connection.
     *
     * @return array{success: bool, message: string}
     */
    public function testConnection(?string $apiKey = null, ?string $model = null): array
    {
        $key = $apiKey ? trim($apiKey) : $this->getApiKey();
        $selectedModel = $model ? trim($model) : $this->getModel();

        if (empty($key)) {
            return [
                'success' => false,
                'message' => 'API Key de DeepSeek no proporcionada.',
            ];
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(20)
                ->withHeaders([
                    'Authorization' => "Bearer {$key}",
                    'Content-Type' => 'application/json',
                ])
                ->post($this->baseUrl, [
                    'model' => $selectedModel,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => 'Respond with the exact word "CONNECTED" if you can read this.',
                        ],
                    ],
                    'max_tokens' => 20,
                    'temperature' => 0.1,
                ]);

            if ($response->successful()) {
                $body = $response->json();
                $text = $body['choices'][0]['message']['content'] ?? '';

                return [
                    'success' => true,
                    'message' => '¡Conexión exitosa con DeepSeek ('.htmlspecialchars($selectedModel).')! Respuesta: '.trim($text),
                ];
            }

            $errorMsg = $response->json('error.message') ?? 'HTTP '.$response->status().' '.$response->reason();

            return [
                'success' => false,
                'message' => 'Error de DeepSeek: '.$errorMsg,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Excepción de red conectando con DeepSeek: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Generate concise English description and key features using DeepSeek.
     *
     * @return array{description: string, features: string}|null
     */
    public function generateAppContent(
        string $name,
        string $category = 'Utilities',
        string $version = '1.0',
        string $shortDesc = '',
        string $scrapedDesc = '',
        string $categorySlug = ''
    ): ?array {
        $apiKey = $this->getApiKey();
        if (empty($apiKey)) {
            Log::warning("DeepSeekService: Cannot generate content for '{$name}', API key is missing.");

            return null;
        }

        $model = $this->getModel();
        $targetWords = (int) Setting::get('gemini_target_words', 60);
        if ($targetWords < 30 || $targetWords > 500) {
            $targetWords = 60;
        }

        $featuresCount = (int) Setting::get('gemini_features_count', 7);
        if ($featuresCount < 3 || $featuresCount > 15) {
            $featuresCount = 7;
        }

        $categoryName = $category ?: 'Utilities';
        $categorySlug = $categorySlug ?: Str::slug($categoryName);
        $categoryUrl = "/category/{$categorySlug}";

        // Clean scraped description from HTML tags
        $cleanScraped = ! empty($scrapedDesc) ? trim(strip_tags($scrapedDesc)) : '';
        if (strlen($cleanScraped) > 1200) {
            $cleanScraped = substr($cleanScraped, 0, 1200).'...';
        }

        $systemPrompt = <<<'SYS'
You are an expert macOS software editor and copywriter.
Your goal is to write ultra-clean, concise, and engaging software summaries in professional English for Mac users.
Always output strictly valid JSON without markdown fences (```json or ```).
The JSON must contain strictly two keys: "description" and "features".
SYS;

        $userPrompt = <<<PROMPT
Generate concise, SEO-optimized editorial content in English for this macOS software:
- Application Name: {$name}
- Category: {$categoryName}
- Category URL: {$categoryUrl}
- Version: {$version}
- Context: {$shortDesc}
- Scraped Reference: {$cleanScraped}

STRICT REQUIREMENTS:
1. "description":
   - Write a VERY CONCISE, IMPACTFUL summary around {$targetWords} words total.
   - Format: EXACTLY ONE single HTML paragraph (<p>...</p>). Never output multiple paragraphs.
   - INTERNAL SEO LINKING (MANDATORY): You MUST naturally embed an internal hyperlink linking to its category: <a href="{$categoryUrl}">macOS {$categoryName}</a> or similar natural anchor text.
   - Highlight what the software is, primary benefit, and Apple Silicon readiness in fluid sentences. Avoid long filler sentences or generic history.

2. "features":
   - Provide an array of EXACTLY {$featuresCount} objects.
   - Each object must have two string keys:
     - "title": A concise feature name (3-5 words).
     - "description": A punchy sentence describing the capability (12-20 words).

JSON OUTPUT FORMAT (strictly valid JSON only, no markdown):
{
  "description": "<p>Software summary here...</p>",
  "features": [
    {"title": "Feature Name", "description": "Brief capability description."}
  ]
}
PROMPT;

        try {
            $response = Http::withoutVerifying()
                ->timeout(45)
                ->withHeaders([
                    'Authorization' => "Bearer {$apiKey}",
                    'Content-Type' => 'application/json',
                ])
                ->post($this->baseUrl, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.4,
                    'max_tokens' => 1200,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::error("DeepSeek API error for '{$name}': ".$response->body());

                return null;
            }

            $rawText = $response->json('choices.0.message.content');
            if (empty($rawText)) {
                Log::error("DeepSeek API empty response for '{$name}'");

                return null;
            }

            // Strip any accidental markdown fences
            $cleanJson = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
            $cleanJson = preg_replace('/\s*```$/', '', $cleanJson);

            $data = json_decode($cleanJson, true);
            if (! is_array($data) || empty($data['description'])) {
                Log::error("DeepSeek API invalid JSON output for '{$name}': {$rawText}");

                return null;
            }

            $description = trim($data['description']);
            if (! str_starts_with($description, '<p>')) {
                $description = '<p>'.$description.'</p>';
            }

            // Fallback internal link if DeepSeek omitted it
            if (! str_contains($description, "href=\"{$categoryUrl}\"") && ! str_contains($description, "href='{$categoryUrl}'")) {
                $description = preg_replace(
                    '/<\/p>$/',
                    " Ranked as a top choice in <a href=\"{$categoryUrl}\">macOS {$categoryName}</a>.</p>",
                    $description
                );
            }

            // Format features as HTML <li><strong>Title:</strong> Description</li>
            $featuresHtml = '';
            if (! empty($data['features']) && is_array($data['features'])) {
                $listItems = [];
                foreach ($data['features'] as $feat) {
                    if (is_array($feat) && ! empty($feat['title']) && ! empty($feat['description'])) {
                        $fTitle = e(trim($feat['title']));
                        $fDesc = e(trim($feat['description']));
                        $listItems[] = "<li><strong>{$fTitle}:</strong> {$fDesc}</li>";
                    } elseif (is_string($feat)) {
                        $listItems[] = '<li>'.e(trim($feat)).'</li>';
                    }
                }
                if (! empty($listItems)) {
                    $featuresHtml = '<ul>'.implode('', $listItems).'</ul>';
                }
            }

            Log::info("DeepSeekService: Successfully generated AI content for '{$name}' using model {$model}");

            return [
                'description' => $description,
                'features' => $featuresHtml,
            ];
        } catch (\Throwable $e) {
            Log::error("DeepSeekService: Exception generating content for '{$name}': ".$e->getMessage());

            return null;
        }
    }
}
