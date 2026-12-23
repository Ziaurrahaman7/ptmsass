<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ArchiveController extends Controller
{
    public function index(Request $request, string $slug)
    {
        $this->authorize('viewAny', Project::class);

        $search = trim((string) $request->query('q'));

        $projects = Project::archived()
            ->where('company_id', auth()->user()->company_id)
            ->where('is_template', false)
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
            ->withCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done')])
            ->orderByDesc('archived_at')
            ->paginate(25)
            ->withQueryString();

        return view('company.archive.index', compact('projects', 'search'));
    }
}
