<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Models\Site;
use App\Models\SiteSection;
use App\Models\SiteVersion;
use App\Models\Source;
use App\Models\User;
use App\Services\Ingestion\FileParser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DemoBusinessesSeeder extends Seeder
{
    public bool $freshQuestions = false;

    public bool $resolved = false;

    public function run(bool $freshQuestions = false, bool $resolved = false): void
    {
        $this->freshQuestions = $freshQuestions;
        $this->resolved = $resolved;

        $user = User::firstOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Business Owner', 'password' => 'password'],
        );

        // Remove existing demo records for idempotency across flag runs.
        $user->businesses()
            ->whereIn('name', ['Feel The Beat Dance Academy', 'Jimmy Boy'])
            ->each(fn (Business $b) => $b->delete());

        $this->seedFeelTheBeat($user);
        $this->seedJimmyBoy($user);
    }

    private function seedFeelTheBeat(User $user): void
    {
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Feel The Beat Dance Academy',
            'city' => 'Panvel',
            'status' => $this->freshQuestions ? Business::STATUS_DISAMBIGUATION : Business::STATUS_READY,
        ]);

        $igSource = $business->sources()->create([
            'type' => Source::TYPE_SOCIAL_LINK,
            'url' => 'https://www.instagram.com/feel_the_beatofficial/',
            'fetch_status' => Source::STATUS_BLOCKED,
            'raw_text' => null,
            'meta' => ['reason' => 'Instagram page is login-walled; public search snippet captured separately.'],
            'fetched_at' => now(),
        ]);

        $igSnippetSource = $business->sources()->create([
            'type' => Source::TYPE_WEB_SEARCH,
            'url' => 'https://www.instagram.com/feel_the_beatofficial/',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Feel The Beat Dance Academy (@feel_the_beatofficial). Founder @aniket_feelthebeat. Annual day event venue: Panvel Khanda Colony Sec-08. Contact no: 9768543439. "100% Stage Opportunity".',
            'meta' => ['label' => 'Instagram public search snippet'],
            'fetched_at' => now(),
        ]);

        $ytSource = $business->sources()->create([
            'type' => Source::TYPE_SOCIAL_LINK,
            'url' => 'https://www.youtube.com/@aniketgaikwadofficial8336',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Aniket Gaikwad is a dance choreographer posting videos of his dance school Feel The Beat Dance Academy. Personal handle Aniket.Gaikwad.399 on YouTube/Facebook.',
            'meta' => ['label' => 'YouTube channel public metadata'],
            'fetched_at' => now(),
        ]);

        $facts = collect([
            [
                'source_id' => $igSnippetSource->id,
                'key' => 'name',
                'value' => ['value' => 'Feel The Beat Dance Academy'],
                'snippet' => 'Feel The Beat Dance Academy (@feel_the_beatofficial).',
                'status' => Fact::STATUS_CONFIRMED,
            ],
            [
                'source_id' => $igSnippetSource->id,
                'key' => 'city',
                'value' => ['value' => 'Panvel'],
                'snippet' => 'Annual day event venue: Panvel Khanda Colony Sec-08.',
                'status' => Fact::STATUS_CONFIRMED,
            ],
            [
                'source_id' => $ytSource->id,
                'key' => 'founder',
                'value' => ['value' => 'Aniket Gaikwad'],
                'snippet' => 'Aniket Gaikwad is a dance choreographer posting videos of his dance school Feel The Beat Dance Academy.',
                'status' => Fact::STATUS_CONFIRMED,
            ],
            [
                'source_id' => $igSnippetSource->id,
                'key' => 'phone',
                'value' => ['value' => '9768543439'],
                'snippet' => 'Contact no: 9768543439.',
                'status' => Fact::STATUS_CONFIRMED,
            ],
            [
                'source_id' => $igSnippetSource->id,
                'key' => 'address',
                'value' => ['value' => 'Panvel Khanda Colony Sec-08 (Annual day event venue / location hint)'],
                'snippet' => 'Annual day event venue: Panvel Khanda Colony Sec-08.',
                'status' => Fact::STATUS_CONFIRMED,
            ],
            [
                'source_id' => $ytSource->id,
                'key' => 'services',
                'value' => ['value' => 'Dance academy / dance classes'],
                'snippet' => 'Aniket Gaikwad is a dance choreographer posting videos of his dance school Feel The Beat Dance Academy.',
                'status' => Fact::STATUS_CONFIRMED,
            ],
            [
                'source_id' => $igSnippetSource->id,
                'key' => 'about',
                'value' => ['value' => '100% Stage Opportunity'],
                'snippet' => '"100% Stage Opportunity".',
                'status' => Fact::STATUS_CONFIRMED,
            ],
        ])->map(fn (array $row) => $business->facts()->create([
            'source_id' => $row['source_id'],
            'key' => $row['key'],
            'value' => $row['value'],
            'snippet' => $row['snippet'],
            'confidence' => 0.95,
            'status' => $row['status'],
        ]));

        // Instagram handle conflict facts & question
        $h1 = $business->facts()->create([
            'source_id' => $igSnippetSource->id,
            'key' => 'social_instagram',
            'value' => ['value' => '@feel_the_beatofficial'],
            'snippet' => 'Feel The Beat Dance Academy (@feel_the_beatofficial).',
            'confidence' => 0.95,
            'status' => $this->resolved ? Fact::STATUS_CONFIRMED : Fact::STATUS_CONFLICT,
        ]);
        $h2 = $business->facts()->create([
            'source_id' => $igSnippetSource->id,
            'key' => 'social_instagram',
            'value' => ['value' => '@aniket_feelthebeat'],
            'snippet' => 'Founder @aniket_feelthebeat.',
            'confidence' => 0.85,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);
        $h3 = $business->facts()->create([
            'source_id' => $ytSource->id,
            'key' => 'social_instagram',
            'value' => ['value' => 'Aniket.Gaikwad.399'],
            'snippet' => 'Personal handle Aniket.Gaikwad.399 on YouTube/Facebook.',
            'confidence' => 0.80,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);

        // Disambiguation question across multiple cities with the same name
        $business->questions()->create([
            'type' => Question::TYPE_DISAMBIGUATION,
            'status' => $this->freshQuestions ? Question::STATUS_OPEN : Question::STATUS_ANSWERED,
            'payload' => [
                'prompt' => 'Multiple businesses named "Feel The Beat" were found online. Which one is yours?',
                'candidates' => [
                    ['name' => 'Feel The Beat Dance Academy', 'address' => 'Shop A1/51 Aya Nagar, near Main Market Phase 5, Arjan Garh, Delhi', 'url' => null, 'snippet' => 'Delhi listing'],
                    ['name' => 'Feel The Beat Dance Academy', 'address' => 'DLF Dilshad Extension 2, Ghaziabad', 'url' => null, 'snippet' => 'Ghaziabad listing'],
                    ['name' => 'Feel The Beat Dance Academy', 'address' => 'Urban Estate Sector 9, Ambala', 'url' => null, 'snippet' => 'Ambala listing'],
                    ['name' => 'Feel The Beat', 'address' => 'Hyderabad', 'url' => null, 'snippet' => 'Wedding choreography listing'],
                    ['name' => 'Feel The Beat Dance Academy', 'address' => 'Panvel Khanda Colony Sec-08, Panvel', 'url' => 'https://www.instagram.com/feel_the_beatofficial/', 'snippet' => 'Founder @aniket_feelthebeat, Contact 9768543439'],
                ],
            ],
            'answer' => $this->freshQuestions ? null : ['choice' => '4'],
        ]);

        // Handle conflict question
        $business->questions()->create([
            'type' => Question::TYPE_CONFLICT,
            'status' => $this->resolved ? Question::STATUS_ANSWERED : Question::STATUS_OPEN,
            'payload' => [
                'key' => 'social_instagram',
                'prompt' => 'Multiple Instagram/social handles appeared for Feel The Beat Dance Academy. Confirm which is the official academy handle.',
                'options' => [
                    ['fact_id' => $h1->id, 'value' => '@feel_the_beatofficial', 'snippet' => 'Academy Instagram account', 'source_label' => 'Instagram snippet'],
                    ['fact_id' => $h2->id, 'value' => '@aniket_feelthebeat', 'snippet' => 'Founder handle', 'source_label' => 'Instagram snippet'],
                    ['fact_id' => $h3->id, 'value' => 'Aniket.Gaikwad.399', 'snippet' => 'Personal YouTube/Facebook handle', 'source_label' => 'YouTube channel'],
                ],
            ],
            'answer' => $this->resolved ? ['resolution' => 'fact:'.$h1->id] : null,
        ]);

        // Blocked source question for Instagram login wall
        $business->questions()->create([
            'type' => Question::TYPE_BLOCKED_SOURCE,
            'status' => $this->resolved ? Question::STATUS_ANSWERED : Question::STATUS_OPEN,
            'payload' => [
                'source_id' => $igSource->id,
                'source_type' => Source::TYPE_SOCIAL_LINK,
                'url' => $igSource->url,
                'reason' => 'Instagram blocked automated scraping (login wall).',
                'prompt' => 'Instagram could not be read directly. Paste any additional bio details, class schedule, or fees.',
            ],
            'answer' => $this->resolved ? ['skipped' => true] : null,
        ]);

        // Missing questions (never invent timings or fees!)
        $business->questions()->create([
            'type' => Question::TYPE_MISSING,
            'status' => Question::STATUS_OPEN,
            'payload' => [
                'key' => 'hours',
                'prompt' => 'What are your class timings? (Not found online — left blank rather than guessed.)',
            ],
        ]);
        $business->questions()->create([
            'type' => Question::TYPE_MISSING,
            'status' => Question::STATUS_OPEN,
            'payload' => [
                'key' => 'prices',
                'prompt' => 'What are your class fees / pricing? (Not found online — left blank rather than guessed.)',
            ],
        ]);

        // Create a draft site grounded strictly in verified facts
        $site = Site::create([
            'business_id' => $business->id,
            'slug' => 'feel-the-beat-dance-academy-panvel',
            'status' => Site::STATUS_DRAFT,
            'theme' => ['palette' => 'indigo'],
            'is_demo' => false,
            'noindex' => true,
        ]);

        $factIds = $facts->pluck('id')->all();
        SiteSection::create([
            'site_id' => $site->id,
            'type' => 'hero',
            'content' => [
                'heading' => 'Feel The Beat Dance Academy',
                'subheading' => 'Dance classes in Panvel — "100% Stage Opportunity"',
                'body' => 'Led by choreographer Aniket Gaikwad.',
                'items' => [],
                'cta_text' => 'Call 9768543439',
            ],
            'fact_ids' => $factIds,
            'position' => 1,
        ]);
        SiteSection::create([
            'site_id' => $site->id,
            'type' => 'about',
            'content' => [
                'heading' => 'About Feel The Beat Dance Academy',
                'subheading' => 'Panvel Khanda Colony Sec-08',
                'body' => 'Aniket Gaikwad is a dance choreographer sharing videos and training at Feel The Beat Dance Academy in Panvel, offering "100% Stage Opportunity".',
                'items' => [],
                'cta_text' => '',
            ],
            'fact_ids' => $factIds,
            'position' => 2,
        ]);
        SiteSection::create([
            'site_id' => $site->id,
            'type' => 'contact',
            'content' => [
                'heading' => 'Contact & Location',
                'subheading' => 'Panvel',
                'body' => 'Reach us directly for batch details.',
                'items' => [
                    'Phone: 9768543439',
                    'Location hint: Panvel Khanda Colony Sec-08',
                    'YouTube: https://www.youtube.com/@aniketgaikwadofficial8336',
                ],
                'cta_text' => '',
            ],
            'fact_ids' => $factIds,
            'position' => 3,
        ]);

        $site->load('sections');
        $site->versions()->create([
            'snapshot' => ['sections' => $site->sections->toArray()],
            'reason' => 'Initial seed',
        ]);
    }

    private function seedJimmyBoy(User $user): void
    {
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Jimmy Boy',
            'city' => 'Mumbai',
            'status' => $this->resolved ? Business::STATUS_READY : Business::STATUS_REVIEW,
        ]);

        // Sources
        $tripadvisor = $business->sources()->create([
            'type' => Source::TYPE_WEB_SEARCH,
            'url' => 'https://www.tripadvisor.in/',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Jimmy Boy Fort phone: +91 77382 00037. Parsi/Irani cafe and bakery.',
            'meta' => ['label' => 'Tripadvisor listing'],
            'fetched_at' => now(),
        ]);
        $tripcom = $business->sources()->create([
            'type' => Source::TYPE_WEB_SEARCH,
            'url' => 'https://www.trip.com/',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Jimmy Boy Fort phone: +91 22 2270 0880. Pin code 400001.',
            'meta' => ['label' => 'Trip.com listing'],
            'fetched_at' => now(),
        ]);
        $asklaila = $business->sources()->create([
            'type' => Source::TYPE_WEB_SEARCH,
            'url' => 'https://www.asklaila.com/',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Jimmy Boy Fort phone: 02222700880 and 02222662503. 11 Vikas Building, Bank Street, off Horniman Circle, Fort, Mumbai 400023.',
            'meta' => ['label' => 'Asklaila listing'],
            'fetched_at' => now(),
        ]);
        $lbb = $business->sources()->create([
            'type' => Source::TYPE_WEB_SEARCH,
            'url' => 'https://lbb.in/',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Jimmy Boy Fort phone: +91 70688 91891. Open until 11 PM.',
            'meta' => ['label' => 'LBB / dining listing'],
            'fetched_at' => now(),
        ]);
        $fbMahim = $business->sources()->create([
            'type' => Source::TYPE_SOCIAL_LINK,
            'url' => 'https://www.facebook.com/jimmyboymahim/',
            'fetch_status' => Source::STATUS_PARTIAL,
            'raw_text' => 'Jimmy Boy Mahim: Bristol Bakery, Pitamber Lane, Mahim West. Phone: +91 86554 88110.',
            'meta' => ['label' => 'Facebook page (partial)', 'reason' => 'Facebook limits full scraping; partial public details saved.'],
            'fetched_at' => now(),
        ]);
        $igSource = $business->sources()->create([
            'type' => Source::TYPE_SOCIAL_LINK,
            'url' => 'https://www.instagram.com/jimmyboymumbai/',
            'fetch_status' => Source::STATUS_BLOCKED,
            'raw_text' => null,
            'meta' => ['reason' => 'Instagram blocked automated scraping (login wall).'],
            'fetched_at' => now(),
        ]);
        $zomato = $business->sources()->create([
            'type' => Source::TYPE_WEB_SEARCH,
            'url' => 'https://www.zomato.com/',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Jimmy Boy Mahim: 3/B, Hiren Industrial Estate, Mogul Lane, Mahim. Hours: 10am to 9pm. Phone: +91 86554 88110.',
            'meta' => ['label' => 'Zomato listing'],
            'fetched_at' => now(),
        ]);
        $yappe = $business->sources()->create([
            'type' => Source::TYPE_WEB_SEARCH,
            'url' => 'https://yappe.in/',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Jimmy Boy Mahim: Near Johnson House, Pitamber Lane, Mahim West, Bhagoji Keer Rd, New Dinkar Co Operative Housing Society, Mumbai 400016. Hours: 8am to 9pm. Phone: +91 86554 88110.',
            'meta' => ['label' => 'Yappe listing'],
            'fetched_at' => now(),
        ]);
        $news = $business->sources()->create([
            'type' => Source::TYPE_WEB_SEARCH,
            'url' => 'https://news.example.invalid/jimmy-boy-fort-june-2025',
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'News reports (June 2025): The Fort outlet suspended dine-in due to structural safety concerns (building evacuation notice), while the Mahim kitchen serves delivery.',
            'meta' => ['label' => 'June 2025 news report'],
            'fetched_at' => now(),
        ]);

        // Attempt downloading menu PDF (never fail seed if offline/blocked).
        $pdfUrl = 'https://jimmyboy.in/Jimmy_Boy_Mahim_Menu.pdf';
        $this->seedJimmyBoyMenuPdf($business, $pdfUrl);

        // Baseline confirmed facts
        $confirmedBase = [
            ['source_id' => $tripadvisor->id, 'key' => 'name', 'value' => ['value' => 'Jimmy Boy'], 'snippet' => 'Jimmy Boy Fort phone: +91 77382 00037. Parsi/Irani cafe and bakery.', 'status' => Fact::STATUS_CONFIRMED],
            ['source_id' => $tripadvisor->id, 'key' => 'city', 'value' => ['value' => 'Mumbai'], 'snippet' => 'Jimmy Boy Mumbai outlets (Fort and Mahim).', 'status' => Fact::STATUS_CONFIRMED],
            ['source_id' => $tripadvisor->id, 'key' => 'services', 'value' => ['value' => 'Parsi/Irani cafe and bakery'], 'snippet' => 'Parsi/Irani cafe and bakery.', 'status' => Fact::STATUS_CONFIRMED],
            ['source_id' => $fbMahim->id, 'key' => 'mahim_phone', 'value' => ['value' => '+91 86554 88110'], 'snippet' => 'Phone: +91 86554 88110 (Facebook, Zomato, Yappe agree).', 'status' => Fact::STATUS_CONFIRMED],
        ];
        foreach ($confirmedBase as $row) {
            $business->facts()->create(array_merge($row, ['confidence' => 0.95]));
        }

        // 1. Conflicting Fort phones
        $fortPhone1 = $business->facts()->create([
            'source_id' => $tripadvisor->id, 'key' => 'phone', 'value' => ['value' => '+91 77382 00037'],
            'snippet' => 'Jimmy Boy Fort phone: +91 77382 00037', 'confidence' => 0.85,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);
        $fortPhone2 = $business->facts()->create([
            'source_id' => $tripcom->id, 'key' => 'phone', 'value' => ['value' => '+91 22 2270 0880'],
            'snippet' => 'Jimmy Boy Fort phone: +91 22 2270 0880', 'confidence' => 0.85,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);
        $fortPhone3 = $business->facts()->create([
            'source_id' => $asklaila->id, 'key' => 'phone', 'value' => ['value' => '02222700880 / 02222662503'],
            'snippet' => 'Jimmy Boy Fort phone: 02222700880 and 02222662503', 'confidence' => 0.85,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);
        $fortPhone4 = $business->facts()->create([
            'source_id' => $lbb->id, 'key' => 'phone', 'value' => ['value' => '+91 70688 91891'],
            'snippet' => 'Jimmy Boy Fort phone: +91 70688 91891', 'confidence' => 0.85,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);
        $mahimPhoneFact = $business->facts()->create([
            'source_id' => $fbMahim->id, 'key' => 'phone', 'value' => ['value' => '+91 86554 88110'],
            'snippet' => 'Mahim phone: +91 86554 88110 (Facebook, Zomato, Yappe agree)', 'confidence' => 0.98,
            'status' => $this->resolved ? Fact::STATUS_CONFIRMED : Fact::STATUS_CONFLICT,
        ]);

        // 2. Conflicting Mahim addresses
        $addrZomato = $business->facts()->create([
            'source_id' => $zomato->id, 'key' => 'address', 'value' => ['value' => '3/B, Hiren Industrial Estate, Mogul Lane, Mahim'],
            'snippet' => '3/B, Hiren Industrial Estate, Mogul Lane, Mahim', 'confidence' => 0.85,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);
        $addrFb = $business->facts()->create([
            'source_id' => $fbMahim->id, 'key' => 'address', 'value' => ['value' => 'Bristol Bakery, Pitamber Lane, Mahim West'],
            'snippet' => 'Bristol Bakery, Pitamber Lane, Mahim West', 'confidence' => 0.90,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);
        $addrYappe = $business->facts()->create([
            'source_id' => $yappe->id, 'key' => 'address', 'value' => ['value' => 'Near Johnson House, Pitamber Lane, Mahim West, Bhagoji Keer Rd, New Dinkar Co Operative Housing Society, Mumbai 400016'],
            'snippet' => 'Near Johnson House, Pitamber Lane, Mahim West, Bhagoji Keer Rd, New Dinkar Co Operative Housing Society, Mumbai 400016', 'confidence' => 0.90,
            'status' => $this->resolved ? Fact::STATUS_CONFIRMED : Fact::STATUS_CONFLICT,
        ]);

        // 3. Conflicting Mahim hours
        $hoursZomato = $business->facts()->create([
            'source_id' => $zomato->id, 'key' => 'hours', 'value' => ['value' => '10am to 9pm'],
            'snippet' => 'Hours: 10am to 9pm', 'confidence' => 0.85,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);
        $hoursYappe = $business->facts()->create([
            'source_id' => $yappe->id, 'key' => 'hours', 'value' => ['value' => '8am to 9pm'],
            'snippet' => 'Hours: 8am to 9pm', 'confidence' => 0.85,
            'status' => $this->resolved ? Fact::STATUS_CONFIRMED : Fact::STATUS_CONFLICT,
        ]);

        // 4. Fort pin code conflict (400001 vs 400023)
        $pin1 = $business->facts()->create([
            'source_id' => $tripcom->id, 'key' => 'fort_pincode', 'value' => ['value' => '400001'],
            'snippet' => 'Pin code 400001', 'confidence' => 0.80,
            'status' => $this->resolved ? Fact::STATUS_CONFIRMED : Fact::STATUS_CONFLICT,
        ]);
        $pin2 = $business->facts()->create([
            'source_id' => $asklaila->id, 'key' => 'fort_pincode', 'value' => ['value' => '400023'],
            'snippet' => '11 Vikas Building, Bank Street, off Horniman Circle, Fort, Mumbai 400023', 'confidence' => 0.80,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);

        // 5. Outlet status conflict (stale data)
        $statusNews = $business->facts()->create([
            'source_id' => $news->id, 'key' => 'outlet_status', 'value' => ['value' => 'Fort outlet suspended dine-in (June 2025 structural safety evacuation notice); Mahim kitchen serves delivery'],
            'snippet' => 'Fort outlet suspended dine-in due to structural safety concerns (building evacuation notice), while the Mahim kitchen serves delivery.', 'confidence' => 0.95,
            'status' => $this->resolved ? Fact::STATUS_CONFIRMED : Fact::STATUS_CONFLICT,
        ]);
        $statusLbb = $business->facts()->create([
            'source_id' => $lbb->id, 'key' => 'outlet_status', 'value' => ['value' => 'Fort outlet open until 11 PM'],
            'snippet' => 'Open until 11 PM.', 'confidence' => 0.60,
            'status' => $this->resolved ? Fact::STATUS_REJECTED : Fact::STATUS_CONFLICT,
        ]);

        // Questions
        $qStatus = $this->resolved ? Question::STATUS_ANSWERED : Question::STATUS_OPEN;

        $business->questions()->create([
            'type' => Question::TYPE_DISAMBIGUATION,
            'status' => $qStatus,
            'payload' => [
                'prompt' => 'Jimmy Boy has two Mumbai outlets. Which outlet(s) does this website represent?',
                'candidates' => [
                    ['name' => 'Jimmy Boy — Fort', 'address' => '11 Vikas Building, Bank Street, off Horniman Circle, Kala Ghoda/Fort, Mumbai', 'url' => null, 'snippet' => 'Fort outlet (June 2025 dine-in suspension reported)'],
                    ['name' => 'Jimmy Boy — Mahim', 'address' => 'Pitamber Lane, Mahim West, Mumbai', 'url' => 'https://www.facebook.com/jimmyboymahim/', 'snippet' => 'Mahim kitchen serving delivery (+91 86554 88110)'],
                ],
            ],
            'answer' => $this->resolved ? ['choice' => '1'] : null,
        ]);

        $business->questions()->create([
            'type' => Question::TYPE_CONFLICT,
            'status' => $qStatus,
            'payload' => [
                'key' => 'phone',
                'prompt' => 'Multiple phone numbers found across Fort and Mahim listings. Choose the active contact number:',
                'options' => [
                    ['fact_id' => $fortPhone1->id, 'value' => '+91 77382 00037 (Fort)', 'snippet' => 'Tripadvisor listing', 'source_label' => 'Tripadvisor'],
                    ['fact_id' => $fortPhone2->id, 'value' => '+91 22 2270 0880 (Fort)', 'snippet' => 'Trip.com listing', 'source_label' => 'Trip.com'],
                    ['fact_id' => $fortPhone3->id, 'value' => '02222700880 / 02222662503 (Fort)', 'snippet' => 'Asklaila listing', 'source_label' => 'Asklaila'],
                    ['fact_id' => $fortPhone4->id, 'value' => '+91 70688 91891 (Fort)', 'snippet' => 'LBB listing', 'source_label' => 'LBB'],
                    ['fact_id' => $mahimPhoneFact->id, 'value' => '+91 86554 88110 (Mahim)', 'snippet' => 'Facebook, Zomato, Yappe agree', 'source_label' => 'Facebook / Zomato / Yappe'],
                ],
            ],
            'answer' => $this->resolved ? ['resolution' => 'fact:'.$mahimPhoneFact->id] : null,
        ]);

        $business->questions()->create([
            'type' => Question::TYPE_CONFLICT,
            'status' => $qStatus,
            'payload' => [
                'key' => 'address',
                'prompt' => 'Mahim listings disagree on the exact street address:',
                'options' => [
                    ['fact_id' => $addrZomato->id, 'value' => '3/B, Hiren Industrial Estate, Mogul Lane, Mahim', 'snippet' => 'Zomato listing', 'source_label' => 'Zomato'],
                    ['fact_id' => $addrFb->id, 'value' => 'Bristol Bakery, Pitamber Lane, Mahim West', 'snippet' => 'Facebook page', 'source_label' => 'Facebook'],
                    ['fact_id' => $addrYappe->id, 'value' => 'Near Johnson House, Pitamber Lane, Mahim West, Bhagoji Keer Rd, New Dinkar Co Operative Housing Society, Mumbai 400016', 'snippet' => 'Yappe listing', 'source_label' => 'Yappe'],
                ],
            ],
            'answer' => $this->resolved ? ['resolution' => 'fact:'.$addrYappe->id] : null,
        ]);

        $business->questions()->create([
            'type' => Question::TYPE_CONFLICT,
            'status' => $qStatus,
            'payload' => [
                'key' => 'hours',
                'prompt' => 'Mahim listings disagree on opening hours:',
                'options' => [
                    ['fact_id' => $hoursZomato->id, 'value' => '10am to 9pm', 'snippet' => 'Zomato listing', 'source_label' => 'Zomato'],
                    ['fact_id' => $hoursYappe->id, 'value' => '8am to 9pm', 'snippet' => 'Yappe listing', 'source_label' => 'Yappe'],
                ],
            ],
            'answer' => $this->resolved ? ['resolution' => 'fact:'.$hoursYappe->id] : null,
        ]);

        $business->questions()->create([
            'type' => Question::TYPE_CONFLICT,
            'status' => $qStatus,
            'payload' => [
                'key' => 'fort_pincode',
                'prompt' => 'Fort listings disagree on the pin code:',
                'options' => [
                    ['fact_id' => $pin1->id, 'value' => '400001', 'snippet' => 'Trip.com listing', 'source_label' => 'Trip.com'],
                    ['fact_id' => $pin2->id, 'value' => '400023', 'snippet' => 'Asklaila listing', 'source_label' => 'Asklaila'],
                ],
            ],
            'answer' => $this->resolved ? ['resolution' => 'fact:'.$pin1->id] : null,
        ]);

        $business->questions()->create([
            'type' => Question::TYPE_CONFLICT,
            'status' => $qStatus,
            'payload' => [
                'key' => 'outlet_status',
                'prompt' => 'Stale data conflict: news reports (June 2025) say Fort dine-in was suspended due to structural safety concerns while Mahim serves delivery, whereas a dining listing still shows Fort open until 11 PM.',
                'options' => [
                    ['fact_id' => $statusNews->id, 'value' => 'Fort dine-in suspended (June 2025); Mahim kitchen serves delivery', 'snippet' => 'June 2025 news report', 'source_label' => 'News report'],
                    ['fact_id' => $statusLbb->id, 'value' => 'Fort outlet open until 11 PM', 'snippet' => 'Dining listing', 'source_label' => 'LBB listing'],
                ],
            ],
            'answer' => $this->resolved ? ['resolution' => 'fact:'.$statusNews->id] : null,
        ]);

        $business->questions()->create([
            'type' => Question::TYPE_BLOCKED_SOURCE,
            'status' => $this->resolved ? Question::STATUS_ANSWERED : Question::STATUS_OPEN,
            'payload' => [
                'source_id' => $igSource->id,
                'source_type' => Source::TYPE_SOCIAL_LINK,
                'url' => $igSource->url,
                'reason' => 'Instagram blocked automated scraping.',
                'prompt' => 'Instagram could not be read automatically. Paste any bio or announcements if needed.',
            ],
            'answer' => $this->resolved ? ['skipped' => true] : null,
        ]);

        if ($this->resolved) {
            $site = Site::create([
                'business_id' => $business->id,
                'slug' => 'jimmy-boy-mumbai',
                'status' => Site::STATUS_DRAFT,
                'theme' => ['palette' => 'amber'],
                'is_demo' => false,
                'noindex' => true,
            ]);

            $confirmedIds = $business->facts()
                ->where('status', Fact::STATUS_CONFIRMED)
                ->pluck('id')
                ->all();

            SiteSection::create([
                'site_id' => $site->id,
                'type' => 'hero',
                'content' => [
                    'heading' => 'Jimmy Boy',
                    'subheading' => 'Parsi & Irani Cafe and Bakery in Mumbai',
                    'body' => 'Mahim kitchen serving delivery. Fort dine-in suspended as of June 2025.',
                    'items' => [],
                    'cta_text' => 'Call +91 86554 88110',
                ],
                'fact_ids' => $confirmedIds,
                'position' => 1,
            ]);
            SiteSection::create([
                'site_id' => $site->id,
                'type' => 'hours',
                'content' => [
                    'heading' => 'Hours & Location (Mahim)',
                    'subheading' => 'Pitamber Lane, Mahim West',
                    'body' => 'Near Johnson House, Pitamber Lane, Mahim West, Bhagoji Keer Rd, New Dinkar Co Operative Housing Society, Mumbai 400016.',
                    'items' => ['Hours: 8am to 9pm', 'Phone: +91 86554 88110'],
                    'cta_text' => '',
                ],
                'fact_ids' => $confirmedIds,
                'position' => 2,
            ]);

            $site->load('sections');
            $site->versions()->create([
                'snapshot' => ['sections' => $site->sections->toArray()],
                'reason' => 'Initial seed (--resolved)',
            ]);
        }
    }

    private function seedJimmyBoyMenuPdf(Business $business, string $pdfUrl): void
    {
        if (app()->runningUnitTests()) {
            $business->sources()->create([
                'type' => Source::TYPE_FILE,
                'url' => $pdfUrl,
                'fetch_status' => Source::STATUS_FAILED,
                'meta' => [
                    'original_name' => 'Jimmy_Boy_Mahim_Menu.pdf',
                    'reason' => 'PDF not downloaded in test environment; upload manually to extract menu items.',
                ],
                'fetched_at' => now(),
            ]);

            return;
        }

        try {
            $response = Http::timeout(10)->get($pdfUrl);
            if ($response->successful() && str_starts_with($response->body(), '%PDF')) {
                $path = "businesses/{$business->id}/uploads/".Str::random(24).'.pdf';
                Storage::disk('public')->put($path, $response->body());

                $source = $business->sources()->create([
                    'type' => Source::TYPE_FILE,
                    'url' => $pdfUrl,
                    'path' => $path,
                    'fetch_status' => Source::STATUS_PENDING,
                    'meta' => [
                        'original_name' => 'Jimmy_Boy_Mahim_Menu.pdf',
                        'extension' => 'pdf',
                    ],
                ]);

                $parsed = app(FileParser::class)->parse($source);
                $source->update([
                    'fetch_status' => $parsed['fetch_status'],
                    'raw_text' => $parsed['raw_text'],
                    'meta' => array_merge($source->meta ?? [], $parsed['meta']),
                    'fetched_at' => now(),
                ]);

                return;
            }
        } catch (Throwable $e) {
            $reason = $e->getMessage();
        }

        $business->sources()->create([
            'type' => Source::TYPE_FILE,
            'url' => $pdfUrl,
            'fetch_status' => Source::STATUS_FAILED,
            'meta' => [
                'original_name' => 'Jimmy_Boy_Mahim_Menu.pdf',
                'reason' => 'Could not download jimmyboy.in/Jimmy_Boy_Mahim_Menu.pdf ('.($reason ?? 'HTTP error or non-PDF response').'). Upload the menu PDF manually.',
            ],
            'fetched_at' => now(),
        ]);
    }
}
