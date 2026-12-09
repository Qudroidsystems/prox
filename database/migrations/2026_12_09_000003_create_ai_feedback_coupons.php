<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SoleXpro upgrade, part 3: AI use, crash and feedback reports from the apps, discount codes and reminder emails. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('feature', 30);                        // passages | slides | summary | outline | translate | word | songs
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->boolean('ok')->default(true);
            $t->timestamp('created_at')->useCurrent();
            $t->index(['feature', 'created_at']);
        });

        Schema::create('feedback_reports', function (Blueprint $t) {
            $t->id();
            $t->string('product', 20)->default('xpro');
            $t->string('kind', 10);                           // crash | bug | idea | praise
            $t->string('version', 20)->nullable();
            $t->string('platform', 20)->nullable();
            $t->string('os_version', 60)->nullable();
            $t->string('machine', 128)->nullable();
            $t->string('email', 190)->nullable();
            $t->string('message', 2000)->nullable();
            $t->text('stack')->nullable();
            $t->string('signature', 64)->nullable();          // the same crash from many computers shares this
            $t->json('meta')->nullable();
            $t->string('status', 12)->default('new');         // new | seen | fixed
            $t->timestamp('created_at')->useCurrent();
            $t->index(['kind', 'status']);
            $t->index('signature');
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->unsignedTinyInteger('percent_off');          // 1–100
            $t->json('plans')->nullable();                     // only these plans (null: every plan)
            $t->unsignedInteger('max_uses')->nullable();
            $t->unsignedInteger('used')->default(0);
            $t->date('expires_on')->nullable();
            $t->boolean('active')->default(true);
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('coupon_id')->nullable()->after('license_id')->constrained()->nullOnDelete();
            $t->unsignedBigInteger('discount')->default(0)->after('amount');   // kobo / cents taken off
        });

        Schema::create('reminders', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 30);                    // updates_30 | updates_7 | updates_ended | trial_3
            $t->string('subject_type', 20);            // license | trial
            $t->unsignedBigInteger('subject_id');
            $t->string('email', 190);
            $t->timestamp('sent_at');
            $t->unique(['kind', 'subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('coupon_id');
            $t->dropColumn('discount');
        });
        foreach (['reminders', 'coupons', 'feedback_reports', 'ai_usages'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
