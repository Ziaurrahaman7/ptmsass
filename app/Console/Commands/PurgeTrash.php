<?php

namespace App\Console\Commands;

use App\Support\Trash;
use Illuminate\Console\Command;

class PurgeTrash extends Command
{
    protected $signature = 'trash:purge {--days= : Remove items deleted more than this many days ago (default: Trash::RETENTION_DAYS)}';

    protected $description = 'Permanently delete items that have been in Trash longer than the retention period';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? Trash::RETENTION_DAYS);
        $cutoff = now()->subDays($days);
        $total = 0;

        // Parents first: removing a project or task also removes what was
        // trashed with it, so those rows are already gone when their turn comes.
        foreach (['projects', 'tasks', 'sections', 'goals', 'portfolios', 'attachments', 'comments'] as $key) {
            [$class, $label] = Trash::TYPES[$key];
            $count = 0;
            $class::onlyTrashed()
                ->where('deleted_at', '<', $cutoff)
                ->lazyById(100)
                ->each(function ($model) use (&$count, $class) {
                    // Skip rows a parent's delete already removed.
                    if ($class::withTrashed()->whereKey($model->getKey())->exists()) {
                        $model->forceDelete();
                        $count++;
                    }
                });
            if ($count) {
                $this->line("{$label}: {$count}");
            }
            $total += $count;
        }

        $this->info("Removed {$total} item(s) deleted before {$cutoff->toDateTimeString()}.");

        return self::SUCCESS;
    }
}
