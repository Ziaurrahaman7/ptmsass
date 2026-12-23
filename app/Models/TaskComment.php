<?php

namespace App\Models;

use App\Models\Concerns\GuardsArchivedProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskComment extends Model
{
    use GuardsArchivedProject, SoftDeletes;

    protected $fillable = ['task_id', 'user_id', 'comment'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function archivedGuardProjectIds(): array
    {
        return [Task::withTrashed()->whereKey($this->task_id)->value('project_id')];
    }
}
