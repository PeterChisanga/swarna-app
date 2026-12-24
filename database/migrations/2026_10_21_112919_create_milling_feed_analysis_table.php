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
        Schema::create('milling_feed_analysis', function (Blueprint $table) {
            $table->id();
            $table->date('reading_date');
            $table->time('reading_time');
            $table->date('operating_date');
            $table->enum('shift', ['Day', 'Night']);

            $table->string('stream_name', 100);
            $table->enum('mill', ['BM1', 'BM2']); // PROPOSED (PRD open item 1)

            // Default element suite (PRD 12.3). Only TCu is mandatory; a blank element is NULL, never 0.
            $table->decimal('tcu_pct', 10, 4);
            $table->decimal('ascu_pct', 10, 4)->nullable();
            $table->decimal('aicu_pct', 10, 4)->nullable();
            $table->decimal('fe_pct', 10, 4)->nullable();
            $table->decimal('zn_pct', 10, 4)->nullable();
            $table->decimal('ca_pct', 10, 4)->nullable();
            $table->decimal('s_pct', 10, 4)->nullable();
            $table->decimal('k_pct', 10, 4)->nullable();
            $table->decimal('mg_pct', 10, 4)->nullable();
            $table->decimal('sio2_pct', 10, 4)->nullable();
            $table->decimal('co_pct', 10, 4)->nullable();

            $table->unsignedBigInteger('entry_group_id')->nullable();
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending');
            $table->foreignId('entered_by')->constrained('users', 'user_id');
            $table->foreignId('reviewed_by')->nullable()->constrained('users', 'user_id');
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_note', 255)->nullable();
            $table->foreignId('last_edited_by')->nullable()->constrained('users', 'user_id');
            $table->dateTime('last_edited_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['reading_date', 'reading_time', 'mill', 'stream_name'], 'uq_feed_date_time_mill_stream');
            $table->index('operating_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('milling_feed_analysis');
    }
};
