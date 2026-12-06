<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SOLEDAYO Connect: songs and announcements sent in from phones, the team chat, the song titles
 * Xpro shares so the choir can pick from the library, and what is on the screens now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connect_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);                      // song | announcement
            $table->string('title', 160);
            $table->text('body')->nullable();                // pasted words / announcement details
            $table->json('details')->nullable();             // when in the service, order, note, where to show, until…
            $table->date('service_date')->nullable();
            $table->string('picture')->nullable();           // file name under storage/app/connect
            $table->string('status', 20)->default('waiting'); // waiting | accepted | returned
            $table->string('reply', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'id']);
        });

        Schema::create('connect_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('label', 80)->nullable();         // "Pastor", "Scripture", "Xpro"
            $table->string('text', 1000);
            $table->boolean('urgent')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('connect_songs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('credit', 160)->nullable();
            $table->string('parts', 200)->nullable();        // "4 verses, chorus, bridge"
            $table->index('title');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connect_songs');
        Schema::dropIfExists('connect_messages');
        Schema::dropIfExists('connect_requests');
    }
};
