<?php

namespace App\Models\Concerns;

use App\Exceptions\ProjectArchivedException;
use App\Models\Project;

/**
 * Makes a model read-only while the project it belongs to is archived:
 * creating, updating, deleting or restoring it throws ProjectArchivedException.
 *
 * The using model implements archivedGuardProjectIds() to say which
 * project(s) it belongs to (for a task being moved: both the old and the new
 * project). Bulk query updates (used by soft-delete cascades and
 * permanent deletes) do not fire model events and are not affected.
 */
trait GuardsArchivedProject
{
    /** @return array<int|null> */
    abstract public function archivedGuardProjectIds(): array;

    public static function bootGuardsArchivedProject(): void
    {
        $guard = function ($model) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $model->archivedGuardProjectIds()))));
            if ($ids && Project::withTrashed()->whereIn('id', $ids)->whereNotNull('archived_at')->exists()) {
                throw new ProjectArchivedException();
            }
        };

        static::saving($guard);
        static::deleting($guard);
        static::restoring($guard);
    }
}
