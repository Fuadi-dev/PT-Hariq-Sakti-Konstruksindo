<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('unit_label', 30)->default('unit')->after('icon_or_image');
            $table->decimal('hpp_per_unit', 15, 2)->nullable()->after('unit_label');
            $table->decimal('target_margin', 5, 2)->default(20)->after('hpp_per_unit');
            $table->decimal('min_margin', 5, 2)->default(5)->after('target_margin');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['unit_label', 'hpp_per_unit', 'target_margin', 'min_margin']);
        });
    }
};

