# Build Progress

## Branch 1: `feature/project-scaffold`
- **Done**: Verified `.env` is gitignored, initialized Git on `main`, created `feature/project-scaffold`, configured `.env.example` with DB/Queue/Gemini/Search/Ingestion variables, added session auth (`AuthController`, `DashboardController`), base Blade layout (`layouts/app.blade.php`), auth/welcome/dashboard views, Alpine.js + Tailwind v4 setup, `README.md` skeleton, and `DECISIONS.md`.
- **Tested**: `AuthTest` (guest redirect, registration, login, logout) + Vite production build.
- **Known issues**: Local `.env` currently uses SQLite and does not yet have `GEMINI_API_KEY` set (not needed until live smoke test; automated tests use mocked AI).
