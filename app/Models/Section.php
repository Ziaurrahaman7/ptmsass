<?php

namespace App\Models;

use App\Models\Concerns\GuardsArchivedProject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Section extends Model
{
    use GuardsArchivedProject, SoftDeletes;

    protected $fillable = [
        'company_id', 'project_id', 'name', 'position',
    ];

    protected $casts = [
        'company_id' => 'integer',
        'project_id' => 'integer',
        'position'   => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    protected static function booted(): void
    {
        // Same as before soft deletes (the FK's nullOnDelete): deleting a
        // section on its own moves its tasks out of it instead of hiding them.
        // A section trashed together with its project is updated in bulk and
        // does not run this, so the project restores with its sections intact.
        static::deleting(function (Section $section) {
            Task::where('section_id', $section->id)->update(['section_id' => null]);
        });
    }

    public function archivedGuardProjectIds(): array
    {
        return [$this->project_id];
    }
}
