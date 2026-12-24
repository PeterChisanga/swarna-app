<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            'ALTER TABLE `milling_feed_analysis`
             CHANGE COLUMN `aicu_pct` `scu_pct` DECIMAL(10,4) NULL'
        );
    }

    public function down(): void
    {
        DB::statement(
            'ALTER TABLE `milling_feed_analysis`
             CHANGE COLUMN `scu_pct` `aicu_pct` DECIMAL(10,4) NULL'
        );
    }
};
