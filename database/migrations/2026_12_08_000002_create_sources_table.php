<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('type')->index(); // user_input | social_link | google_listing | file | web_search
            $table->string('url')->nullable();
            $table->string('path')->nullable();
            $table->string('fetch_status')->default('pending')->index(); // pending | ok | blocked | failed | partial
            $table->longText('raw_text')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
