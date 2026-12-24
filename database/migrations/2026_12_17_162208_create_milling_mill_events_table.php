<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milling_mill_events', function (Blueprint $table) {
            $table->id();
            $table->date('reading_date');
            $table->time('reading_time');
            $table->date('operating_date');
            $table->enum('shift', ['Day', 'Night']);

            $table->enum('mill', ['BM1', 'BM2']);
            $table->enum('event', ['Stopped', 'Started']);
            $table->string('reason', 255)->nullable();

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

            $table->unique(['reading_date', 'reading_time', 'mill'], 'uq_mill_event_date_time_mill');
            $table->index('operating_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milling_mill_events');
    }
};
