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
        Schema::table('lead_templates', function (Blueprint $table) {
            $table->boolean('is_favorite')->default(false)->after('is_active')->index();
            $table->unsignedInteger('usage_count')->default(0)->after('is_favorite');
        });

        Schema::create('lead_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_template_id')->constrained('lead_templates')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lead_template_versions');

        Schema::table('lead_templates', function (Blueprint $table) {
            $table->dropColumn(['is_favorite', 'usage_count']);
        });
    }
};
