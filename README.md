# AI Builds My Website

A fact-grounded Laravel application that turns a business owner's raw materials—business name + city, social links, Google Business listing, PDFs, price lists, and photos—into a verified, editable, ready-to-publish website.

## The Golden Rule
**Never invent facts.** Every factual claim on the generated website (phone, address, hours, prices, services, years in business, awards, reviews) must trace back to a stored `Source` with a supporting quote (`snippet`) or direct user confirmation. When a source is blocked, ambiguous, conflicting, or missing required information, the app asks the user instead of guessing.

## Architecture Overview

```
[Business Owner Intake]
   │  (Name + City, Links, Google Listing, PDFs, Images, CSV/TXT)
   ▼
[SourceRegistrar] ──► [Queued Ingestion Jobs]
   │                     ├─ LinkFetcher (SSRFGuard + HTTP + login-wall detection)
   │                     ├─ FileParser (smalot/pdfparser -> Gemini multimodal fallback, Vision OCR)
   │                     └─ RunWebSearchJob (SearchProvider / Gemini Google Search grounding)
   ▼
[ExtractFactsJob + FactExtractor]
   │  (Strict JSON schema + snippet provenance enforcement)
   ▼
[FactReconciler]
   │  ├─ Disambiguation (multiple search candidates)
   │  ├─ Conflict Detection (disagreeing sources -> Question)
   │  └─ Missing Info Detection (required fields -> Question)
   ▼
[Fact Sheet UI] ──(blocked if open disambiguation/conflict)──► [SiteGenerator]
                                                                  │  (Confirmed facts ONLY)
                                                                  ▼
                                                       [PostGenerationValidator]
                                                          │  (Scans phones, emails, URLs, prices, years)
                                                          ▼
                                                       [Site Editor & Versions] ──► [/s/{slug} Public Site]
```

## Fresh Machine Setup

1. **Install dependencies**
   ```bash
   composer install
   npm install && npm run build
   ```

2. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your MySQL credentials (`DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) and your Gemini key (`GEMINI_API_KEY`).

3. **How to get a free Gemini API key**
   1. Visit [Google AI Studio](https://aistudio.google.com/apikey).
   2. Sign in with a Google account and click **Create API key**.
   3. Copy the key into `GEMINI_API_KEY=` in your `.env` file (never commit `.env`).

4. **Run migrations & link public storage**
   ```bash
   php artisan migrate
   php artisan storage:link
   ```
   *(Optional)* Seed demo data (`demo@example.com` / `password`):
   ```bash
   php artisan db:seed
   ```

5. **Run the queue worker and dev server**
   In two terminals:
   ```bash
   php artisan queue:work
   ```
   ```bash
   php artisan serve
   ```

## Environment Variables (`.env.example`)
| Variable | Purpose | Default |
|---|---|---|
| `DB_CONNECTION` | Database driver (`mysql` or `sqlite`) | `mysql` |
| `QUEUE_CONNECTION` | Queue driver for ingestion/AI jobs | `database` |
| `AI_PROVIDER` | AI provider key | `gemini` |
| `GEMINI_API_KEY` | Google Gemini REST API key | *(empty)* |
| `GEMINI_MODEL` | Gemini model name | `gemini-2.5-flash` |
| `GEMINI_BASE_URL` | Gemini REST API base URL | `https://generativelanguage.googleapis.com/v1beta` |
| `GEMINI_TIMEOUT` | HTTP timeout (seconds) for Gemini calls | `60` |
| `SEARCH_PROVIDER` | `gemini_grounding` or `null` | `gemini_grounding` |
| `INGESTION_MAX_HTTP_BYTES` | Max HTTP response bytes when fetching links | `2097152` |
| `INGESTION_HTTP_TIMEOUT` | Link fetch timeout in seconds | `15` |
| `INGESTION_USER_AGENT` | User-Agent sent by `LinkFetcher` | `AIBuildsMyWebsiteBot/1.0` |

## Demo Steps
1. Register or log in (or seed and log in as `demo@example.com` / `password`).
2. Click **+ New Business**, enter a name and city, add a social link (e.g. Instagram), a website link, or upload a PDF/CSV/photo.
3. Watch background ingestion complete on the Business page; if a social link is login-walled, answer the **Blocked Source** prompt by pasting the bio.
4. Open **Fact Sheet & Questions** to resolve any disambiguation, conflict, or missing-info questions and confirm facts.
5. Click **Generate Website** to build sections strictly from confirmed facts (verified by `PostGenerationValidator`).
6. Edit sections inline, reorder, lock/hide, regenerate a single section with a custom instruction, or restore any prior version.
7. Click **Publish Website** and open `/s/{slug}` to view the live, SEO-tagged, responsive site.

## Running Tests
All automated tests mock `AiClient` and `SearchProvider` and run on SQLite `:memory:`:
```bash
php artisan test
```
