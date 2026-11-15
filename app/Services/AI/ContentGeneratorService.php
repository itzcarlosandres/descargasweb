<?php

namespace App\Services\AI;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;

class ContentGeneratorService
{
    public function __construct(
        protected GeminiService $geminiService,
        protected DeepSeekService $deepSeekService
    ) {}

    /**
     * Get the currently active AI provider ('deepseek' or 'gemini').
     */
    public function getActiveProvider(): string
    {
        return Setting::get('ai_provider', 'gemini') ?: 'gemini';
    }

    /**
     * Check if the active AI provider is enabled and configured.
     */
    public function isEnabled(): bool
    {
        $provider = $this->getActiveProvider();

        if ($provider === 'deepseek') {
            return $this->deepSeekService->isEnabled();
        }

        return $this->geminiService->isEnabled();
    }

    /**
     * Generate content using the active AI provider with automatic fallback.
     *
     * @return array{description: string, features: string}|null
     */
    public function generateAppContent(
        string $name,
        ?string $category = null,
        ?string $version = null,
        ?string $shortDesc = null,
        ?string $scrapedDesc = null,
        ?string $categorySlug = null
    ): ?array {
        $provider = $this->getActiveProvider();

        if ($provider === 'deepseek') {
            if ($this->deepSeekService->isEnabled()) {
                $result = $this->deepSeekService->generateAppContent(
                    $name, $category, $version, $shortDesc, $scrapedDesc, $categorySlug
                );
                if ($result !== null) {
                    return $result;
                }
                Log::warning("ContentGeneratorService: DeepSeek failed for '{$name}', attempting fallback to Gemini if available.");
            }

            // Fallback to Gemini if configured
            if ($this->geminiService->isEnabled()) {
                return $this->geminiService->generateAppContent(
                    $name, $category, $version, $shortDesc, $scrapedDesc, $categorySlug
                );
            }

            return null;
        }

        // Default: Gemini
        if ($this->geminiService->isEnabled()) {
            $result = $this->geminiService->generateAppContent(
                $name, $category, $version, $shortDesc, $scrapedDesc, $categorySlug
            );
            if ($result !== null) {
                return $result;
            }
            Log::warning("ContentGeneratorService: Gemini failed for '{$name}', attempting fallback to DeepSeek if available.");
        }

        // Fallback to DeepSeek if configured
        if ($this->deepSeekService->isEnabled()) {
            return $this->deepSeekService->generateAppContent(
                $name, $category, $version, $shortDesc, $scrapedDesc, $categorySlug
            );
        }

        return null;
    }
}
