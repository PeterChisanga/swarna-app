<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milling_ball_charge', function (Blueprint $table) {
            $table->id();
            $table->date('reading_date');
            $table->time('reading_time');
            $table->date('operating_date');
            $table->enum('shift', ['Day', 'Night']);

            $table->enum('mill', ['BM1', 'BM2']);
            $table->enum('ball_size_mm', ['40', '60', '80']);
            $table->decimal('quantity_mt', 12, 4); // a genuine zero is stored as 0; not charged = no row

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

            $table->unique(['reading_date', 'reading_time', 'mill', 'ball_size_mm'], 'uq_ball_date_time_mill_size');
            $table->index('operating_date');
            $table->index('entry_group_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milling_ball_charge');
    }
};
