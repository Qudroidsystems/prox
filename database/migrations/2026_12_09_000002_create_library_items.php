<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SoleXpro upgrade, part 2: the content library the apps can browse and download (song packs, Bibles, themes, media). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_items', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);                          // songs | bible | theme | media | template
            $t->string('product', 20)->default('xpro');
            $t->string('slug', 120)->unique();
            $t->string('title', 160);
            $t->text('description')->nullable();
            $t->string('language', 40)->nullable();         // English, Yoruba, Igbo…
            $t->string('version', 20)->default('1.0.0');
            $t->string('file_path')->nullable();            // uploaded here (storage/app/library)
            $t->string('url')->nullable();                  // or kept on a file host
            $t->string('file_name', 160)->nullable();
            $t->unsignedBigInteger('size')->nullable();
            $t->string('sha256', 64)->nullable();
            $t->unsignedInteger('item_count')->nullable();  // songs in a pack, books in a Bible…
            $t->string('access', 10)->default('free');      // free | licensed (needs an active licence)
            $t->string('min_app', 20)->nullable();          // the oldest app version that can open it
            $t->boolean('published')->default(true);
            $t->unsignedInteger('downloads')->default(0);
            $t->timestamps();
            $t->index(['product', 'kind', 'published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_items');
    }
};
