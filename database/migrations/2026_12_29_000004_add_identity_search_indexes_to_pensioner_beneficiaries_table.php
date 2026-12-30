<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pensioner_beneficiaries', function (Blueprint $table) {
            $table->index('rfc', 'pensioner_beneficiaries_rfc_search_index');
            $table->index('curp', 'pensioner_beneficiaries_curp_search_index');
        });
    }

    public function down(): void
    {
        Schema::table('pensioner_beneficiaries', function (Blueprint $table) {
            $table->dropIndex('pensioner_beneficiaries_rfc_search_index');
            $table->dropIndex('pensioner_beneficiaries_curp_search_index');
        });
    }
};
