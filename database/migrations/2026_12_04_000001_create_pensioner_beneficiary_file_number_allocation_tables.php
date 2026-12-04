<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $lastNumber = (int) DB::table('pensioner_beneficiaries')
            ->whereNotNull('file_number')
            ->whereRaw('file_number REGEXP ?', ['^B[0-9]+$'])
            ->selectRaw('MAX(CAST(SUBSTRING(file_number, 2) AS UNSIGNED)) as last_number')
            ->value('last_number');

        Schema::create('pensioner_beneficiary_file_number_counters', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('last_number');
            $table->timestamps();
        });

        DB::table('pensioner_beneficiary_file_number_counters')->insert([
            'id' => 1,
            'last_number' => $lastNumber,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('pensioner_beneficiary_file_number_reservations', function (Blueprint $table) {
            $table->id();
            $table->string('file_number', 7)->unique('pbf_file_number_reservations_unique');
            $table->enum('source', ['web', 'api'])->default('web');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        // AppDesktop todavía genera folios B mediante su propia API.
        Schema::table('pensioner_beneficiaries', function (Blueprint $table) {
            $table->index('file_number', 'pensioner_beneficiaries_file_number_index');
        });
    }

    public function down(): void
    {
        Schema::table('pensioner_beneficiaries', function (Blueprint $table) {
            $table->dropIndex('pensioner_beneficiaries_file_number_index');
        });

        Schema::dropIfExists('pensioner_beneficiary_file_number_reservations');
        Schema::dropIfExists('pensioner_beneficiary_file_number_counters');
    }
};
