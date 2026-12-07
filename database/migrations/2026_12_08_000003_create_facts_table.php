<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('key')->index();
            $table->json('value');
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->text('snippet')->nullable();
            $table->decimal('confidence', 4, 3)->default(1.000);
            $table->string('status')->default('pending')->index(); // pending | confirmed | conflict | rejected | user_provided
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facts');
    }
};
