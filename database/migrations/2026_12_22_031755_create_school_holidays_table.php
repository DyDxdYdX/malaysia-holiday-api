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
        Schema::create('school_holidays', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('year')->unsigned(); // KPM academic year
            $table->string('name');
            $table->string('type', 30); // term_break|festival
            $table->string('school_group', 1); // A|B
            $table->date('start_date');
            $table->date('end_date');
            $table->json('state_codes');
            $table->string('status', 30)->default('draft'); // draft|published
            $table->text('source_url')->nullable();
            $table->text('source_note')->nullable();
            $table->timestamps();

            $table->index(['year', 'status'], 'idx_school_holidays_year_status');
            $table->index(['start_date', 'end_date'], 'idx_school_holidays_dates');
            $table->unique(['year', 'school_group', 'start_date', 'name'], 'unique_school_holiday_record');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_holidays');
    }
};
