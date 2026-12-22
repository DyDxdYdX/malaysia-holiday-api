<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('analytics_api_responses', function (Blueprint $table) {
            $table->date('stat_date');
            $table->string('endpoint', 150);
            $table->unsignedSmallInteger('status_code');
            $table->unsignedBigInteger('responses');
            $table->unsignedBigInteger('duration_us');
            $table->primary(['stat_date', 'endpoint', 'status_code'], 'api_responses_primary');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analytics_api_responses');
    }
};
