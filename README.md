# AI Builds My Website

A fact-grounded Laravel 13 application that turns a business owner's raw materials—business name + city, social links, Google Business listing, PDFs, CSV/TXT price lists, and photos—into a verified, editable, ready-to-publish website stored in MySQL.

## The Golden Rule
**Never invent facts.** Every factual claim on the generated website (phone, address, hours, prices, services, years in business, awards, reviews) must come from a stored `Source` with a supporting quote (`snippet`) or direct user confirmation. When a source is blocked, ambiguous, conflicting, or missing required information, the app asks the user instead of guessing.

## Architecture Diagram

```
[Business Owner Intake]
   │  (Name + City, Links, Google Listing, PDFs, Images, CSV/TXT, Notes)
   ▼
[SourceRegistrar] ──► [IngestionRunner (INGESTION_MODE=sync | queue)]
   │                     ├─ LinkFetcher (SSRFGuard + HTTP + login-wall detection)
   │                     ├─ FileParser (smalot/pdfparser -> Gemini OCR, GD-scaled Vision batch)
   │                     └─ RunWebSearchJob (SearchProvider / graceful paste-links fallback)
   ▼
[FactExtractor] (Strict JSON schema + snippet provenance + batch extraction)
   │
   ▼
[FactReconciler]
   ├─ Disambiguation (multiple businesses with same name)
   ├─ Conflict Detection (disagreeing sources -> Question)
   └─ Missing Info Detection (required fields -> Question)
   ▼
[Fact Sheet UI] ──(GenerationGuard blocks pending / unresolved / insufficient facts)──► [SiteGenerator]
                                                                                            │
                                                                                            ▼
                                                                                 [PostGenerationValidator]
                                                                                    │  (phones, emails, URLs, prices, years, hours, addresses)
                                                                                    ▼
                                                                                 [Site Editor & Versions] ──► [/s/{slug} Public Site]
```

## Fresh-Machine Setup (MySQL)

1. **Clone & install dependencies**
   ```bash
   composer install
   npm install && npm run build
   ```

2. **Create MySQL database**
   ```sql
   CREATE DATABASE ai_builds_website CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. **Configure `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and `GEMINI_API_KEY` in `.env`.

4. **How to get a free Gemini API key**
   1. Open [Google AI Studio](https://aistudio.google.com/apikey).
   2. Sign in with a Google account and click **Create API key**.
   3. Paste the key into `GEMINI_API_KEY=` in `.env` (never commit `.env`).

5. **Run migrations & link public storage**
   ```bash
   php artisan migrate
   php artisan storage:link
   ```

6. **Run the app**
   - **Default (`INGESTION_MODE=sync`)**: ingestion runs immediately on submit (no background worker needed):
     ```bash
     php artisan serve
     ```
   - **Queue mode (`INGESTION_MODE=queue`)**: run the database queue worker alongside `serve`:
     ```bash
     php artisan queue:work
     php artisan serve
     ```
     *(If the queue worker isn't running, the UI shows a warning after 60s and a **Process now** button.)*

## Environment Variables (`.env.example`)
| Variable | Purpose | Default |
|---|---|---|
| `APP_URL` | Base URL used for public `/s/{slug}` and OG links | `http://localhost:8000` |
| `DB_CONNECTION` | Database driver (`mysql` required for app) | `mysql` |
| `DB_HOST` / `DB_PORT` | MySQL host & port | `127.0.0.1` / `3306` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | MySQL database credentials | `ai_builds_website` / `root` / *(empty)* |
| `QUEUE_CONNECTION` | Queue driver (`database`) | `database` |
| `INGESTION_MODE` | `sync` (runs immediately) or `queue` (uses `queue:work`) | `sync` |
| `AI_PROVIDER` | AI client implementation | `gemini` |
| `GEMINI_API_KEY` | Google Gemini REST API key | *(empty)* |
| `GEMINI_MODEL` | Gemini model name | `gemini-2.5-flash` |
| `GEMINI_BASE_URL` | Gemini REST API base URL | `https://generativelanguage.googleapis.com/v1beta` |
| `GEMINI_TIMEOUT` | Gemini HTTP timeout (seconds) | `60` |
| `SEARCH_PROVIDER` | `gemini_grounding` or `null` | `gemini_grounding` |
| `INGESTION_MAX_HTTP_BYTES` | Max HTTP response bytes per fetched URL | `2097152` |
| `INGESTION_HTTP_TIMEOUT` | Link fetch timeout (seconds) | `15` |
| `INGESTION_USER_AGENT` | User-Agent header for `LinkFetcher` | `AIBuildsMyWebsiteBot/1.0` |

## Demo Walkthrough (`php artisan demo:seed`)

Seed two real-business demos for `demo@example.com` / `password`:
```bash
php artisan demo:seed
```
- **Feel The Beat Dance Academy (Panvel)**: demonstrates a blocked Instagram profile, YouTube metadata extraction, same-name disambiguation across Delhi/Ghaziabad/Ambala/Hyderabad/Panvel, Instagram handle conflict, and open missing questions for class timings & fees.
- **Jimmy Boy (Mumbai)**: demonstrates Fort vs Mahim outlet disambiguation, conflicting Fort phone numbers across Tripadvisor/Trip.com/Asklaila/LBB, conflicting Mahim addresses & hours across Zomato/Facebook/Yappe, pin code conflict (`400001` vs `400023`), June 2025 Fort dine-in suspension stale-data conflict, and the `Jimmy_Boy_Mahim_Menu.pdf` source.

Useful demo flags:
- `php artisan demo:seed --fresh-questions`: leaves Feel The Beat's disambiguation question **open** for live demo walkthroughs.
- `php artisan demo:seed --resolved`: pre-resolves Jimmy Boy's conflicts and creates a ready-to-edit draft site (`is_demo=true`, `noindex=true`).
- Note: local demo assets (if present on your machine) live in the sibling folder `../demo-assests/` (excluded from Git).

## How Edge Cases Are Handled
- **Several businesses with the same name**: `RunWebSearchJob` creates a `disambiguation` question; generation is blocked until the user picks a candidate or selects "None of these".
- **Conflicting sources**: `FactReconciler` marks disagreeing values as `conflict` and opens a `conflict` question showing each source & quote.
- **Blocked social sites**: `LinkFetcher` detects 401/403/429 and login-wall/follower-shell pages, sets `fetch_status = blocked`, and prompts the user via a `blocked_source` question to paste details manually.
- **Scanned/empty PDFs & images**: `FileParser` tries `smalot/pdfparser` first and falls back to Gemini multimodal OCR; images are downscaled via GD (768px JPEG) and analyzed in batches (`alt_text` never becomes a business fact unless `visible_text` exists).
- **AI failures / invalid JSON / search quota limits**: `GeminiClient` retries once with a JSON repair prompt, retries transient `502/503/504` responses, surfaces readable `429` messages with retry buttons, and `RunWebSearchJob` degrades gracefully with a prompt to paste links manually if Google Search grounding is unavailable.

## Make It Public (Exposing `/s/{slug}`)
1. Set `APP_URL` in `.env` to your public HTTPS URL (so Open Graph tags and published links match).
2. Expose your local Laravel server using **ngrok** or **Cloudflare Tunnel**:
   ```bash
   ngrok http 8000
   # or
   cloudflared tunnel --url http://localhost:8000
   ```
3. In the Site Editor, uncheck **Demo / unofficial sample banner** and **Prevent search indexing** only when publishing a real, owner-approved production site.

## Running Tests
Automated tests run cleanly against SQLite `:memory:` (configured in `phpunit.xml`) with mocked `AiClient` and `SearchProvider` so no API keys or network calls are required:
```bash
php artisan test
```

## Project Structure
- `app/Contracts/` — `AiClient`, `SearchProvider`
- `app/Services/` — `SourceRegistrar`, `Ingestion/` (`SsrfGuard`, `LinkFetcher`, `FileParser`, `IngestionRunner`), `Facts/` (`FactExtractor`, `FactReconciler`), `Generation/` (`GenerationGuard`, `SiteGenerator`, `PostGenerationValidator`)
- `app/Jobs/` — `IngestSourceJob`, `RunWebSearchJob`, `ExtractFactsJob`, `GenerateSiteJob`
- `app/Http/Controllers/` — `AuthController`, `DashboardController`, `BusinessController`, `FactSheetController`, `SiteController`, `PublicSiteController`
- `resources/views/` — Blade + Tailwind v4 + Alpine.js UI & responsive `/s/{slug}` public template
- `submission/` — Demo video script, email draft, and final checklist

## Limitations
- `.xlsx` spreadsheets are not parsed (PHP `ext-zip` is unavailable; `.csv`, `.txt`, and `.pdf` price lists are supported).
- Social sites behind login walls only yield public metadata or prompt the user to paste details manually.
- Google Search grounding depends on Gemini API plan quota (`SEARCH_PROVIDER=null` disables it cleanly).
