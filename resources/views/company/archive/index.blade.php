@php
    $canEdit = auth()->user()->hasPermission('project.edit');
    $canDelete = auth()->user()->hasPermission('project.delete');
@endphp
<x-company-layout title="Archive">

<div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:16px; flex-wrap:wrap;">
    <div>
        <div style="font-size:20px; font-weight:600;">Archive</div>
        <div style="font-size:12px; color:var(--muted); margin-top:4px;">
            Archived projects are read-only and hidden from lists. Unarchive a project to work on it again.
        </div>
    </div>
    <form method="GET" action="{{ route('company.archive.index', $slug) }}" style="display:flex; gap:6px;">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search archived projects…" class="ptm-input" style="font-size:12px; padding:6px 10px; min-width:220px;">
        <button class="ptm-btn-ghost" style="font-size:12px; padding:6px 12px;">Search</button>
    </form>
</div>

<div class="ptm-card" style="overflow:hidden;">
<table class="ptm-table" style="width:100%; border-collapse:collapse; font-size:13px;">
<thead>
<tr>
    <th style="padding:12px 14px; text-align:left;">Project</th>
    <th style="padding:12px 14px; text-align:left;">Tasks</th>
    <th style="padding:12px 14px; text-align:left;">Archived</th>
    <th style="padding:12px 14px;"></th>
</tr>
</thead>
<tbody>
@forelse($projects as $project)
<tr>
    <td style="padding:12px 14px; max-width:360px;">
        <a href="{{ route('company.projects.show', [$slug, $project]) }}" style="color:var(--text); text-decoration:none; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $project->name }}">{{ $project->name }}</a>
    </td>
    <td style="padding:12px 14px; font-family:var(--mono); font-size:12px; color:var(--muted);">
        {{ $project->done_tasks_count }} / {{ $project->tasks_count }} done
    </td>
    <td style="padding:12px 14px; font-family:var(--mono); font-size:12px;" title="{{ $project->archived_at->format('Y-m-d H:i') }}">
        {{ $project->archived_at->diffForHumans() }}
    </td>
    <td style="padding:12px 14px;">
        <div style="display:flex; gap:6px; justify-content:flex-end;">
            <a href="{{ route('company.projects.show', [$slug, $project]) }}" class="ptm-btn-ghost" style="font-size:11px; padding:6px 10px; text-decoration:none;">Open</a>
            @if($canEdit)
                <form method="POST" action="{{ route('company.projects.unarchive', [$slug, $project]) }}">
                    @csrf
                    <button class="ptm-btn-primary" style="font-size:11px; padding:6px 10px;">Unarchive</button>
                </form>
            @endif
            @if($canDelete)
                <form method="POST" action="{{ route('company.projects.destroy', [$slug, $project]) }}"
                      data-title="{{ $project->name }}"
                      onsubmit="return confirm('Move &quot;' + this.dataset.title + '&quot; to Trash?');">
                    @csrf
                    @method('DELETE')
                    <button class="ptm-btn-danger" style="font-size:11px; padding:6px 10px;">Move to Trash</button>
                </form>
            @endif
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="4" style="padding:40px 14px; text-align:center; color:var(--muted);">
        {{ $search !== '' ? 'No archived projects match "'.$search.'".' : 'No archived projects.' }}
    </td>
</tr>
@endforelse
</tbody>
</table>
</div>

@if($projects->hasPages())
<div style="margin-top:14px;">{{ $projects->links() }}</div>
@endif

</x-company-layout>
