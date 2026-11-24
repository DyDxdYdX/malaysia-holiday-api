<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_daily_requests', function (Blueprint $table) {
            $table->date('stat_date')->primary();
            $table->unsignedBigInteger('live_api_requests')->default(0);
            $table->unsignedBigInteger('historical_requests')->default(0);
            $table->unsignedBigInteger('historical_api_requests')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_requests');
    }
};
