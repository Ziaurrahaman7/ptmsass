<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that get a nullable `deleted_at` column so their rows can be
     * restored from Trash instead of being removed for good.
     */
    private array $tables = [
        'projects',
        'sections',
        'tasks',
        'task_comments',
        'task_attachments',
        'goals',
        'portfolios',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->softDeletes();
                $t->index('deleted_at');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropIndex($table.'_deleted_at_index');
                $t->dropSoftDeletes();
            });
        }
    }
};
