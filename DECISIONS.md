# Architectural Decisions

## Branch 1: `feature/project-scaffold`
- **Laravel 13 + Custom Auth Controllers**: The existing fresh project in `Ai_build` is Laravel 13.45 on PHP 8.3. Rather than pulling in legacy Breeze scaffolding, implemented lightweight session-based auth (`AuthController`, `DashboardController`, Blade views) with full test coverage (`AuthTest`).
- **Tailwind CSS v4 + Alpine.js**: Built with Vite (`@tailwindcss/vite` + `alpinejs`) so interactive UI (Fact Sheet, inline editor, polling) stays simple without an SPA framework.
- **Database & AI Defaults**: `.env.example` documents MySQL + `QUEUE_CONNECTION=database` + Gemini REST config (`GEMINI_API_KEY`, `GEMINI_MODEL`). Local `.env` remains untracked and gitignored.
