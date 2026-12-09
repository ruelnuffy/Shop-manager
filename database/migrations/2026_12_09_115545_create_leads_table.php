<?php

use App\Enums\LeadStage;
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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('business_name')->nullable();
            $table->string('phone', 40);
            $table->string('source')->nullable();
            $table->string('stage', 30)->default(LeadStage::New->value)->index();
            $table->text('pain_point')->nullable();
            $table->string('tool_they_used')->nullable();
            $table->unsignedInteger('price_quoted')->default(5000);
            $table->unsignedInteger('amount_paid')->default(0);
            $table->dateTime('next_follow_up_at')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
