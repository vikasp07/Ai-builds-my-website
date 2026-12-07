# Architectural Decisions

## Branch 1: `feature/project-scaffold`
- **Laravel 13 + Custom Auth Controllers**: The existing fresh project in `Ai_build` is Laravel 13.45 on PHP 8.3. Rather than pulling in legacy Breeze scaffolding, implemented lightweight session-based auth (`AuthController`, `DashboardController`, Blade views) with full test coverage (`AuthTest`).
- **Tailwind CSS v4 + Alpine.js**: Built with Vite (`@tailwindcss/vite` + `alpinejs`) so interactive UI (Fact Sheet, inline editor, polling) stays simple without an SPA framework.
- **Database & AI Defaults**: `.env.example` documents MySQL + `QUEUE_CONNECTION=database` + Gemini REST config (`GEMINI_API_KEY`, `GEMINI_MODEL`). Local `.env` remains untracked and gitignored.

## Branch 2: `feature/data-model`
- **Business Ownership**: Added `user_id` foreign key on `businesses` so each user only accesses their own businesses.
- **Fact Provenance**: Added nullable `snippet` column on `facts` and nullable `source_id` (`nullOnDelete`) so extracted facts carry supporting quotes while `user_provided` facts can also be stored directly.
- **Section Visibility**: Added `visible` boolean on `site_sections` alongside `locked` and `position` to support hide/show in the editor.

## Branch 3: `feature/intake-form`
- **Source Classification**: `SourceRegistrar` classifies social domains (`instagram.com`, `facebook.com`, `linkedin.com`, `x.com`, `tiktok.com`, `yelp.com`) as `social_link`, Google Maps/Business URLs as `google_listing`, and other HTTP(S) URLs as `user_input`.
- **Upload Security**: Uploaded files are validated by MIME/extension (`pdf,jpg,jpeg,png,webp,txt,csv`) and size (10 MB max) and stored on the `public` disk with random 32-character filenames under `businesses/{id}/uploads/`.

## Branch 4: `feature/ai-client-and-search`
- **Pluggable AI & Search**: Wrapped Gemini REST API behind `App\Contracts\AiClient` (`GeminiClient`) and web search behind `App\Contracts\SearchProvider` (`GeminiGroundingSearchProvider` / `NullSearchProvider` via `SEARCH_PROVIDER` env flag).
- **Invalid JSON Repair**: `GeminiClient::generateJson()` enforces `responseMimeType: application/json` + `responseSchema` and automatically performs one repair-prompt retry before throwing `AiException`.
