<?php

namespace Tests\Feature;

use App\Exceptions\ProjectArchivedException;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class ArchiveProjectTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    private function archive(array $w): void
    {
        $this->actingAs($w['admin'])
            ->post(route('company.projects.archive', [$w['company']->slug, $w['project']]))
            ->assertRedirect(route('company.projects.index', $w['company']->slug));
    }

    public function test_archived_project_moves_from_active_to_archived_list(): void
    {
        $w = $this->workspace('acme');
        $this->archive($w);

        $this->assertNotNull($w['project']->fresh()->archived_at);

        $this->actingAs($w['admin'])
            ->get(route('company.projects.index', $w['company']->slug))
            ->assertOk()
            ->assertViewHas('projects', fn ($p) => $p->total() === 0);

        $this->actingAs($w['admin'])
            ->get(route('company.projects.index', [$w['company']->slug, 'view' => 'archived']))
            ->assertOk()
            ->assertSee('acme project');
    }

    public function test_archive_page_lists_only_archived_projects_of_own_company(): void
    {
        $w = $this->workspace('acme');
        $other = $this->workspace('other');
        $other['project']->update(['archived_at' => now()]);

        $this->actingAs($w['admin'])
            ->get(route('company.archive.index', $w['company']->slug))
            ->assertOk()
            ->assertViewHas('projects', fn ($p) => $p->total() === 0)
            ->assertSee('No archived projects.');

        $this->archive($w);

        $this->actingAs($w['admin'])
            ->get(route('company.archive.index', $w['company']->slug))
            ->assertOk()
            ->assertViewHas('projects', fn ($p) => $p->pluck('id')->all() === [$w['project']->id])
            ->assertSee('Unarchive');
    }

    public function test_archived_project_page_still_opens_with_banner(): void
    {
        $w = $this->workspace('acme');
        $this->archive($w);

        $this->actingAs($w['admin'])
            ->get(route('company.projects.show', [$w['company']->slug, $w['project']]))
            ->assertOk()
            ->assertSee('It is read-only until it is unarchived.');
    }

    public function test_tasks_of_archived_project_cannot_be_changed(): void
    {
        $w = $this->workspace('acme');
        $this->archive($w);

        $this->actingAs($w['admin'])
            ->patchJson(route('company.tasks.updateStatus', [$w['company']->slug, $w['task']]), ['status' => 'done'])
            ->assertStatus(423)
            ->assertJson(['message' => 'This project is archived. Unarchive it to make changes.']);
        $this->assertSame('todo', $w['task']->fresh()->status);

        $this->actingAs($w['admin'])
            ->post(route('company.tasks.comments.store', [$w['company']->slug, $w['task']]), ['comment' => 'hi'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(0, TaskComment::count());

        $this->actingAs($w['admin'])
            ->deleteJson(route('company.tasks.destroy', [$w['company']->slug, $w['task']]))
            ->assertStatus(423);
        $this->assertNotSoftDeleted($w['task']);
    }

    public function test_task_cannot_be_created_in_or_moved_out_of_archived_project(): void
    {
        $w = $this->workspace('acme');
        $w['project']->update(['archived_at' => now()]);

        $this->expectException(ProjectArchivedException::class);
        $w['task']->update(['project_id' => null]);
    }

    public function test_unarchive_makes_project_editable_again(): void
    {
        $w = $this->workspace('acme');
        $this->archive($w);

        $this->actingAs($w['admin'])
            ->post(route('company.projects.unarchive', [$w['company']->slug, $w['project']]))
            ->assertRedirect();

        $this->assertNull($w['project']->fresh()->archived_at);
        $w['task']->update(['title' => 'editable again']);
        $this->assertSame('editable again', $w['task']->fresh()->title);
    }

    public function test_tasks_of_archived_project_are_hidden_from_lists(): void
    {
        $w = $this->workspace('acme');
        $free = Task::factory()->create([
            'company_id' => $w['company']->id, 'project_id' => null,
            'created_by' => $w['admin']->id, 'title' => 'my own task',
        ]);
        $w['project']->update(['archived_at' => now()]);

        $ids = Task::notInArchivedProject()->where('company_id', $w['company']->id)->pluck('id')->all();
        $this->assertSame([$free->id], $ids);

        $this->actingAs($w['admin'])
            ->get(route('company.my-tasks.index', $w['company']->slug))
            ->assertOk()
            ->assertDontSee('acme secret task');
    }

    public function test_archived_project_can_still_be_deleted_and_restored(): void
    {
        $w = $this->workspace('acme');
        $this->archive($w);

        $this->actingAs($w['admin'])
            ->delete(route('company.projects.destroy', [$w['company']->slug, $w['project']]))
            ->assertRedirect();
        $this->assertSoftDeleted($w['project']);
        $this->assertSoftDeleted($w['task']);

        Project::withTrashed()->find($w['project']->id)->restore();
        $this->assertNotSoftDeleted($w['task']);
    }

    public function test_employee_cannot_archive(): void
    {
        $w = $this->workspace('acme');

        $this->actingAs($w['employee'])
            ->post(route('company.projects.archive', [$w['company']->slug, $w['project']]))
            ->assertForbidden();
        $this->assertNull($w['project']->fresh()->archived_at);
    }
}
