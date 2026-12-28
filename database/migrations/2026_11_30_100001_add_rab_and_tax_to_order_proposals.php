<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_proposals', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 2)->default(2.20)->after('ideal_price');
            $table->decimal('tax_amount', 15, 2)->default(0)->after('tax_rate');
            $table->decimal('ideal_price_with_tax', 15, 2)->default(0)->after('tax_amount');
            $table->string('rab_attachment')->nullable()->after('notes');
            $table->string('rab_original_name')->nullable()->after('rab_attachment');
        });

        Schema::create('order_proposal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_proposal_id')->constrained('order_proposals')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('volume', 12, 2)->default(1);
            $table->string('unit_label', 30)->default('m2');
            $table->decimal('hpp_per_unit', 15, 2)->default(0);
            $table->decimal('estimated_hpp', 15, 2)->default(0);
            $table->decimal('ideal_price', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('ideal_price_with_tax', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_proposal_items');

        Schema::table('order_proposals', function (Blueprint $table) {
            $table->dropColumn([
                'tax_rate',
                'tax_amount',
                'ideal_price_with_tax',
                'rab_attachment',
                'rab_original_name',
            ]);
        });
    }
};
