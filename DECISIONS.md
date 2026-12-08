# Architectural Decisions

## Key Choices
- **Laravel 13 + Blade + Tailwind v4 + Alpine.js**: Keeps the stack server-rendered, fast, and easy to reason about without an SPA build pipeline, while Alpine handles dynamic form fields, polling, filter tabs, and gallery lightboxes.
- **Custom Session Auth**: Implemented lightweight session auth (`AuthController`, `DashboardController`) tailored to per-user business ownership (`user_id` scoping on all business/site routes).
- **Pluggable AI & Search Contracts**: Wrapped Gemini REST behind `AiClient` (`GeminiClient`) and search behind `SearchProvider` (`GeminiGroundingSearchProvider` / `NullSearchProvider`). `GeminiClient` enforces `responseSchema` JSON output, performs one repair-prompt retry on invalid JSON, and retries transient `502/503/504` responses once.
- **Fact Provenance & Golden Rule Enforcement**:
  - `FactExtractor` rejects any extracted fact lacking a non-empty `snippet` quote.
  - `FactReconciler` detects single-value conflicts and required missing fields (`services`/`about`, contact/address).
  - `GenerationGuard` blocks generation while sources are `pending`, blocking questions (`disambiguation`/`conflict`) are open, or minimum confirmed facts are missing, and requires explicit confirmation for partial/blocked sources.
  - `PostGenerationValidator` scans generated content for emails, URLs, phones, currency prices, years, opening hours, and street addresses/pin codes, triggering one automatic repair pass before flagging remaining warnings.
- **Queue Robustness (`INGESTION_MODE=sync|queue`)**: Defaulted `INGESTION_MODE=sync` so the app works immediately without a separate `queue:work` daemon, while `queue` mode supports database queues with a >60s stale-queue warning banner and a **Process now** synchronous fallback.
- **Token & Image Optimization**: `FileParser` downscales images via GD (max 768px JPEG 75%) and batches up to 6 images per Gemini Vision call (`parseImageBatch`). `FactExtractor::extractFromBatch` extracts facts across multiple sources in a single Gemini call using `[SOURCE #id]` tags.
- **SSRF & Upload Security**: `SsrfGuard` blocks non-HTTP(S) schemes, local hostnames, and private/reserved IPs with redirects disabled. Uploaded files use validated MIME/extension rules and random filenames on the `public` disk.
- **Demo Mode (`is_demo` & `noindex`)**: Seeded demo sites default to `is_demo=true` (unofficial sample banner) and `noindex=true` (`<meta name="robots" content="noindex, nofollow">`), both toggleable in Site Settings.

## What I Cut
- **`.xlsx` Spreadsheet Parsing**: `phpoffice/phpspreadsheet` could not be installed because `ext-zip` is missing in the local PHP 8.3 environment. `.csv`, `.txt`, and `.pdf` price lists are supported instead.
- **No Scraping Beyond Public Metadata for Social Sites**: Login-walled Instagram/Facebook pages are marked `blocked` or `partial` and handed to the user via `blocked_source` questions rather than using brittle headless browsers or credentialed scraping.
- **No Multi-User Collaboration, Custom Domains, Payments, or Multi-Language**: Out of scope for a single-owner MVP; sites publish under `/s/{slug}`.
- **Limited Theme Customization**: Six curated Tailwind color palettes (`indigo`, `emerald`, `amber`, `teal`, `rose`, `slate`) instead of an arbitrary CSS/theme builder.
- **Synchronous `SiteController::generate`**: `GenerateSiteJob` exists for background queueing, while the controller runs synchronously for instant UX feedback.

## What Is Next
- Enable `ext-zip` in production PHP to support `.xlsx` price lists via `phpoffice/phpspreadsheet`.
- Switch `SiteController::generate` to dispatch `GenerateSiteJob` with polling when scaling to heavy concurrent users.
- Add custom domain mapping and multi-page support (`About`, `Menu`, `Contact` routes) on published sites.
