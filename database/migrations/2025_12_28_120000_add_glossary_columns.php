<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add missing columns to glossary_terms table
        Schema::table('glossary_terms', function (Blueprint $table) {
            if (!Schema::hasColumn('glossary_terms', 'content_id')) {
                $table->foreignId('content_id')->nullable()->constrained()->onDelete('cascade');
            }
            if (!Schema::hasColumn('glossary_terms', 'contextual_usage')) {
                $table->text('contextual_usage')->nullable();
            }
            if (!Schema::hasColumn('glossary_terms', 'difficulty_score')) {
                $table->unsignedTinyInteger('difficulty_score')->default(5);
            }
            if (!Schema::hasColumn('glossary_terms', 'position_index')) {
                $table->unsignedInteger('position_index')->nullable();
            }
        });

        // Drop old unique index if it exists, add new one
        try {
            DB::statement('DROP INDEX IF EXISTS unique_course_term');
        } catch (\Exception $e) {
            // Index may not exist
        }

        // Only add unique index if it doesn't already exist
        try {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS unique_content_term ON glossary_terms (content_id, term)');
        } catch (\Exception $e) {
            // Index may already exist, ignore
        }
    }

    public function down(): void
    {
        Schema::table('glossary_terms', function (Blueprint $table) {
            $table->dropUnique(['content_id', 'term']);
            $table->dropForeign(['content_id']);
            $table->dropColumn(['content_id', 'contextual_usage', 'difficulty_score', 'position_index']);
        });
    }
};
