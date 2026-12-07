# AI Builds My Website

A fact-grounded Laravel application that turns a business owner's raw materials (business name + city, social links, Google Business listing, PDFs, price lists, photos) into a verified, editable, ready-to-publish website.

## Core Principle
**Never invent facts.** Every factual claim (phone, address, hours, prices, services, etc.) must come from a stored source with provenance. Ambiguous, conflicting, blocked, or missing details prompt the user directly.

## Tech Stack
- Laravel 13, PHP 8.3+, MySQL (SQLite supported for quick local/test runs)
- Blade + Tailwind CSS v4 + Alpine.js
- Google Gemini REST API (behind `AiClient` interface)
- Database queue driver for asynchronous ingestion & AI jobs

## Quick Setup (Skeleton)
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install && npm run build
php artisan queue:work
php artisan serve
```

> Detailed setup, architecture diagram, Gemini API key instructions, and demo steps will be finalized in `feature/docs`.
