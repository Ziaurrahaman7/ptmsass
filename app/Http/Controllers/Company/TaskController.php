<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\TaskDependency;
use App\Models\User;
use App\Models\TaskApproval;
use App\Services\AutomationEngine;
use App\Services\TaskAttachmentIntake;
use App\Services\WorkspaceNotifier;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Return the section id only if it belongs to the given project (and company); else null.
     */
    private function validSectionId($sectionId, ?int $projectId): ?int
    {
        if (empty($sectionId) || ! $projectId) {
            return null;
        }

        $belongs = \App\Models\Section::where('id', $sectionId)
            ->where('project_id', $projectId)
            ->where('company_id', $this->companyId())
            ->exists();

        return $belongs ? (int) $sectionId : null;
    }

    private function companyId(): int
    {
        return auth()->user()->company_id;
    }

    private function priorityRule(): string
    {
        return 'in:' . \App\Models\Priority::forCompany($this->companyId())->pluck('slug')->implode(',');
    }

    private function defaultPriority(): string
    {
        return \App\Models\Priority::defaultSlugFor($this->companyId());
    }

    public function index(Request $request, string $slug)
    {
        $query = Task::where('company_id', $this->companyId())
            ->whereNull('parent_task_id')
            ->with(['project', 'assignee', 'assignees']);

        if ($request->filled('status'))   $query->where('status', $request->status);
        if ($request->filled('priority')) $query->where('priority', $request->priority);
        if ($request->filled('project'))  $query->where('project_id', $request->project);

        $tasks    = $query->latest()->paginate(20)->withQueryString();
        $projects = Project::notArchived()->where('company_id', $this->companyId())->orderBy('name')->get();
        $members  = auth()->user()->company->users()->where('is_active', true)->get();

        return view('company.tasks.index', compact('tasks', 'projects', 'members', 'slug'));
    }

    public function show(string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);
        
        $task->load(['project', 'assignee', 'assignees', 'comments.user', 'attachments.uploader', 'activities.user', 'subtasks.assignees']);
        $members = auth()->user()->company->users()->where('is_active', true)->get();
        
        return view('company.tasks.show', compact('task', 'members', 'slug'));
    }

    public function storeFromIndex(Request $request, string $slug)
    {
        $data = $request->validate([
            'parent_task_id' => 'nullable|exists:tasks,id,deleted_at,NULL',
            'project_id'  => ['required', 'exists:projects,id,deleted_at,NULL'],
            'section_id'  => 'nullable|exists:sections,id,deleted_at,NULL',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'required|in:todo,in_progress,in_review,done',
            'priority'    => 'required|' . $this->priorityRule(),
            'assigned_to' => 'nullable|exists:users,id',
            'assignees'   => 'nullable|array',
            'assignees.*' => 'exists:users,id',
            'due_date'    => 'nullable|date',
        ]);

        $project = Project::where('id', $data['project_id'])
            ->where('company_id', $this->companyId())
            ->firstOrFail();

        $task = Task::create([
            'parent_task_id' => $data['parent_task_id'] ?? null,
            'project_id' => $data['project_id'],
            'section_id' => $this->validSectionId($data['section_id'] ?? null, $project->id),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'company_id' => $this->companyId(),
            'created_by' => auth()->id(),
        ]);

        if (!empty($data['assignees'])) {
            $task->assignees()->attach($data['assignees']);
        }

        ActivityLog::create([
            'company_id' => $this->companyId(),
            'user_id' => auth()->id(),
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'action' => 'created',
            'description' => auth()->user()->name . ' created this task',
        ]);

        $assigneeIds = !empty($data['assignees']) ? $data['assignees'] : [];
        if ($task->assigned_to) {
            $assigneeIds[] = $task->assigned_to;
        }
        app(WorkspaceNotifier::class)->assigned($task, array_unique($assigneeIds), auth()->user());

        return redirect()->route('company.tasks.index', $slug)->with('success', 'Task created.');
    }

    public function store(Request $request, string $slug, Project $project)
    {
        abort_if($project->company_id !== $this->companyId(), 403);

        $data = $request->validate([
            'parent_task_id' => 'nullable|exists:tasks,id,deleted_at,NULL',
            'section_id'  => 'nullable|exists:sections,id,deleted_at,NULL',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'required|in:todo,in_progress,in_review,done',
            'priority'    => 'required|' . $this->priorityRule(),
            'assigned_to' => 'nullable|exists:users,id',
            'assignees'   => 'nullable|array',
            'assignees.*' => 'exists:users,id',
            'due_date'    => 'nullable|date',
        ]);

        $this->authorize('createTasks', $project);

        $task = Task::create([
            'parent_task_id' => $data['parent_task_id'] ?? null,
            'project_id' => $project->id,
            'section_id' => $this->validSectionId($data['section_id'] ?? null, $project->id),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'company_id' => $this->companyId(),
            'created_by' => auth()->id(),
        ]);
        
        if (!empty($data['assignees'])) {
            $task->assignees()->attach($data['assignees']);
        }
        
        ActivityLog::create([
            'company_id' => $this->companyId(),
            'user_id' => auth()->id(),
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'action' => 'created',
            'description' => auth()->user()->name . ' created this task',
        ]);
        
        $assigneeIds = !empty($data['assignees']) ? $data['assignees'] : [];
        if ($task->assigned_to) {
            $assigneeIds[] = $task->assigned_to;
        }
        app(WorkspaceNotifier::class)->assigned($task, array_unique($assigneeIds), auth()->user());
        app(AutomationEngine::class)->fire('task.created', $task);

        return back()->with('success', 'Task created.');
    }

    public function update(Request $request, string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);

        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'section_id'  => 'nullable|exists:sections,id,deleted_at,NULL',
            'status'      => 'required|in:todo,in_progress,in_review,done',
            'priority'    => 'required|' . $this->priorityRule(),
            'assigned_to' => 'nullable|exists:users,id',
            'assignees'   => 'nullable|array',
            'assignees.*' => 'exists:users,id',
            'due_date'    => 'nullable|date',
        ]);

        $changes = [];
        $oldAssignee = $task->assigned_to;
        $oldPriority = $task->priority;
        $oldDueDate = $task->due_date?->format('Y-m-d');
        $newDueDate = isset($data['due_date']) ? date('Y-m-d', strtotime($data['due_date'])) : null;
        $oldAssigneeIds = $task->assignees->pluck('id')->toArray();
        $newAssigneeIds = $data['assignees'] ?? [];
        
        if ($task->status !== $data['status']) {
            $changes[] = 'status from ' . $task->status . ' to ' . $data['status'];
        }
        if ($task->priority !== $data['priority']) {
            $changes[] = 'priority from ' . $task->priority . ' to ' . $data['priority'];
        }
        if ($task->assigned_to !== $data['assigned_to']) {
            $changes[] = 'assignee';
        }
        if ($oldDueDate !== $newDueDate) {
            $changes[] = 'due date';
        }
        if ($oldAssigneeIds != $newAssigneeIds) {
            $changes[] = 'assignees';
        }

        $task->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'section_id' => $this->validSectionId($data['section_id'] ?? null, $task->project_id),
            'status' => $data['status'],
            'priority' => $data['priority'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'due_date' => $data['due_date'] ?? null,
        ]);
        
        if (!empty($data['assignees'])) {
            $task->assignees()->sync($data['assignees']);
        } else {
            $task->assignees()->detach();
        }
        
        if (!empty($changes)) {
            ActivityLog::create([
                'company_id' => $this->companyId(),
                'user_id' => auth()->id(),
                'subject_type' => Task::class,
                'subject_id' => $task->id,
                'action' => 'updated',
                'description' => auth()->user()->name . ' updated ' . implode(', ', $changes),
            ]);
        }
        
        $notifier = app(WorkspaceNotifier::class);
        $added = $newAssigneeIds;
        if ($oldAssignee !== $task->assigned_to && $task->assigned_to) {
            $added[] = $task->assigned_to;
        }
        $added = array_values(array_unique(array_diff($added, $oldAssigneeIds)));
        if ($added) {
            $notifier->assigned($task, $added, auth()->user());
        }

        if ($oldPriority !== $task->priority) {
            $notifier->updated(
                $task,
                auth()->user(),
                'Task priority changed',
                auth()->user()->name.' changed priority of "'.$task->title.'" from '.$oldPriority.' to '.$task->priority
            );
        }

        if ($oldDueDate !== $newDueDate) {
            $dueDateMsg = $newDueDate ? 'to '.date('d M Y', strtotime($newDueDate)) : 'removed';
            $notifier->updated(
                $task,
                auth()->user(),
                'Task due date changed',
                auth()->user()->name.' changed due date of "'.$task->title.'" '.$dueDateMsg
            );
        }

        return back()->with('success', 'Task updated.');
    }

    public function destroy(string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);
        $task->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Task deleted.');
    }

    /**
     * Quick inline task creation (List view "Add task" row).
     */
    public function quickStore(Request $request, string $slug, Project $project)
    {
        abort_if($project->company_id !== $this->companyId(), 403);

        $data = $request->validate([
            'title'      => 'required|string|max:255',
            'section_id' => 'nullable|exists:sections,id,deleted_at,NULL',
        ]);

        Task::create([
            'project_id' => $project->id,
            'section_id' => $this->validSectionId($data['section_id'] ?? null, $project->id),
            'title'      => $data['title'],
            'status'     => 'todo',
            'priority'   => $this->defaultPriority(),
            'company_id' => $this->companyId(),
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Task added.');
    }

    /**
     * Reorder tasks within a section and/or move a task to another section (drag & drop).
     * Receives the target section and the ordered list of task ids in that section.
     */
    public function reorder(Request $request, string $slug, Project $project)
    {
        abort_if($project->company_id !== $this->companyId(), 403);

        $data = $request->validate([
            'section_id'  => 'nullable|exists:sections,id,deleted_at,NULL',
            'task_ids'    => 'required|array',
            'task_ids.*'  => 'integer',
        ]);

        $sectionId = $this->validSectionId($data['section_id'] ?? null, $project->id);

        foreach ($data['task_ids'] as $i => $tid) {
            Task::where('id', $tid)
                ->where('project_id', $project->id)
                ->where('company_id', $this->companyId())
                ->update(['section_id' => $sectionId, 'position' => $i]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Set a custom field value on a task (inline, AJAX).
     */
    public function setCustomValue(Request $request, string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);

        $data = $request->validate([
            'field_id' => 'required|exists:custom_fields,id',
            'value'    => 'nullable|string|max:2000',
        ]);

        // Ensure the field belongs to this task's project.
        $belongs = \App\Models\CustomField::where('id', $data['field_id'])
            ->where('project_id', $task->project_id)
            ->where('company_id', $this->companyId())
            ->exists();
        abort_if(! $belongs, 403);

        $values = $task->custom_values ?? [];
        $values[$data['field_id']] = $data['value'];
        $task->update(['custom_values' => $values]);

        return response()->json(['success' => true]);
    }

    /**
     * Inline single/partial field update from the List view (AJAX). Only updates the
     * fields actually present in the request.
     */
    public function inlineUpdate(Request $request, string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);
        $this->authorize('update', $task);

        $data = $request->validate([
            'title'       => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'status'      => 'sometimes|required|in:todo,in_progress,in_review,done',
            'priority'    => 'sometimes|required|' . $this->priorityRule(),
            'start_date'  => 'sometimes|nullable|date',
            'due_date'    => 'sometimes|nullable|date',
            'list_group'  => 'sometimes|nullable|in:recent,later',
            'section_id'  => 'sometimes|nullable|exists:sections,id,deleted_at,NULL',
            'estimated_minutes' => 'sometimes|nullable|integer|min:0|max:59999',
            'assignees'   => 'sometimes|array',
            'assignees.*' => 'exists:users,id',
        ]);

        $update = [];
        foreach (['title', 'description', 'status', 'priority', 'start_date', 'due_date', 'list_group', 'estimated_minutes'] as $field) {
            if ($request->has($field)) {
                $update[$field] = $data[$field] ?? null;
            }
        }
        if ($request->has('section_id')) {
            $update['section_id'] = $this->validSectionId($data['section_id'] ?? null, $task->project_id);
        }
        if (!empty($update)) {
            $task->update($update);
        }

        if ($request->has('assignees')) {
            $oldIds = $task->assignees()->pluck('users.id')->all();
            $task->assignees()->sync($data['assignees'] ?? []);
            $added = array_values(array_diff($data['assignees'] ?? [], $oldIds));
            if ($added) {
                app(WorkspaceNotifier::class)->assigned($task, $added, auth()->user());
            }
        }

        $task->load('assignees');

        return response()->json([
            'success' => true,
            'task' => [
                'id'         => $task->id,
                'title'      => $task->title,
                'status'     => $task->status,
                'priority'   => $task->priority,
                'due_date'   => $task->due_date?->format('Y-m-d'),
                'due_label'  => $task->due_date?->format('d M Y'),
                'overdue'    => $task->due_date && $task->due_date->isPast() && $task->status !== 'done',
                'section_id' => $task->section_id,
                'assignees'  => $task->assignees->map(fn($u) => [
                    'id'      => $u->id,
                    'name'    => $u->name,
                    'initial' => strtoupper(substr($u->name, 0, 1)),
                ])->values(),
            ],
        ]);
    }

    public function updateStatus(Request $request, string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);
        $this->authorize('update', $task);
        
        $request->validate(['status' => 'required|in:todo,in_progress,in_review,done']);
        
        $oldStatus = $task->status;
        $task->update(['status' => $request->status]);
        
        ActivityLog::create([
            'company_id' => $this->companyId(),
            'user_id' => auth()->id(),
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'action' => 'status_changed',
            'description' => auth()->user()->name . ' moved task from ' . $oldStatus . ' to ' . $request->status,
        ]);

        if ($oldStatus !== $request->status) {
            app(WorkspaceNotifier::class)->statusChanged($task, auth()->user(), $oldStatus, $request->status);
            app(AutomationEngine::class)->fire('task.status_changed', $task->fresh());
        }
        
        return response()->json(['success' => true]);
    }

    public function storeComment(Request $request, string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);
        $this->authorize('comment', $task);
        
        $request->validate([
            'comment' => 'required|string|max:4000',
            'mentioned_ids' => 'nullable|array',
            'mentioned_ids.*' => 'integer',
        ]);
        
        TaskComment::create([
            'task_id' => $task->id,
            'user_id' => auth()->id(),
            'comment' => $request->comment,
        ]);
        
        ActivityLog::create([
            'company_id' => $this->companyId(),
            'user_id' => auth()->id(),
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'action' => 'commented',
            'description' => auth()->user()->name . ' added a comment',
        ]);

        $members = User::where('company_id', $task->company_id)->where('is_active', true)->get();
        app(WorkspaceNotifier::class)->commented(
            $task,
            $request->comment,
            auth()->user(),
            $members,
            $request->input('mentioned_ids', [])
        );

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Comment added.');
    }

    public function destroyComment(string $slug, TaskComment $comment)
    {
        abort_if($comment->task->company_id !== $this->companyId(), 403);
        abort_if($comment->user_id !== auth()->id(), 403);

        $comment->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Comment deleted.');
    }
    
    public function storeAttachment(Request $request, string $slug, Task $task, TaskAttachmentIntake $intake)
    {
        abort_if($task->company_id !== $this->companyId(), 403);

        $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        $this->authorize('attach', $task);
        $intake->queue($task, $request->user(), $request->file('file'));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'queued' => true]);
        }

        return back()->with('success', 'Upload queued. The file will appear shortly — check Inbox if it takes a moment.');
    }

    public function destroyAttachment(string $slug, TaskAttachment $attachment)
    {
        abort_if($attachment->task->company_id !== $this->companyId(), 403);

        // Soft delete: the file stays on disk so the attachment can be restored
        // from Trash. TaskAttachment removes the file on a permanent delete.
        $attachment->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'File deleted.');
    }

    /**
     * Render the task detail panel (HTML fragment) used by the slide-in drawer.
     */
    public function panel(string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);

        $task->load([
            'project', 'projects', 'section', 'assignees', 'followers', 'comments.user',
            'attachments.uploader', 'subtasks.assignees',
        ]);
        $members  = auth()->user()->company->users()->where('is_active', true)->get();
        $sections = $task->project?->sections()->get() ?? collect();
        $canManageProjectLinks = auth()->user()->can('update', $task);
        $attachableProjects = $canManageProjectLinks
            ? Project::query()
                ->where('company_id', $this->companyId())
                ->whereNotIn('id', $task->projects->pluck('id'))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $taskLoggedMinutes = \App\Models\TimeEntry::loggedMinutesForTask($task->id);

        return view('company.tasks._panel', compact(
            'task', 'members', 'sections', 'slug', 'canManageProjectLinks', 'attachableProjects', 'taskLoggedMinutes'
        ));
    }

    /**
     * Add a subtask to a task (from the detail panel).
     */
    public function storeSubtask(Request $request, string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);

        $data = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        Task::create([
            'parent_task_id' => $task->id,
            'project_id'     => $task->project_id,
            'section_id'     => $task->section_id,
            'title'          => $data['title'],
            'status'         => 'todo',
            'priority'       => $this->defaultPriority(),
            'company_id'     => $this->companyId(),
            'created_by'     => auth()->id(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Subtask added.');
    }

    public function storeDependency(Request $request, string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);

        $data = $request->validate([
            'depends_on_task_id' => 'required|integer|exists:tasks,id,deleted_at,NULL',
            'type'               => 'sometimes|in:FS,SS,FF,SF',
        ]);

        $pred = Task::where('id', $data['depends_on_task_id'])
            ->where('company_id', $this->companyId())
            ->firstOrFail();

        abort_if($pred->project_id !== $task->project_id, 422, 'Dependency must be in the same project.');

        if ($this->dependencyWouldCycle((int) $task->id, (int) $pred->id)) {
            return response()->json(['success' => false, 'message' => 'That dependency would create a cycle.'], 422);
        }

        $link = TaskDependency::firstOrCreate(
            ['task_id' => $task->id, 'depends_on_task_id' => $pred->id],
            ['type' => $data['type'] ?? 'FS']
        );

        return response()->json([
            'success' => true,
            'dependency' => [
                'id'         => $link->id,
                'depends_on' => $pred->id,
                'type'       => $link->type,
            ],
        ]);
    }

    public function destroyDependency(string $slug, Task $task, TaskDependency $dependency)
    {
        abort_if($task->company_id !== $this->companyId(), 403);
        abort_if((int) $dependency->task_id !== (int) $task->id, 404);

        $dependency->delete();

        return response()->json(['success' => true]);
    }

    private function dependencyWouldCycle(int $taskId, int $dependsOnId): bool
    {
        if ($taskId === $dependsOnId) {
            return true;
        }

        $stack = [$dependsOnId];
        $seen = [];

        while ($stack) {
            $id = array_pop($stack);
            if ($id === $taskId) {
                return true;
            }
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            foreach (TaskDependency::where('task_id', $id)->pluck('depends_on_task_id') as $next) {
                $stack[] = (int) $next;
            }
        }

        return false;
    }

    public function storeFollower(Request $request, string $slug, Task $task)
    {
        abort_if($task->company_id !== $this->companyId(), 403);
        $data = $request->validate(['user_id' => 'nullable|exists:users,id']);
        $userId = $data['user_id'] ?? auth()->id();
        abort_if(! User::where('id', $userId)->where('company_id', $this->companyId())->exists(), 403);
        $task->followers()->syncWithoutDetaching([$userId]);

        return response()->json(['success' => true]);
    }

    public function destroyFollower(string $slug, Task $task, User $user)
    {
        abort_if($task->company_id !== $this->companyId(), 403);
        abort_if($user->company_id !== $this->companyId(), 403);
        $task->followers()->detach($user->id);

        return response()->json(['success' => true]);
    }

    public function attachProject(Request $request, string $slug, Task $task)
    {
        $this->authorize('update', $task);
        $data = $request->validate(['project_id' => 'required|exists:projects,id,deleted_at,NULL']);
        $project = Project::query()->where('company_id', $this->companyId())->findOrFail($data['project_id']);
        $this->authorize('view', $project);
        $task->projects()->syncWithoutDetaching([$project->id]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'project' => ['id' => $project->id, 'name' => $project->name]]);
        }

        return back()->with('success', 'Task linked to '.$project->name.'.');
    }

    public function detachProject(Request $request, string $slug, Task $task, Project $project)
    {
        $this->authorize('update', $task);
        abort_if((int) $project->company_id !== (int) $this->companyId(), 404);
        abort_if((int) $project->id === (int) $task->project_id, 422, 'Cannot unlink the primary project.');
        $task->projects()->detach($project->id);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Project unlinked.');
    }

    public function requestApproval(Request $request, string $slug, Task $task)
    {
        $this->authorize('update', $task);
        $data = $request->validate(['approver_id' => 'required|exists:users,id']);
        $approver = User::query()->where('company_id', $this->companyId())->findOrFail($data['approver_id']);

        $approval = TaskApproval::create([
            'task_id' => $task->id,
            'requested_by' => auth()->id(),
            'approver_id' => $approver->id,
            'status' => 'waiting',
        ]);

        app(WorkspaceNotifier::class)->personal(
            $approver,
            'task_approval',
            'Approval requested',
            auth()->user()->name.' asked you to review '.$task->title,
            '/'.$slug.'/admin/tasks/'.$task->id
        );

        return back()->with('success', 'Approval requested.');
    }

    public function decideApproval(Request $request, string $slug, Task $task, TaskApproval $approval)
    {
        abort_if((int) $approval->task_id !== (int) $task->id, 404);
        $this->authorize('approve', $task);
        abort_unless(
            auth()->id() === (int) $approval->approver_id || auth()->user()->isCompanyAdmin(),
            403
        );

        $data = $request->validate([
            'status' => 'required|in:approved,rejected,changes_requested',
            'note' => 'nullable|string|max:2000',
        ]);

        $approval->update([
            'status' => $data['status'],
            'note' => $data['note'] ?? null,
            'decided_at' => now(),
        ]);

        $requester = $approval->requester;
        if ($requester) {
            app(WorkspaceNotifier::class)->personal(
                $requester,
                'task_approval',
                'Approval '.$data['status'],
                $task->title,
                '/'.$slug.'/admin/tasks/'.$task->id
            );
        }

        return back()->with('success', 'Decision saved.');
    }

    public function setRecurrence(Request $request, string $slug, Task $task)
    {
        $this->authorize('update', $task);
        $data = $request->validate([
            'recurrence' => 'nullable|in:daily,weekly,monthly',
            'recurrence_until' => 'nullable|date',
            'recurrence_remaining' => 'nullable|integer|min:1',
        ]);
        $task->update($data);

        return back()->with('success', 'Recurrence saved.');
    }
}
