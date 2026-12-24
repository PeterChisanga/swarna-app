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
        // Values of Admin-added elements (PRD 6.4). A blank element has no row.
        Schema::create('milling_feed_analysis_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feed_analysis_id')->constrained('milling_feed_analysis');
            $table->foreignId('element_id')->constrained('assay_elements');
            $table->decimal('value', 10, 4);
            $table->timestamps();

            $table->unique(['feed_analysis_id', 'element_id'], 'uq_feed_extra_analysis_element');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('milling_feed_analysis_extras');
    }
};
