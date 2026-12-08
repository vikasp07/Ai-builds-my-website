# 5-Minute Demo Video Script

## Pre-Recording Setup
Run these commands in the repo root before hitting Record:
```bash
php artisan migrate:fresh
php artisan demo:seed --fresh-questions
php artisan serve
```
Log in at `http://127.0.0.1:8000/login` with `demo@example.com` / `password`.

---

## [0:00 – 0:30] Intro & The Golden Rule
- **Screen**: Dashboard (`http://127.0.0.1:8000/dashboard`).
- **Say**: "Hi, this is *AI Builds My Website*, built with Laravel 13, MySQL, Tailwind CSS, Alpine.js, and Google Gemini. Its core rule is **Never Invent Facts**—every phone number, address, hour, or price on a generated website must come from a stored source with a supporting quote, or from a direct answer by the business owner."

## [0:30 – 2:30] Demo 1: Feel The Beat Dance Academy (Panvel)
- **0:30 – 0:55 (Intake & Blocked Social Link)**:
  - Click **Feel The Beat Dance Academy** → **Sources**.
  - Point out the sources: Instagram (`blocked` due to login wall), YouTube (`ok`, `social_link`), and web snippet.
  - Also briefly click **+ New Business** to show the intake form (name, city, links, PDF/CSV/image upload with previews, owner notes).
- **0:55 – 1:30 (Disambiguation & Fact Sheet)**:
  - Click **Fact Sheet & Questions** in the 4-step bar.
  - Show the open **Disambiguation** question listing 5 different "Feel The Beat" businesses (Delhi, Ghaziabad, Ambala, Hyderabad, Panvel). Select **Panvel Khanda Colony Sec-08** and click **Save Answer**.
  - Point out the **Instagram Handle Conflict** (`@feel_the_beatofficial` vs `@aniket_feelthebeat` vs `Aniket.Gaikwad.399`), pick `@feel_the_beatofficial`, and click **Save Answer**.
  - Point out the **Missing Info** questions for *class timings* and *fees*—explain that the app leaves them blank and asks instead of inventing hours or prices.
- **1:30 – 2:10 (Generate, Edit, Regenerate with Instruction)**:
  - Confirm partial sources checkbox and click **Generate Website** (or open **Site Editor**).
  - Edit a section's heading/body inline and click **Save Section** (creates a `SiteVersion` snapshot).
  - Type `"make it more formal"` in the **about** section's instruction box and click **Regenerate This Section**.
  - Show **Version History & Undo** on the right rail.
- **2:10 – 2:30 (Publish & Demo Banner)**:
  - Click **Publish Website** and click **View Live Site**.
  - Point out `/s/feel-the-beat-dance-academy-panvel`, the **Demo / unofficial sample site** banner, SEO/`noindex` meta tags, and mobile responsiveness.

## [2:30 – 4:30] Demo 2: Jimmy Boy (Mumbai)
- **2:30 – 3:20 (Outlet Disambiguation & Conflicting Sources)**:
  - Return to Dashboard → **Jimmy Boy** → **Fact Sheet & Questions**.
  - Show the **Disambiguation** between Fort and Mahim outlets.
  - Show the **5 conflicting phone numbers** (Tripadvisor, Trip.com, Asklaila, LBB, Mahim FB/Zomato/Yappe), **conflicting Mahim addresses & hours**, **Fort pin code conflict (`400001` vs `400023`)**, and the **June 2025 Fort dine-in suspension stale-data conflict**—each with its exact source and snippet!
  - Show the **Menu PDF** source (`Jimmy_Boy_Mahim_Menu.pdf`) in **Sources**.
- **3:20 – 4:00 (Quickly Switch to Pre-Resolved State & Post-Generation Validator)**:
  - In terminal, run:
    ```bash
    php artisan demo:seed --resolved
    ```
  - Refresh **Jimmy Boy** → **Fact Sheet** → click **Generate Website**.
  - Explain how `PostGenerationValidator` scans generated sections for any unverified phone, email, URL, price, year, hours, or address/pin code and flags or repairs any claim not in confirmed facts.
- **4:00 – 4:30 (Publish Jimmy Boy)**:
  - Click **Publish Website** and open `/s/jimmy-boy-mumbai` to show the second published responsive site with the Amber Warmth theme.

## [4:30 – 5:00] MySQL Tables, Tests & What Was Cut
- **Screen**: Terminal.
- **Run**:
  ```bash
  php artisan test
  ```
- **Say**: "All 7 MySQL tables (`businesses`, `sources`, `facts`, `questions`, `sites`, `site_sections`, `site_versions`) store full provenance and version history. All 55+ automated tests pass with mocked AI and cover conflict detection, blocked social sources, Golden Rule validation, and publish/unpublish. Tradeoffs and next steps—like `.xlsx` parsing requiring `ext-zip` and credentialed social scraping—are documented honestly in `DECISIONS.md`. Thank you!"
