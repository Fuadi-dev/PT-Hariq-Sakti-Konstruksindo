<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('client_account_id')->constrained('client_accounts')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->string('project_name');
            $table->string('location')->nullable();
            $table->string('phone', 30);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('volume', 12, 2)->default(1);
            $table->string('spec_level', 20)->default('standard');
            $table->text('notes')->nullable();
            $table->decimal('client_budget', 15, 2);

            // Hasil analisis sistem (hanya terlihat oleh admin)
            $table->decimal('estimated_hpp', 15, 2)->nullable();
            $table->decimal('ideal_price', 15, 2)->nullable();
            $table->decimal('margin_percent', 8, 2)->nullable();
            $table->string('recommendation', 10)->nullable(); // acc | nego | reject

            // Keputusan owner
            $table->string('status', 20)->default('pending'); // pending | negotiating | accepted | rejected
            $table->decimal('owner_offer', 15, 2)->nullable();
            $table->decimal('final_price', 15, 2)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['client_account_id', 'status']);
        });

        Schema::create('proposal_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_proposal_id')->constrained('order_proposals')->cascadeOnDelete();
            $table->string('sender', 10); // client | owner
            $table->text('message')->nullable();
            $table->decimal('offer_amount', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal_messages');
        Schema::dropIfExists('order_proposals');
    }
};

