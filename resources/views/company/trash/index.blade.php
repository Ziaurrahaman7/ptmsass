@php
    use App\Support\Trash;
    $canPurge = auth()->user()->hasPermission('settings.manage');
@endphp
<x-company-layout title="Trash">

<div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:16px; flex-wrap:wrap;">
    <div>
        <div style="font-size:20px; font-weight:600;">Trash</div>
        <div style="font-size:12px; color:var(--muted); margin-top:4px;">
            Deleted items stay here for {{ $retentionDays }} days, then they are removed for good.
            Restoring an item also brings back what was deleted with it.
        </div>
    </div>
</div>

<div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:14px;">
    @foreach($types as $key => [$class, $label])
    <a href="{{ route('company.trash.index', [$slug, 'type' => $key]) }}"
       class="{{ $type === $key ? 'ptm-btn-primary' : 'ptm-btn-ghost' }}"
       style="font-size:12px; padding:6px 12px; text-decoration:none; display:inline-flex; gap:6px; align-items:center;">
        {{ $label }}
        <span style="font-family:var(--mono); font-size:11px; opacity:.75;">{{ $counts[$key] }}</span>
    </a>
    @endforeach
</div>

<div class="ptm-card" style="overflow:hidden;">
<table class="ptm-table" style="width:100%; border-collapse:collapse; font-size:13px;">
<thead>
<tr>
    <th style="padding:12px 14px; text-align:left;">Name</th>
    <th style="padding:12px 14px; text-align:left;">Location</th>
    <th style="padding:12px 14px; text-align:left;">Deleted</th>
    <th style="padding:12px 14px; text-align:left;">Removed for good</th>
    <th style="padding:12px 14px;"></th>
</tr>
</thead>
<tbody>
@forelse($items as $item)
    @php
        $blocker = Trash::restoreBlocker($type, $item);
        $title = Trash::title($type, $item);
        $purgeAt = $item->deleted_at->copy()->addDays($retentionDays);
    @endphp
<tr>
    <td style="padding:12px 14px; max-width:360px;">
        <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $title }}">{{ $title !== '' ? $title : '(untitled)' }}</div>
    </td>
    <td style="padding:12px 14px; color:var(--muted); max-width:260px;">
        <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ Trash::location($type, $item) ?? '—' }}</div>
    </td>
    <td style="padding:12px 14px; font-family:var(--mono); font-size:12px;" title="{{ $item->deleted_at->format('Y-m-d H:i') }}">
        {{ $item->deleted_at->diffForHumans() }}
    </td>
    <td style="padding:12px 14px; font-family:var(--mono); font-size:12px; color:var(--muted);">
        {{ $purgeAt->isPast() ? 'Today' : $purgeAt->format('M j, Y') }}
    </td>
    <td style="padding:12px 14px;">
        <div style="display:flex; gap:6px; justify-content:flex-end;">
            @if($blocker)
                <button type="button" class="ptm-btn-ghost" style="font-size:11px; padding:6px 10px; opacity:.5; cursor:not-allowed;" title="{{ $blocker }}" disabled>Restore</button>
            @else
                <form method="POST" action="{{ route('company.trash.restore', [$slug, $type, $item->getKey()]) }}">
                    @csrf
                    <button class="ptm-btn-primary" style="font-size:11px; padding:6px 10px;">Restore</button>
                </form>
            @endif
            @if($canPurge)
                <form method="POST" action="{{ route('company.trash.destroy', [$slug, $type, $item->getKey()]) }}"
                      data-title="{{ $title }}"
                      onsubmit="return confirm('Delete &quot;' + this.dataset.title + '&quot; permanently? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button class="ptm-btn-danger" style="font-size:11px; padding:6px 10px;">Delete forever</button>
                </form>
            @endif
        </div>
        @if($blocker)
            <div style="font-size:11px; color:var(--muted); margin-top:4px; text-align:right;">{{ $blocker }}</div>
        @endif
    </td>
</tr>
@empty
<tr>
    <td colspan="5" style="padding:40px 14px; text-align:center; color:var(--muted);">
        No deleted {{ strtolower($types[$type][1]) }}.
    </td>
</tr>
@endforelse
</tbody>
</table>
</div>

@if($items->hasPages())
<div style="margin-top:14px;">{{ $items->links() }}</div>
@endif

</x-company-layout>
