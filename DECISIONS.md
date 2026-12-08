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

## Branch 5: `feature/ingestion-pipeline`
- **SSRF Protection**: `SsrfGuard` rejects non-HTTP(S) schemes, local hostnames, and any DNS-resolved IP in private or reserved ranges (`FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE`), with redirects disabled during HTTP fetch.
- **PDF & Image Handling**: `FileParser` uses `smalot/pdfparser` first and falls back to Gemini multimodal extraction for scanned/empty PDFs. Images extract `alt_text` into `meta` and only populate `raw_text` with clearly visible text.
- **Blocked Social / Google Links**: `IngestSourceJob` marks login-walled or thin social pages as `blocked` (or `partial` for Google listings) and opens a `blocked_source` question instead of crashing or fabricating content.

## Branch 6: `feature/fact-extraction`
- **Snippet Requirement**: `FactExtractor` enforces the Golden Rule by discarding any AI-extracted fact that lacks a non-empty supporting `snippet` quote.
- **Idempotent Re-ingestion**: Duplicate `(business_id, source_id, key, value)` facts are skipped so re-running extraction on updated sources does not create duplicate rows.

## Branch 7: `feature/disambiguation-and-conflicts`
- **Reconciliation Rules**: `FactReconciler` checks single-value keys (`name`, `city`, `phone`, `email`, `address`, `hours`, `website`, `years_in_business`) for conflicting values across sources and opens `conflict` questions; multi-value keys (`services`, `prices`, etc.) auto-confirm when extracted with snippets.
- **Generation Gate**: `Business::hasBlockingQuestions()` blocks website generation whenever any `disambiguation` or `conflict` question remains `open`. `missing` questions prompt the user for core details (`services`, `phone`/`email`, `address`) without blocking optional fields.

## Branch 8: `feature/site-generation`
- **Confirmed-Facts-Only Generation**: `SiteGenerator` serializes only `confirmed` and `user_provided` facts to Gemini, explicitly forbids testimonials unless real `testimonials` facts exist, and preserves `locked` sections on regeneration.
- **Post-Generation Validator**: `PostGenerationValidator` scans generated copy for emails, URLs, phone numbers, prices, and 4-digit years/"X years" claims, verifying each against the confirmed-fact corpus. Failed sections trigger one automatic repair pass; remaining violations are logged and surfaced via `_validation_warnings`.

## Branch 9: `feature/editor-and-regenerate`
- **Structured Content Editing**: Sections store structured JSON (`heading`, `subheading`, `body`, `items`, `cta_text`) rendered by Blade rather than raw HTML, preventing XSS while keeping inline editing simple.
- **Version Snapshots**: Every edit, reorder, section regeneration, and restore writes a `SiteVersion` snapshot so users can undo back to any prior state.

## Branch 10: `feature/publish`
- **Server-Rendered Public Sites**: `/s/{slug}` renders pure Blade + Tailwind (`sites/public.blade.php`) with escaped output, SEO `<title>`/`<meta description>`/`og:*` tags, and theme palette switching (`indigo`, `emerald`, `amber`, `slate`). Draft sites return 404.

## Branch 11: `feature/tests-and-hardening`
- **Rate Limiting**: Applied `throttle:10,1` on full-site generation, `throttle:15,1` on section regeneration, and `throttle:20,1` on source additions and extraction retries.
- **Error Visibility**: Source fetch errors, blocked-source reasons, and AI extraction errors are surfaced inline on `businesses/show.blade.php` with one-click retry.

## Branch 12: `feature/docs` & Self-Audit

### Golden Rule & Edge-Case Verification
- **Never invent facts**: Enforced at extraction (`FactExtractor` rejects facts without a `snippet`), reconciliation (`FactReconciler` flags conflicts & missing info), generation (`SiteGenerator` only sends `confirmed` / `user_provided` facts), and post-generation (`PostGenerationValidator` scans phones, emails, URLs, prices, and years).
- **Several businesses with the same name**: `RunWebSearchJob` creates a `disambiguation` question; `FactSheetController` lets the user pick a candidate or "None of these".
- **Sources that disagree**: `FactReconciler` marks conflicting facts and opens a `conflict` question with source provenance; `SiteGenerator` blocks until resolved.
- **Social sites that block scraping**: `LinkFetcher` detects 401/403/429, login-wall redirects/text, and thin social responses, setting `fetch_status = blocked` and opening a `blocked_source` question.
- **Scanned/empty PDFs, huge files, unsupported types, broken links, timeouts**: `StoreBusinessRequest` validates MIME/extension and 10 MB limit; `FileParser` falls back to Gemini multimodal for scanned PDFs; `LinkFetcher` enforces `SsrfGuard`, timeouts, and byte limits without crashing.
- **AI invalid JSON & rate limits**: `GeminiClient` retries once with a repair prompt and maps 429/errors to readable `AiException` messages.
- **Re-running ingestion**: `FactExtractor` deduplicates identical `(business_id, source_id, key, value)` facts and `FactReconciler` re-runs conflict detection.

### What I Cut / What's Next
- **Local `.env` vs MySQL**: Local `.env` in this workspace came configured with `DB_CONNECTION=sqlite` and no `GEMINI_API_KEY` set; `.env.example` and `README.md` document MySQL and Gemini setup, and all 41 automated tests pass with mocked AI.
- **Live Gemini Smoke Test**: Not executed because `GEMINI_API_KEY` is not populated in the local `.env`. Once added, run `php artisan queue:work` and create a business to verify live REST calls.
- **Async Site Generation UI**: `GenerateSiteJob` exists for queued generation, while `SiteController::generate` runs synchronously for immediate feedback in the UI; switching to queued dispatch with polling is a one-line change for high-traffic production.
- **GitHub Remote**: Local Git repository was initialized on `main` with all 12 branches merged cleanly (`--no-ff`); no remote was configured in the workspace to push to.

## Bugfix: `fix/ingestion-pending-sources`
- **`INGESTION_MODE=sync` Default**: Defaulted `INGESTION_MODE` to `sync` so ingestion and extraction work out-of-the-box without a separate `queue:work` process; setting `INGESTION_MODE=queue` restores async queueing with a "Process now" fallback and >60s stale-queue warning banner.
- **Minimum Confirmed Facts Guard**: `GenerationGuard` enforces that generation never runs with pending sources or fewer than the minimum confirmed facts (`name`, `services`/`about`, and at least one contact method or `address`), and requires explicit user confirmation when any source is `partial`, `blocked`, or `failed`.

## Optimization & UI Polish: `feat/optimize-ui-and-images`
- **Batched Multimodal & Fact Extraction**: `FileParser::parseImageBatch()` downscales images to 768px JPEG and sends up to 6 per Gemini call, and `FactExtractor::extractFromBatch()` extracts facts across multiple sources in a single call with `[SOURCE #id]` tags—avoiding Gemini free-tier RPM/TPM limits while preserving per-source provenance.
