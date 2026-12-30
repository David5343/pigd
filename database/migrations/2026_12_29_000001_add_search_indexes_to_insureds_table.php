<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insureds', function (Blueprint $table) {
            $table->index('file_number', 'insureds_file_number_search_index');
            $table->index('employee_number', 'insureds_employee_number_search_index');
            $table->index('rfc', 'insureds_rfc_search_index');
            $table->index('curp', 'insureds_curp_search_index');
            $table->index('last_name_1', 'insureds_last_name_1_search_index');
            $table->index('last_name_2', 'insureds_last_name_2_search_index');
            $table->index('name', 'insureds_name_search_index');
        });
    }

    public function down(): void
    {
        Schema::table('insureds', function (Blueprint $table) {
            $table->dropIndex('insureds_file_number_search_index');
            $table->dropIndex('insureds_employee_number_search_index');
            $table->dropIndex('insureds_rfc_search_index');
            $table->dropIndex('insureds_curp_search_index');
            $table->dropIndex('insureds_last_name_1_search_index');
            $table->dropIndex('insureds_last_name_2_search_index');
            $table->dropIndex('insureds_name_search_index');
        });
    }
};
