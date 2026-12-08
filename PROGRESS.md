# Build Progress

## Branch 1: `feature/project-scaffold`
- **Done**: Verified `.env` is gitignored, initialized Git on `main`, created `feature/project-scaffold`, configured `.env.example` with DB/Queue/Gemini/Search/Ingestion variables, added session auth (`AuthController`, `DashboardController`), base Blade layout (`layouts/app.blade.php`), auth/welcome/dashboard views, Alpine.js + Tailwind v4 setup, `README.md` skeleton, and `DECISIONS.md`.
- **Tested**: `AuthTest` (guest redirect, registration, login, logout) + Vite production build.
- **Known issues**: Local `.env` currently uses SQLite and does not yet have `GEMINI_API_KEY` set (not needed until live smoke test; automated tests use mocked AI).

## Branch 2: `feature/data-model`
- **Done**: Created 7 migrations (`businesses`, `sources`, `facts`, `questions`, `sites`, `site_sections`, `site_versions`), 7 Eloquent models with relationships/casts/constants, factories for all 7 models, and `DatabaseSeeder` demo data.
- **Tested**: `DataModelTest` (relationships, JSON casts, `DatabaseSeeder`) and `php artisan migrate`.
- **Known issues**: None.

## Branch 3: `feature/intake-form`
- **Done**: Built `StoreBusinessRequest`, `AddSourcesRequest`, `SourceRegistrar`, `BusinessController`, updated `DashboardController`, added `businesses/create.blade.php` (Alpine dynamic links + file uploads) and `businesses/show.blade.php` (sources list + add more sources).
- **Tested**: `IntakeFormTest` (multi-source intake, file storage with random names, invalid MIME/URL rejection, authorization check).
- **Known issues**: None.

## Branch 4: `feature/ai-client-and-search`
- **Done**: Added `config/ai.php`, `AiClient` & `SearchProvider` contracts, `GeminiClient` (structured JSON + 1 repair retry + rate-limit error handling + multimodal inline attachments), `GeminiGroundingSearchProvider`, `NullSearchProvider`, `SearchResult` DTO, `AiException`, and service bindings.
- **Tested**: `AiClientAndSearchTest` (6 tests with `Http::fake()` covering structured JSON, repair retry, double-failure exception, 429 rate limit, grounding search, and null search).
- **Known issues**: None.

## Branch 5: `feature/ingestion-pipeline`
- **Done**: Installed `smalot/pdfparser`, built `SsrfGuard`, `LinkFetcher`, `FileParser`, `IngestSourceJob`, `RunWebSearchJob`, status polling endpoint (`/businesses/{business}/status`), and Alpine polling banner in `businesses/show.blade.php`.
- **Tested**: `IngestionPipelineTest` (SSRF guard, blocked social link -> `blocked_source` question, scanned PDF fallback + image OCR, multi-candidate web search -> `disambiguation` question).
- **Known issues**: None.

## Branch 6: `feature/fact-extraction`
- **Done**: Built `FactExtractor` (strict JSON schema + snippet enforcement + deduplication), `ExtractFactsJob` (with graceful `extraction_error` recording), wired extraction dispatch into `BusinessController`, `IngestSourceJob`, and `RunWebSearchJob`, and added retry extraction endpoint.
- **Tested**: `FactExtractionTest` (snippet provenance enforcement, deduplication on re-run, readable AI rate-limit error handling).
- **Known issues**: None.

## Branch 7: `feature/disambiguation-and-conflicts`
- **Done**: Built `FactReconciler` (conflict detection, missing-info detection, auto-resolution), `FactSheetController` (disambiguation candidate picking, conflict resolution with keep-both/custom value, blocked-source manual paste, manual fact creation/confirm/reject), and `businesses/facts.blade.php` Fact Sheet UI.
- **Tested**: `DisambiguationAndConflictsTest` (conflict detection + resolution, missing-info detection, disambiguation candidate picking, blocked-source manual paste).
- **Known issues**: None.

## Branch 8: `feature/site-generation`
- **Done**: Built `PostGenerationValidator`, `ValidationResult`, `SiteGenerator`, `GenerateSiteJob`, `SiteController@generate` (rate-limited), and wired "Generate Website" into `businesses/facts.blade.php`.
- **Tested**: `SiteGenerationTest` (validator catches hallucinated phone/email/price/year, blocking questions prevent generation, only confirmed facts sent to AI, site + sections + version created).
- **Known issues**: None.

## Branch 9: `feature/editor-and-regenerate`
- **Done**: Added `SiteGenerator::regenerateSection()` (respecting `locked` + optional user instruction + post-generation validation), `SiteController` editor/update/move/regenerate/restore endpoints, `sites/edit.blade.php` UI with version history.
- **Tested**: `EditorAndRegenerateTest` (inline edit + version creation, locked section guard, unlocked section regenerate with instruction, version restore).
- **Known issues**: None.

## Branch 10: `feature/publish`
- **Done**: Added `PublicSiteController` (`/s/{slug}`), `SiteController::updateSettings`/`publish`/`unpublish`, `sites/public.blade.php` (SEO, OG tags, theme palettes, gallery support), and settings/publish controls in `sites/edit.blade.php`.
- **Tested**: `PublishSiteTest` (draft 404, publish 200 with SEO/visible sections, unpublish 404, slug & palette updates).
- **Known issues**: None.

## Branch 11: `feature/tests-and-hardening`
- **Done**: Surfaced source fetch/extraction errors with Retry Extraction button in `businesses/show.blade.php`, added rate limiting on source/extraction endpoints, rebuilt Vite assets, and added `HardeningAndEdgeCasesTest`.
- **Tested**: `HardeningAndEdgeCasesTest` (XSS escaping, re-ingestion conflict detection, extraction error UI + retry dispatch, 429 rate-limit enforcement).
- **Known issues**: None.

## Branch 12: `feature/docs`
- **Done**: Wrote final `README.md` (architecture diagram, fresh-machine setup, Gemini key guide, env table, demo steps), completed self-audit and "What I cut / what's next" in `DECISIONS.md`.
- **Tested**: Full suite (`41` tests, `154` assertions passing) + `npm run build` + `git status` secret check.
- **Known issues**: Local `.env` has no `GEMINI_API_KEY` set, so live Gemini API smoke test was not run.

## Bugfix Branch: `fix/ingestion-pending-sources`
- **Root Cause**: Local `.env` had `QUEUE_CONNECTION=database` without a running `php artisan queue:work` daemon—9 jobs (`IngestSourceJob`, `RunWebSearchJob`, `ExtractFactsJob`) sat in the `jobs` table (`failed_jobs=0`). Additionally, `youtube.com` was missing from `SourceRegistrar::classifyUrl()` (falling back to `user_input`), Instagram's public shell passed the thin-text threshold as `ok` instead of `blocked`, `IngestSourceJob` lacked a top-level `Throwable` guard, and `SiteGenerator` did not block generation on pending sources or insufficient confirmed facts.
- **Done**:
  - Added `INGESTION_MODE=sync|queue` (default `sync`) in `config/ai.php` & `.env.example`, `IngestionRunner`, "Process now" button (`POST /businesses/{business}/process`), and a >60s pending queue warning banner in `businesses/show.blade.php`.
  - Updated `SourceRegistrar::classifyUrl()` (`youtube.com`/`youtu.be` -> `social_link`, non-social URLs -> `web_link`), `LinkFetcher` (Instagram login-wall/shell detection -> `blocked`), `IngestSourceJob` (`Throwable` guard -> `failed`), and `FileParser` (image failure -> `failed` with reason).
  - Added `GenerationGuard` blocking generation when sources are `pending`, blocking questions are open, or minimum confirmed facts (`name`, `services`/`about`, contact/address) are missing, plus partial-source confirmation on the Fact Sheet.
  - Added selectable `image_ids` for `hero` and `gallery` in `SiteController` / `sites/edit.blade.php` / `sites/public.blade.php`.
- **Tested**: Full suite (`47` tests, `193` assertions passing), `npm run build`, and live smoke check on `instagram.com/feel_the_beatofficial/` (`social_link`, `blocked`) and `youtube.com/@aniketgaikwadofficial8336` (`social_link`, `ok`).
- **Known issues**: None.

## Optimization & UI Polish: `feat/optimize-ui-and-images`
- **Done**:
  - Fixed `public/storage` Windows junction via `php artisan storage:link` so uploaded images serve cleanly at `/storage/...`.
  - Added GD image downscaling (max 768px, JPEG 75%) and batched image vision (`FileParser::parseImageBatch`) + batched fact extraction (`FactExtractor::extractFromBatch`) in `IngestionRunner`, cutting Gemini API calls by ~75% and reducing token usage.
  - Upgraded App UI (`layouts/app.blade.php`, `welcome.blade.php`, `dashboard.blade.php`, `businesses/show.blade.php` with Uploaded Photos gallery) and Generated Public Site UI (`sites/public.blade.php` with palette-matched hero gradients, sticky navbar, alternating sections, cards, and responsive photo gallery).
- **Tested**: `48` tests (`199` assertions) passing, including batched image + fact extraction test, and `npm run build`.
- **Known issues**: None.

## UI Overhaul: `feat/ui-polish`
- **Done**:
  - Added `<x-workflow-steps>` 4-step interactive navigation bar across Sources, Fact Sheet, Site Editor, and Live Website.
  - Upgraded Dashboard (KPI metric cards, monogram avatars, status pills, live URL badges, quick links), Intake form (interactive Alpine file & photo preview thumbnails), Fact Sheet (filterable fact status tabs + polished question cards), and Auth views.
  - Upgraded Generated Public Website (`sites/public.blade.php`) with 6 theme palettes (`indigo`, `emerald`, `amber`, `teal`, `rose`, `slate`), mobile hamburger menu, radial hero accents, section-specific layouts (`hero`, `services`/`pricing` cards, `testimonials` quote cards, `contact`/`hours` feature boxes, `gallery` with Alpine lightbox modal), and `[x-cloak]` styling.
- **Tested**: `48` tests (`199` assertions) passing and `npm run build` clean.
- **Known issues**: None.

## Final Polish & Submission: `feature/final-polish-and-submission`
- **Done**:
  - Verified clean git history & working tree (zero secrets, `.env` untracked, `.gitignore` updated, scratch scripts deleted).
  - Added per-site `is_demo` and `noindex` flags + editor toggles + sample banner & robots meta tag (`DemoModeTest`).
  - Built `php artisan demo:seed` (`DemoBusinessesSeeder`, `--fresh-questions`, `--resolved`) for Feel The Beat Dance Academy (Panvel) and Jimmy Boy (Mumbai, including live download/parse of `Jimmy_Boy_Mahim_Menu.pdf`).
  - Ran live Gemini smoke test: `gemini-2.5-flash` extraction succeeded (5/5 facts with snippets); discovered Google Search grounding returned HTTP 429 (`RESOURCE_EXHAUSTED`) on the key and transient 503s on `gemini-2.5-flash`, so added 502/503/504 retry in `GeminiClient` and graceful `STATUS_PARTIAL` paste-links fallback in `RunWebSearchJob`.
  - Upgraded `PostGenerationValidator` to catch invented hours & addresses/pin codes, added `GoldenRuleAuditTest`, generated valid `public/favicon.ico`, wrote final `README.md`, `DECISIONS.md`, `submission/` kit, and `MANUAL_STEPS.md`.
- **Known issues**: `.xlsx` support cut because `ext-zip` is disabled in local PHP 8.3 (documented in `DECISIONS.md`).
