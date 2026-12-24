<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin-added assay elements (PRD 6.4). The eleven default elements are columns, not rows.
        Schema::create('assay_elements', function (Blueprint $table) {
            $table->id();
            $table->string('element_key', 30)->unique();
            $table->string('label', 100);
            $table->string('unit', 20)->default('%');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users', 'user_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assay_elements');
    }
};
