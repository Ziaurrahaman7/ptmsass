<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class SoftDeleteTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    private function subtaskOf(Task $parent, array $attrs = []): Task
    {
        return Task::factory()->create(array_merge([
            'company_id' => $parent->company_id,
            'project_id' => $parent->project_id,
            'created_by' => $parent->created_by,
            'parent_task_id' => $parent->id,
        ], $attrs));
    }

    private function commentOn(Task $task): TaskComment
    {
        return TaskComment::create(['task_id' => $task->id, 'user_id' => $task->created_by, 'comment' => 'hi']);
    }

    private function attachmentOn(Task $task, string $path = 'attachments/a.txt'): TaskAttachment
    {
        return TaskAttachment::create([
            'task_id' => $task->id, 'uploaded_by' => $task->created_by,
            'file_name' => 'a.txt', 'file_path' => $path, 'file_type' => 'text/plain', 'file_size' => 2,
        ]);
    }

    public function test_deleting_task_via_route_soft_deletes_it_and_its_children(): void
    {
        $w = $this->workspace('acme');
        $sub = $this->subtaskOf($w['task']);
        $subSub = $this->subtaskOf($sub, ['project_id' => null]);
        $comment = $this->commentOn($sub);

        $this->actingAs($w['admin'])
            ->delete(route('company.tasks.destroy', [$w['company']->slug, $w['task']]))
            ->assertRedirect();

        $this->assertSoftDeleted($w['task']);
        $this->assertSoftDeleted($sub);
        $this->assertSoftDeleted($subSub);
        $this->assertSoftDeleted($comment);
        $this->assertSame(0, Task::where('company_id', $w['company']->id)->count());
    }

    public function test_restoring_task_brings_back_children_trashed_with_it_only(): void
    {
        $w = $this->workspace('acme');
        $task = $w['task'];
        $keptInTrash = $this->subtaskOf($task);
        $comesBack = $this->subtaskOf($task);
        $comment = $this->commentOn($comesBack);

        $this->travel(-1)->minutes();
        $keptInTrash->delete();
        $this->travelBack();

        $task->delete();
        $task->restore();

        $this->assertNotSoftDeleted($task);
        $this->assertNotSoftDeleted($comesBack);
        $this->assertNotSoftDeleted($comment);
        $this->assertSoftDeleted($keptInTrash);
    }

    public function test_project_delete_and_restore_cascades_to_tasks_and_sections(): void
    {
        $w = $this->workspace('acme');
        $section = Section::create(['company_id' => $w['company']->id, 'project_id' => $w['project']->id, 'name' => 'Todo', 'position' => 0]);
        $w['task']->update(['section_id' => $section->id]);
        $sub = $this->subtaskOf($w['task']);
        $other = $this->workspace('globex');

        $this->actingAs($w['admin'])
            ->delete(route('company.projects.destroy', [$w['company']->slug, $w['project']]))
            ->assertRedirect();

        $this->assertSoftDeleted($w['project']);
        $this->assertSoftDeleted($w['task']);
        $this->assertSoftDeleted($sub);
        $this->assertSoftDeleted($section);
        $this->assertNotSoftDeleted($other['task']);

        Project::withTrashed()->find($w['project']->id)->restore();

        $this->assertNotSoftDeleted($w['task']);
        $this->assertNotSoftDeleted($sub);
        $this->assertNotSoftDeleted($section);
        $this->assertSame($section->id, $w['task']->fresh()->section_id);
    }

    public function test_deleting_section_moves_its_tasks_out_like_before(): void
    {
        $w = $this->workspace('acme');
        $section = Section::create(['company_id' => $w['company']->id, 'project_id' => $w['project']->id, 'name' => 'Todo', 'position' => 0]);
        $w['task']->update(['section_id' => $section->id]);

        $this->actingAs($w['admin'])
            ->delete(route('company.sections.destroy', [$w['company']->slug, $section]))
            ->assertRedirect();

        $this->assertSoftDeleted($section);
        $this->assertNotSoftDeleted($w['task']);
        $this->assertNull($w['task']->fresh()->section_id);
    }

    public function test_deleting_goal_keeps_sub_goals_as_top_level(): void
    {
        $w = $this->workspace('acme');
        $parent = Goal::create(['company_id' => $w['company']->id, 'owner_id' => $w['admin']->id, 'title' => 'Parent']);
        $child = Goal::create(['company_id' => $w['company']->id, 'owner_id' => $w['admin']->id, 'title' => 'Child', 'parent_goal_id' => $parent->id]);

        $parent->delete();

        $this->assertSoftDeleted($parent);
        $this->assertNull($child->fresh()->parent_goal_id);
    }

    public function test_attachment_file_kept_on_soft_delete_and_removed_on_force_delete(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('attachments/a.txt', 'hi');
        $w = $this->workspace('acme');
        $attachment = $this->attachmentOn($w['task']);

        $this->actingAs($w['admin'])
            ->delete(route('company.tasks.attachments.destroy', [$w['company']->slug, $attachment]));

        $this->assertSoftDeleted($attachment);
        Storage::disk('public')->assertExists('attachments/a.txt');

        TaskAttachment::withTrashed()->find($attachment->id)->forceDelete();
        Storage::disk('public')->assertMissing('attachments/a.txt');
    }

    public function test_force_deleting_project_removes_task_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('attachments/b.txt', 'hi');
        $w = $this->workspace('acme');
        $this->attachmentOn($this->subtaskOf($w['task']), 'attachments/b.txt');

        $w['project']->delete();
        Project::withTrashed()->find($w['project']->id)->forceDelete();

        Storage::disk('public')->assertMissing('attachments/b.txt');
        $this->assertSame(0, Task::withTrashed()->where('company_id', $w['company']->id)->count());
    }

    public function test_trashed_task_cannot_be_opened_or_used_as_parent(): void
    {
        $w = $this->workspace('acme');
        $w['task']->delete();

        $this->actingAs($w['admin'])
            ->get(route('company.tasks.show', [$w['company']->slug, $w['task']->id]))
            ->assertNotFound();

        $this->actingAs($w['admin'])
            ->post(route('company.tasks.store', [$w['company']->slug, $w['project']]), [
                'title' => 'Child of trashed', 'project_id' => $w['project']->id,
                'parent_task_id' => $w['task']->id, 'status' => 'todo', 'priority' => 'medium',
            ])
            ->assertSessionHasErrors('parent_task_id');
    }
}
