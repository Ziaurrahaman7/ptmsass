<?php

namespace App\Models;

use App\Models\Concerns\GuardsArchivedProject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Task extends Model
{
    use GuardsArchivedProject, HasFactory, SoftDeletes;
    protected $fillable = [
        'parent_task_id', 'project_id', 'section_id', 'company_id', 'created_by', 'assigned_to',
        'title', 'description', 'status', 'priority', 'start_date', 'due_date', 'list_group', 'position', 'custom_values', 'is_milestone',
        'recurrence', 'recurrence_until', 'recurrence_remaining', 'estimated_minutes', 'task_template_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'custom_values' => 'array',
        'parent_task_id' => 'integer',
        'project_id' => 'integer',
        'section_id' => 'integer',
        'company_id' => 'integer',
        'created_by' => 'integer',
        'assigned_to' => 'integer',
        'is_milestone' => 'boolean',
        'recurrence_until' => 'date',
        'recurrence_remaining' => 'integer',
        'estimated_minutes' => 'integer',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'task_project')->withTimestamps();
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
    
    public function assignees()
    {
        return $this->belongsToMany(User::class, 'task_assignees');
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'task_followers')->withTimestamps();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function comments()
    {
        return $this->hasMany(TaskComment::class);
    }

    public function attachments()
    {
        return $this->hasMany(TaskAttachment::class);
    }

    public function activities()
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
    
    public function parentTask()
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }
    
    public function subtasks()
    {
        return $this->hasMany(Task::class, 'parent_task_id');
    }

    public function blockedByLinks()
    {
        return $this->hasMany(TaskDependency::class, 'task_id');
    }

    public function blockingLinks()
    {
        return $this->hasMany(TaskDependency::class, 'depends_on_task_id');
    }

    public function blockedBy()
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'depends_on_task_id')
            ->withPivot('id', 'type')
            ->withTimestamps();
    }

    public function blocking()
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'depends_on_task_id', 'task_id')
            ->withPivot('id', 'type')
            ->withTimestamps();
    }

    public function approvals()
    {
        return $this->hasMany(TaskApproval::class);
    }

    protected static function booted(): void
    {
        static::created(function (Task $task) {
            if ($task->project_id && \Illuminate\Support\Facades\Schema::hasTable('task_project')) {
                $task->projects()->syncWithoutDetaching([$task->project_id]);
            }
        });

        // Soft delete no longer fires the database's ON DELETE CASCADE, so the
        // task's subtasks, comments and attachments are trashed here instead.
        // They share the parent's deleted_at, which is how restore finds them.
        static::deleted(function (Task $task) {
            if ($task->isForceDeleting()) {
                return;
            }
            static::cascadeSoftDelete([$task->id], $task->fromDateTime($task->deleted_at));
        });

        // deleted_at still holds its old value while "restoring" runs.
        static::restoring(function (Task $task) {
            if (! $task->deleted_at) {
                return;
            }
            static::cascadeRestore([$task->id], $task->fromDateTime($task->deleted_at));
        });

        // The database cascade removes child rows on a permanent delete, but
        // not the files on disk.
        static::forceDeleting(function (Task $task) {
            static::deleteAttachmentFiles([$task->id]);
            static::forceDeleteTree([$task->id], includeRoots: false);
        });
    }

    /**
     * Ids of the given tasks plus all their subtasks, at any depth.
     * $match narrows which subtask rows are followed (trashed ones are included).
     */
    protected static function withDescendantIds(array $rootIds, ?\Closure $match = null): array
    {
        $all = array_values(array_unique(array_map('intval', $rootIds)));
        $frontier = $all;

        while ($frontier) {
            $query = static::withTrashed()->whereIn('parent_task_id', $frontier);
            if ($match) {
                $match($query);
            }
            $children = array_diff($query->pluck('id')->map(fn ($id) => (int) $id)->all(), $all);
            $all = array_merge($all, $children);
            $frontier = array_values($children);
        }

        return $all;
    }

    /**
     * Trash the subtasks, comments and attachments of tasks that were just
     * trashed at $deletedAt. Rows already in Trash keep their own deleted_at.
     */
    public static function cascadeSoftDelete(array $taskIds, string $deletedAt): void
    {
        if (! $taskIds) {
            return;
        }

        $ids = static::withDescendantIds($taskIds, fn ($q) => $q->where(fn ($w) => $w
            ->whereNull('deleted_at')->orWhere('deleted_at', $deletedAt)));

        static::whereIn('id', $ids)->update(['deleted_at' => $deletedAt]);
        TaskComment::whereIn('task_id', $ids)->update(['deleted_at' => $deletedAt]);
        TaskAttachment::whereIn('task_id', $ids)->update(['deleted_at' => $deletedAt]);
    }

    /**
     * Bring back the subtasks, comments and attachments that were trashed
     * together with these tasks (same deleted_at). Items deleted on their
     * own, at another time, stay in Trash.
     */
    public static function cascadeRestore(array $taskIds, string $deletedAt): void
    {
        if (! $taskIds) {
            return;
        }

        $ids = static::withDescendantIds($taskIds, fn ($q) => $q->where('deleted_at', $deletedAt));
        $childIds = array_values(array_diff($ids, array_map('intval', $taskIds)));

        if ($childIds) {
            static::onlyTrashed()->whereIn('id', $childIds)
                ->where('deleted_at', $deletedAt)->update(['deleted_at' => null]);
        }
        TaskComment::onlyTrashed()->whereIn('task_id', $ids)
            ->where('deleted_at', $deletedAt)->update(['deleted_at' => null]);
        TaskAttachment::onlyTrashed()->whereIn('task_id', $ids)
            ->where('deleted_at', $deletedAt)->update(['deleted_at' => null]);
    }

    /**
     * Permanently delete the comments, attachments and subtasks of these
     * tasks, and the tasks themselves unless $includeRoots is false (the
     * caller is deleting them). Runs as bulk queries, without model events.
     */
    public static function forceDeleteTree(array $taskIds, bool $includeRoots = true): void
    {
        if (! $taskIds) {
            return;
        }

        $ids = static::withDescendantIds($taskIds);
        $doomed = $includeRoots ? $ids : array_values(array_diff($ids, array_map('intval', $taskIds)));

        TaskComment::withTrashed()->whereIn('task_id', $ids)->forceDelete();
        TaskAttachment::withTrashed()->whereIn('task_id', $ids)->forceDelete();
        if ($doomed) {
            static::withTrashed()->whereIn('id', $doomed)->update(['parent_task_id' => null]);
            static::withTrashed()->whereIn('id', $doomed)->forceDelete();
        }
    }

    /** Remove from disk the attachment files of these tasks and all their subtasks. */
    public static function deleteAttachmentFiles(array $taskIds): void
    {
        if (! $taskIds) {
            return;
        }

        $ids = static::withDescendantIds($taskIds);
        TaskAttachment::withTrashed()->whereIn('task_id', $ids)->pluck('file_path')
            ->filter()
            ->each(fn ($path) => Storage::disk('public')->delete($path));
    }

    public function statusColor(): string
    {
        return match($this->status) {
            'done'        => 'green',
            'in_progress' => 'blue',
            'in_review'   => 'purple',
            default       => 'gray',
        };
    }

    public function archivedGuardProjectIds(): array
    {
        return [$this->project_id, $this->getOriginal('project_id')];
    }

    /** Tasks with no project, or whose project is not archived. */
    public function scopeNotInArchivedProject($query)
    {
        return $query->where(fn ($q) => $q->whereNull('tasks.project_id')
            ->orWhereNotExists(fn ($s) => $s->from('projects')
                ->whereColumn('projects.id', 'tasks.project_id')
                ->whereNotNull('projects.archived_at')));
    }
}
