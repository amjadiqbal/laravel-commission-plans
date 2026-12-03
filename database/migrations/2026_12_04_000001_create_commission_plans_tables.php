<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cp_distributors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable()->index();
            $t->foreignId('sponsor_id')->nullable()->constrained('cp_distributors')->restrictOnDelete();
            $t->foreignId('binary_parent_id')->nullable()->constrained('cp_distributors')->restrictOnDelete();
            $t->string('binary_leg', 5)->nullable();
            $t->timestamp('joined_at')->nullable();
            $t->timestamps();
            $t->unique(['binary_parent_id', 'binary_leg']);
        });

        Schema::create('cp_sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('distributor_id')->constrained('cp_distributors')->restrictOnDelete();
            $t->string('reference')->unique();
            $t->unsignedBigInteger('volume_cents');
            $t->timestamp('sold_at')->index();
            $t->timestamp('refunded_at')->nullable();
            $t->timestamps();
        });

        Schema::create('cp_payout_runs', function (Blueprint $t) {
            $t->id();
            $t->string('period', 7);
            $t->string('plan', 40);
            $t->unsignedBigInteger('total_cents');
            $t->unsignedInteger('line_count');
            $t->json('config_snapshot');
            $t->timestamp('finalized_at');
            $t->timestamps();
            $t->unique(['period', 'plan']);
        });

        Schema::create('cp_payout_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payout_run_id')->constrained('cp_payout_runs')->cascadeOnDelete();
            $t->foreignId('distributor_id')->constrained('cp_distributors')->restrictOnDelete();
            $t->string('rule', 60);
            $t->unsignedBigInteger('basis_volume_cents');
            $t->unsignedInteger('rate_bps');
            $t->unsignedBigInteger('amount_cents');
            $t->json('detail')->nullable();
            $t->index(['payout_run_id', 'distributor_id']);
        });

        Schema::create('cp_binary_carry', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payout_run_id')->constrained('cp_payout_runs')->cascadeOnDelete();
            $t->foreignId('distributor_id')->constrained('cp_distributors')->restrictOnDelete();
            $t->string('period', 7);
            $t->unsignedBigInteger('left_cents');
            $t->unsignedBigInteger('right_cents');
            $t->unique(['distributor_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cp_binary_carry');
        Schema::dropIfExists('cp_payout_lines');
        Schema::dropIfExists('cp_payout_runs');
        Schema::dropIfExists('cp_sales');
        Schema::dropIfExists('cp_distributors');
    }
};
