<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Licences, the computers using them, free trials, payments and the app versions to download. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('key', 32)->unique();            // XPRO-7K2M-9QF4-HT3W
            $table->string('plan', 20);                      // standard | pro
            $table->unsignedSmallInteger('seats');           // computers it may run on
            $table->string('status', 20)->default('active'); // active | revoked | refunded
            $table->date('updates_until')->nullable();
            $table->string('note')->nullable();              // admin note (e.g. "free for a partner church")
            $table->timestamps();
        });

        Schema::create('activations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->string('machine', 128);                  // hashed fingerprint from the app
            $table->string('machine_name', 120)->nullable();
            $table->string('platform', 20)->nullable();      // macos | windows
            $table->string('app_version', 20)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
            $table->index(['license_id', 'machine']);
        });

        Schema::create('trials', function (Blueprint $table) {
            $table->id();
            $table->string('machine', 128)->unique();
            $table->string('platform', 20)->nullable();
            $table->string('app_version', 20)->nullable();
            $table->string('email')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('plan', 20);
            $table->foreignId('license_id')->nullable()->constrained()->nullOnDelete(); // made (or renewed)
            $table->string('currency', 3);                   // NGN | USD
            $table->unsignedBigInteger('amount');            // in kobo / cents
            $table->string('reference', 64)->unique();
            $table->string('status', 20)->default('pending'); // pending | paid | failed
            $table->timestamp('paid_at')->nullable();
            $table->json('gateway')->nullable();
            $table->timestamps();
        });

        Schema::create('releases', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 20);                  // macos | windows
            $table->string('version', 20);
            $table->string('url');                           // where the installer is
            $table->text('notes')->nullable();
            $table->boolean('published')->default(true);
            $table->timestamps();
            $table->index(['platform', 'published']);
        });
    }

    public function down(): void
    {
        foreach (['releases', 'orders', 'trials', 'activations', 'licenses'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
