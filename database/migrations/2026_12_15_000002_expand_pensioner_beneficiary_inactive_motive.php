<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pensioner_beneficiaries', function (Blueprint $table) {
            $table->string('inactive_motive', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pensioner_beneficiaries', function (Blueprint $table) {
            $table->string('inactive_motive', 55)->nullable()->change();
        });
    }
};
