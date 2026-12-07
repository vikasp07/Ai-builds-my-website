<?php

namespace App\Providers;

use App\Contracts\AiClient;
use App\Contracts\SearchProvider;
use App\Services\Ai\GeminiClient;
use App\Services\Search\GeminiGroundingSearchProvider;
use App\Services\Search\NullSearchProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiClient::class, function () {
            return new GeminiClient(
                apiKey: (string) config('ai.gemini.api_key'),
                model: (string) config('ai.gemini.model'),
                baseUrl: (string) config('ai.gemini.base_url'),
                timeout: (int) config('ai.gemini.timeout'),
            );
        });

        $this->app->singleton(SearchProvider::class, function () {
            if (config('ai.search_provider') === 'null') {
                return new NullSearchProvider();
            }

            return new GeminiGroundingSearchProvider(
                apiKey: (string) config('ai.gemini.api_key'),
                model: (string) config('ai.gemini.model'),
                baseUrl: (string) config('ai.gemini.base_url'),
                timeout: (int) config('ai.gemini.timeout'),
            );
        });
    }

    public function boot(): void
    {
        //
    }
}
