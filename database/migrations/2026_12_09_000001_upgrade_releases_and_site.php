<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SoleXpro upgrade, part 1: richer versions (chip, channel, size, checksum, must-install), counted downloads,
 * the website's visit counter, help guides and messages from the contact page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('releases', function (Blueprint $t) {
            $t->string('arch', 20)->default('universal')->after('platform');   // universal | arm64 | x64
            $t->string('channel', 10)->default('stable')->after('arch');        // stable | beta
            $t->string('title', 160)->nullable()->after('version');              // "Crew chat and faster Bible search"
            $t->unsignedBigInteger('size')->nullable()->after('url');            // bytes
            $t->string('sha256', 64)->nullable()->after('size');
            $t->boolean('mandatory')->default(false)->after('notes');            // the app must update
            $t->string('min_os', 40)->nullable()->after('mandatory');           // "macOS 11", "Windows 10"
            $t->unsignedInteger('downloads')->default(0)->after('published');
        });

        Schema::create('download_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('release_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product', 20);
            $t->string('platform', 20);
            $t->string('arch', 20)->nullable();
            $t->string('visitor', 64)->nullable();     // hashed IP + day, never the IP itself
            $t->string('country', 2)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['product', 'created_at']);
        });

        Schema::create('site_visits', function (Blueprint $t) {
            $t->id();
            $t->date('day');
            $t->string('path', 120);
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('visitors')->default(0);
            $t->unique(['day', 'path']);
        });

        Schema::create('guides', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->string('title', 160);
            $t->string('category', 60)->default('Getting started');
            $t->string('product', 20)->default('xpro');
            $t->string('summary', 300)->nullable();
            $t->longText('body');                 // Markdown
            $t->string('video_url')->nullable();  // YouTube etc.
            $t->unsignedSmallInteger('position')->default(100);
            $t->boolean('published')->default(true);
            $t->unsignedInteger('views')->default(0);
            $t->timestamps();
        });

        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('name', 120);
            $t->string('email', 190);
            $t->string('church', 160)->nullable();
            $t->string('topic', 30)->default('question'); // question | sales | bug | feature | other
            $t->string('subject', 190);
            $t->text('message');
            $t->string('status', 20)->default('open');     // open | answered | closed
            $t->text('reply')->nullable();
            $t->timestamp('replied_at')->nullable();
            $t->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 60);              // licence.revoked, release.published, guide.saved…
            $t->string('subject_type', 40)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('details')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'tickets', 'guides', 'site_visits', 'download_events'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('releases', fn (Blueprint $t) => $t->dropColumn(['arch', 'channel', 'title', 'size', 'sha256', 'mandatory', 'min_os', 'downloads']));
    }
};
