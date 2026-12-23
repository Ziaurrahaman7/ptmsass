<?php

namespace App\Models;

use App\Models\Concerns\GuardsArchivedProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskAttachment extends Model
{
    use GuardsArchivedProject, SoftDeletes;

    protected $fillable = [
        'task_id', 'uploaded_by', 'file_name', 'file_path', 'file_type', 'file_size'
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    protected static function booted(): void
    {
        // A trashed attachment keeps its file so it can be restored; the file
        // is removed only when the attachment is deleted for good.
        static::forceDeleted(function (TaskAttachment $attachment) {
            if ($attachment->file_path) {
                Storage::disk('public')->delete($attachment->file_path);
            }
        });
    }

    public function archivedGuardProjectIds(): array
    {
        return [Task::withTrashed()->whereKey($this->task_id)->value('project_id')];
    }
}
