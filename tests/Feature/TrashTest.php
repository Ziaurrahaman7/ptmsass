<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class TrashTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    private function subtaskOf(Task $parent, string $title): Task
    {
        return Task::factory()->create([
            'company_id' => $parent->company_id,
            'project_id' => $parent->project_id,
            'created_by' => $parent->created_by,
            'parent_task_id' => $parent->id,
            'title' => $title,
        ]);
    }

    public function test_lists_deleted_task_but_not_subtasks_deleted_with_it(): void
    {
        $w = $this->workspace('acme');
        $this->subtaskOf($w['task'], 'hidden child');
        $w['task']->delete();

        $this->actingAs($w['admin'])
            ->get(route('company.trash.index', $w['company']->slug))
            ->assertOk()
            ->assertSee('acme secret task')
            ->assertDontSee('hidden child');
    }

    public function test_does_not_list_or_restore_other_company_items(): void
    {
        $a = $this->workspace('acme');
        $b = $this->workspace('globex');
        $b['task']->delete();

        $this->actingAs($a['admin'])
            ->get(route('company.trash.index', $a['company']->slug))
            ->assertDontSee('globex secret task');

        $this->actingAs($a['admin'])
            ->post(route('company.trash.restore', [$a['company']->slug, 'tasks', $b['task']->id]))
            ->assertNotFound();
        $this->assertSoftDeleted($b['task']);
    }

    public function test_restore_brings_task_and_children_back(): void
    {
        $w = $this->workspace('acme');
        $child = $this->subtaskOf($w['task'], 'child');
        $w['task']->delete();

        $this->actingAs($w['admin'])
            ->post(route('company.trash.restore', [$w['company']->slug, 'tasks', $w['task']->id]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted($w['task']);
        $this->assertNotSoftDeleted($child);
    }

    public function test_task_cannot_be_restored_while_its_project_is_in_trash(): void
    {
        $w = $this->workspace('acme');
        $this->travel(-1)->hours();
        $w['task']->delete();
        $this->travelBack();
        $w['project']->delete();

        $this->actingAs($w['admin'])
            ->post(route('company.trash.restore', [$w['company']->slug, 'tasks', $w['task']->id]))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSoftDeleted($w['task']);

        // The project comes back without the task that was deleted on its own.
        $this->actingAs($w['admin'])
            ->post(route('company.trash.restore', [$w['company']->slug, 'projects', $w['project']->id]));
        $this->assertNotSoftDeleted($w['project']);
        $this->assertSoftDeleted($w['task']);
    }

    public function test_delete_forever_removes_task_tree_and_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('attachments/c.txt', 'hi');
        $w = $this->workspace('acme');
        $child = $this->subtaskOf($w['task'], 'child');
        TaskAttachment::create([
            'task_id' => $child->id, 'uploaded_by' => $w['admin']->id,
            'file_name' => 'c.txt', 'file_path' => 'attachments/c.txt', 'file_type' => 'text/plain', 'file_size' => 2,
        ]);
        $w['task']->delete();

        $this->actingAs($w['admin'])
            ->delete(route('company.trash.destroy', [$w['company']->slug, 'tasks', $w['task']->id]))
            ->assertRedirect();

        $this->assertNull(Task::withTrashed()->find($w['task']->id));
        $this->assertNull(Task::withTrashed()->find($child->id));
        $this->assertSame(0, TaskAttachment::withTrashed()->count());
        Storage::disk('public')->assertMissing('attachments/c.txt');
    }

    public function test_employee_cannot_open_admin_trash(): void
    {
        $w = $this->workspace('acme');

        $this->actingAs($w['employee'])
            ->get(route('company.trash.index', $w['company']->slug))
            ->assertForbidden();
    }

    public function test_purge_removes_only_items_older_than_retention(): void
    {
        $old = $this->workspace('acme');
        $recent = $this->workspace('globex');

        $this->travel(-31)->days();
        $old['project']->delete();
        $this->travelBack();
        $recent['task']->delete();

        $this->artisan('trash:purge')->assertSuccessful();

        $this->assertNull(Project::withTrashed()->find($old['project']->id));
        $this->assertNull(Task::withTrashed()->find($old['task']->id));
        $this->assertSoftDeleted($recent['task']);
    }
}
