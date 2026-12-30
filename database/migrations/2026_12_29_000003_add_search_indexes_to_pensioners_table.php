<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pensioners', function (Blueprint $table) {
            $table->index('file_number', 'pensioners_file_number_search_index');
            $table->index('rfc', 'pensioners_rfc_search_index');
            $table->index('curp', 'pensioners_curp_search_index');
        });
    }

    public function down(): void
    {
        Schema::table('pensioners', function (Blueprint $table) {
            $table->dropIndex('pensioners_file_number_search_index');
            $table->dropIndex('pensioners_rfc_search_index');
            $table->dropIndex('pensioners_curp_search_index');
        });
    }
};
