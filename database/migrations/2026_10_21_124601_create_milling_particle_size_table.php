<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milling_particle_size', function (Blueprint $table) {
            $table->id();
            $table->date('reading_date');
            $table->time('reading_time');
            $table->date('operating_date');
            $table->enum('shift', ['Day', 'Night']);

            $table->enum('mill', ['BM1', 'BM2']);
            $table->string('stream_name', 100);
            $table->decimal('passing_75um_pct', 10, 4)->nullable();
            $table->decimal('passing_106um_pct', 10, 4)->nullable();
            $table->decimal('retained_pct', 10, 4)->nullable();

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

            $table->unique(['reading_date', 'reading_time', 'mill', 'stream_name'], 'uq_psize_date_time_mill_stream');
            $table->index('operating_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milling_particle_size');
    }
};
