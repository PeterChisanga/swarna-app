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
        Schema::create('milling_density_readings', function (Blueprint $table) {
            $table->id();
            $table->date('reading_date');
            $table->time('reading_time');
            $table->date('operating_date');
            $table->enum('shift', ['Day', 'Night']);

            $table->enum('mill', ['BM1', 'BM2']);
            $table->decimal('ball_mill_density', 10, 4);
            $table->decimal('classifier_density', 10, 4);
            $table->decimal('water_flowrate_m3h', 12, 4)->nullable();
            $table->decimal('water_totalizer_m3', 20, 6)->nullable();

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

            $table->unique(['reading_date', 'reading_time', 'mill'], 'uq_density_date_time_mill');
            $table->index('operating_date');
            $table->index('entry_group_id');
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('milling_density_readings');
    }
};
