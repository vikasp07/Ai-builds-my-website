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
