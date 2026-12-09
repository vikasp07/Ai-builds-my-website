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
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Business Owner',
            'email' => 'demo@example.com',
            'password' => 'password',
        ]);

        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sunrise Bakery',
            'city' => 'Austin',
            'status' => Business::STATUS_READY,
        ]);

        $source = Source::factory()->create([
            'business_id' => $business->id,
            'type' => Source::TYPE_USER_INPUT,
            'fetch_status' => Source::STATUS_OK,
            'raw_text' => 'Sunrise Bakery in Austin. Phone: (512) 555-0142. Sourdough, croissants, and custom cakes. Open Tue-Sun 7am-3pm.',
        ]);

        $facts = collect([
            ['key' => 'name', 'value' => ['value' => 'Sunrise Bakery'], 'snippet' => 'Sunrise Bakery in Austin.'],
            ['key' => 'city', 'value' => ['value' => 'Austin'], 'snippet' => 'Sunrise Bakery in Austin.'],
            ['key' => 'phone', 'value' => ['value' => '(512) 555-0142'], 'snippet' => 'Phone: (512) 555-0142.'],
            ['key' => 'services', 'value' => ['items' => ['Sourdough', 'Croissants', 'Custom cakes']], 'snippet' => 'Sourdough, croissants, and custom cakes.'],
            ['key' => 'hours', 'value' => ['value' => 'Tue-Sun 7am-3pm'], 'snippet' => 'Open Tue-Sun 7am-3pm.'],
        ])->map(fn (array $data) => Fact::factory()->create([
            'business_id' => $business->id,
            'source_id' => $source->id,
            'key' => $data['key'],
            'value' => $data['value'],
            'snippet' => $data['snippet'],
            'status' => Fact::STATUS_CONFIRMED,
        ]));

        Question::factory()->create([
            'business_id' => $business->id,
            'type' => Question::TYPE_MISSING,
            'payload' => ['key' => 'address', 'prompt' => 'What is your street address?'],
            'status' => Question::STATUS_ANSWERED,
            'answer' => ['value' => '412 Congress Ave, Austin, TX'],
        ]);

        $site = Site::factory()->create([
            'business_id' => $business->id,
            'slug' => 'sunrise-bakery-austin',
            'status' => Site::STATUS_DRAFT,
            'theme' => ['palette' => 'amber', 'font' => 'sans'],
            'is_demo' => false,
            'noindex' => true,
        ]);

        $section = SiteSection::factory()->create([
            'site_id' => $site->id,
            'type' => 'hero',
            'content' => [
                'headline' => 'Sunrise Bakery',
                'subheadline' => 'Fresh sourdough, croissants, and custom cakes in Austin.',
                'cta_text' => 'Call (512) 555-0142',
            ],
            'fact_ids' => $facts->pluck('id')->all(),
            'position' => 1,
        ]);

        SiteVersion::factory()->create([
            'site_id' => $site->id,
            'snapshot' => [
                'sections' => [$section->toArray()],
            ],
            'reason' => 'Initial seed',
        ]);
    }
}
