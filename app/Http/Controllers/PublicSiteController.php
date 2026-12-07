<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Source;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function show(string $slug): View
    {
        $site = Site::with(['business', 'sections'])
            ->where('slug', $slug)
            ->where('status', Site::STATUS_PUBLISHED)
            ->firstOrFail();

        $visibleSections = $site->sections->where('visible', true)->values();

        $galleryImages = $site->business->sources()
            ->where('type', Source::TYPE_FILE)
            ->get()
            ->filter(fn (Source $s) => in_array($s->meta['extension'] ?? '', ['jpg', 'jpeg', 'png', 'webp'], true) && $s->path)
            ->values();

        return view('sites.public', compact('site', 'visibleSections', 'galleryImages'));
    }
}
