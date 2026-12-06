<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The website sells more than one app: SOLEDAYO Xpro ('xpro') and the SOLEDAYO X timer ('timer'). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', fn (Blueprint $t) => $t->string('product', 20)->default('xpro')->after('customer_id')->index());
        Schema::table('releases', fn (Blueprint $t) => $t->string('product', 20)->default('xpro')->after('id')->index());
        Schema::table('trials', function (Blueprint $t) {
            $t->string('product', 20)->default('xpro')->after('id');
        });
        // One trial per computer and per app (trying the timer does not use up the Xpro trial).
        Schema::table('trials', function (Blueprint $t) {
            $t->dropUnique(['machine']);
            $t->unique(['machine', 'product']);
        });
    }

    public function down(): void
    {
        Schema::table('trials', function (Blueprint $t) {
            $t->dropUnique(['machine', 'product']);
            $t->unique('machine');
        });
        foreach (['trials', 'releases', 'licenses'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('product'));
        }
    }
};
