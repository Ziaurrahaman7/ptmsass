<?php

namespace App\Support;

use App\Models\Goal;
use App\Models\Portfolio;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * What the Trash page lists and how items in it are restored or removed.
 *
 * Only items deleted on their own are listed. Children trashed together with
 * a parent (same deleted_at) are hidden, because restoring or deleting the
 * parent takes them along.
 */
class Trash
{
    /** Days an item stays in Trash before trash:purge removes it for good. */
    public const RETENTION_DAYS = 30;

    /** type key => [model class, label] — also the order of the tabs. */
    public const TYPES = [
        'tasks'       => [Task::class, 'Tasks'],
        'projects'    => [Project::class, 'Projects'],
        'sections'    => [Section::class, 'Sections'],
        'goals'       => [Goal::class, 'Goals'],
        'portfolios'  => [Portfolio::class, 'Portfolios'],
        'attachments' => [TaskAttachment::class, 'Files'],
        'comments'    => [TaskComment::class, 'Comments'],
    ];

    public static function isType(string $type): bool
    {
        return array_key_exists($type, self::TYPES);
    }

    /** Trashed items of one type that the Trash page lists for a company. */
    public static function query(string $type, int $companyId): Builder
    {
        $class = self::TYPES[$type][0];
        $query = $class::onlyTrashed();

        return match ($type) {
            'tasks' => $query->where('company_id', $companyId)
                ->whereNotExists(fn ($q) => $q->from('projects')
                    ->whereColumn('projects.id', 'tasks.project_id')
                    ->whereColumn('projects.deleted_at', 'tasks.deleted_at'))
                ->whereNotExists(fn ($q) => $q->from('tasks as parent_tasks')
                    ->whereColumn('parent_tasks.id', 'tasks.parent_task_id')
                    ->whereColumn('parent_tasks.deleted_at', 'tasks.deleted_at'))
                ->with(['project' => fn ($q) => $q->withTrashed(), 'parentTask' => fn ($q) => $q->withTrashed()]),

            'sections' => $query->where('company_id', $companyId)
                ->whereNotExists(fn ($q) => $q->from('projects')
                    ->whereColumn('projects.id', 'sections.project_id')
                    ->whereColumn('projects.deleted_at', 'sections.deleted_at'))
                ->with(['project' => fn ($q) => $q->withTrashed()]),

            'attachments', 'comments' => $query
                ->whereIn('task_id', Task::withTrashed()->where('company_id', $companyId)->select('id'))
                ->whereNotExists(fn ($q) => $q->from('tasks')
                    ->whereColumn('tasks.id', $query->getModel()->getTable().'.task_id')
                    ->whereColumn('tasks.deleted_at', $query->getModel()->getTable().'.deleted_at'))
                ->with(['task' => fn ($q) => $q->withTrashed()]),

            default => $query->where('company_id', $companyId),
        };
    }

    /** One listed trashed item of the company, or 404. */
    public static function find(string $type, int $id, int $companyId): Model
    {
        return self::query($type, $companyId)->whereKey($id)->firstOrFail();
    }

    /** The name shown for an item in the list. */
    public static function title(string $type, Model $item): string
    {
        return match ($type) {
            'tasks', 'goals', 'portfolios' => (string) $item->title,
            'projects', 'sections' => (string) $item->name,
            'attachments' => (string) $item->file_name,
            'comments' => \Illuminate\Support\Str::limit(strip_tags((string) $item->comment), 80),
        };
    }

    /** Where the item lived, for the "Location" column. */
    public static function location(string $type, Model $item): ?string
    {
        return match ($type) {
            'tasks' => $item->parentTask
                ? 'Subtask of '.$item->parentTask->title
                : ($item->project?->name ?? 'My Tasks'),
            'sections' => $item->project?->name,
            'attachments', 'comments' => $item->task ? 'Task: '.$item->task->title : null,
            default => null,
        };
    }

    /**
     * Why the item cannot be restored yet, or null if it can. An item whose
     * parent is itself in Trash would come back invisible, so the parent has
     * to be restored first.
     */
    public static function restoreBlocker(string $type, Model $item): ?string
    {
        return match ($type) {
            'tasks' => match (true) {
                (bool) $item->parentTask?->trashed() => 'Restore the parent task "'.$item->parentTask->title.'" first.',
                (bool) $item->project?->trashed() => 'Restore the project "'.$item->project->name.'" first.',
                default => null,
            },
            'sections' => $item->project?->trashed() ? 'Restore the project "'.$item->project->name.'" first.' : null,
            'attachments', 'comments' => $item->task?->trashed() ? 'Restore the task "'.$item->task->title.'" first.' : null,
            default => null,
        };
    }
}
