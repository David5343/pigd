<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pensioner_beneficiaries', function (Blueprint $table) {
            $table->enum('is_student', ['SI', 'NO'])
                ->default('NO')
                ->after('relationship');
        });
    }

    public function down(): void
    {
        Schema::table('pensioner_beneficiaries', function (Blueprint $table) {
            $table->dropColumn('is_student');
        });
    }
};
