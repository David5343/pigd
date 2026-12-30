<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->index('rfc', 'beneficiaries_rfc_search_index');
            $table->index('curp', 'beneficiaries_curp_search_index');
        });
    }

    public function down(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropIndex('beneficiaries_rfc_search_index');
            $table->dropIndex('beneficiaries_curp_search_index');
        });
    }
};
