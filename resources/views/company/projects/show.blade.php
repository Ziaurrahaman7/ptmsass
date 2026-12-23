<x-company-layout :title="$project->name">

    @include('partials.archived-project-guard', ['project' => $project, 'unarchiveUrl' => auth()->user()->hasPermission('project.edit') ? route('company.projects.unarchive', [$slug, $project]) : null])

    @php
        $priorityStyles = $companyPriorities->mapWithKeys(fn($p) => [$p->slug => "color:{$p->color}; border-color:{$p->color}4d; background:{$p->color}14;"]);
        $defaultPriorityStyle = 'color:var(--muted); border-color:var(--border2); background:transparent;';
        $statusMeta = [
            'todo'        => ['label' => 'To Do',       'color' => '#6b7385'],
            'in_progress' => ['label' => 'In Progress', 'color' => '#22d3ee'],
            'in_review'   => ['label' => 'In Review',   'color' => '#a78bfa'],
            'done'        => ['label' => 'Done',        'color' => '#4ade80'],
        ];
        // Ordered groups: each section, then a "(No section)" bucket.
        $groups = [];
        $homeTasks = $tasks->filter(fn ($t) => (int) $t->project_id === (int) $project->id);
        foreach ($sections as $section) {
            $groups[] = ['id' => $section->id, 'name' => $section->name, 'tasks' => $homeTasks->where('section_id', $section->id), 'is_linked_group' => false];
        }
        $noSection = $homeTasks->whereNull('section_id');
        $groups[] = ['id' => null, 'name' => '(No section)', 'tasks' => $noSection, 'is_linked_group' => false];
        $linkedOnly = $tasks->filter(fn ($t) => (int) $t->project_id !== (int) $project->id);
        if ($linkedOnly->isNotEmpty()) {
            $groups[] = ['id' => null, 'name' => 'Linked from other projects', 'tasks' => $linkedOnly, 'is_linked_group' => true];
        }
        $cfWidths = str_repeat(' 160px', $customFields->count());
        $colGrid = 'grid-template-columns:minmax(360px,1.5fr) 150px 175px 150px 130px'.$cfWidths.' 44px;';
        $tableMinWidth = 360 + 649 + (160 * $customFields->count());
    @endphp

    <style>
        .al-cell { padding:9px 14px; border-right:1px solid var(--border); display:flex; align-items:center; min-width:0; }
        .al-row:hover { background:var(--surface2); }
        .al-row-actions { display:flex; align-items:center; gap:9px; flex-shrink:0; opacity:0; transition:opacity 0.12s; }
        .al-row:hover .al-row-actions { opacity:1; }
        .al-drag { flex-shrink:0; cursor:grab; color:var(--muted); opacity:0; transition:opacity 0.12s; display:flex; align-items:center; }
        .al-row:hover .al-drag { opacity:0.6; }
        .al-drag:hover { opacity:1 !important; }
        .al-drag:active { cursor:grabbing; }
        .sortable-ghost { opacity:0.35; }
        .col-menu.show { display:block !important; }
        .al-cfhead .al-cfdel { opacity:0; transition:opacity 0.12s; }
        .al-cfhead:hover .al-cfdel { opacity:1; }
        .sec-actions { visibility:hidden; opacity:0; transition:opacity 0.12s; }
        .al-sechead:hover .sec-actions, .sec-actions.pinned { visibility:visible; opacity:1; }
        .sa-btn { background:none; border:none; color:var(--muted); cursor:pointer; padding:4px 6px; border-radius:6px; display:flex; align-items:center; }
        .sa-btn:hover { color:var(--text); background:var(--surface2); }
        .sec-menu { display:none; position:absolute; top:calc(100% + 6px); left:0; width:250px; background:var(--surface); border:1px solid var(--border2); border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,0.45); z-index:70; padding:6px; }
        .sec-menu.show { display:block; }
        .sec-mi { display:flex; align-items:center; justify-content:flex-start; gap:10px; width:100%; text-align:left; background:none; border:none; color:var(--text); font-size:13px; font-family:var(--font); cursor:pointer; padding:8px 10px; border-radius:7px; position:relative; }
        .sec-mi:hover { background:var(--surface2); }
        .sec-mi > svg { color:var(--muted); flex-shrink:0; }
        .sec-mi.has-sub > svg:last-of-type { margin-left:auto; }
        .sec-sub { display:none; position:absolute; left:calc(100% + 4px); top:-6px; width:200px; background:var(--surface); border:1px solid var(--border2); border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,0.45); padding:6px; z-index:80; }
        .sec-mi.has-sub:hover .sec-sub { display:block; }
        .sec-sub button { display:flex; align-items:center; gap:10px; width:100%; text-align:left; background:none; border:none; color:var(--text); font-size:13px; font-family:var(--font); cursor:pointer; padding:8px 10px; border-radius:7px; }
        .sec-sub button:hover { background:var(--surface2); }
        .sec-sub button svg { color:var(--muted); flex-shrink:0; }
        .mv-opt { display:flex; align-items:center; gap:8px; width:100%; text-align:left; background:none; border:none; color:var(--text); font-size:13px; font-family:var(--font); cursor:pointer; padding:8px 10px; border-radius:7px; }
        .mv-opt:hover { background:var(--surface2); }
        .tb-btn { display:flex; align-items:center; gap:6px; background:none; border:none; color:var(--muted); font-size:13px; font-family:var(--font); cursor:pointer; padding:6px 10px; border-radius:7px; }
        .tb-btn:hover { color:var(--text); background:var(--surface2); }
        .tb-menu { display:none; position:absolute; top:calc(100% + 6px); right:0; background:var(--surface); border:1px solid var(--border2); border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,0.4); z-index:60; padding:8px; text-align:left; }
        .tb-menu.show { display:block; }
        .tb-mlabel { font-size:10px; color:var(--muted); font-family:var(--mono); text-transform:uppercase; letter-spacing:0.06em; padding:2px 8px 5px; }
        .tb-opt { display:flex; align-items:center; gap:8px; padding:6px 8px; border-radius:6px; cursor:pointer; font-size:13px; color:var(--text); }
        .tb-opt:hover { background:var(--surface2); }
        .tb-opt input { width:15px; height:15px; cursor:pointer; }
        .group-none .al-sechead { display:none; }
        .qf-pill { display:inline-flex; align-items:center; gap:7px; padding:8px 14px; border-radius:20px; border:1px solid var(--border2); background:transparent; color:var(--text); font-size:13px; font-family:var(--font); cursor:pointer; transition:all 0.15s; }
        .qf-pill:hover { border-color:var(--muted); }
        .qf-pill.active { background:rgba(34,211,238,0.12); border-color:rgba(34,211,238,0.5); color:var(--accent2); }
        .tb-field { display:flex; align-items:center; gap:10px; width:100%; text-align:left; background:none; border:none; color:var(--text); font-size:14px; font-family:var(--font); cursor:pointer; padding:9px 10px; border-radius:7px; }
        .tb-field:hover { background:var(--surface2); }
        .tb-field svg { color:var(--muted); flex-shrink:0; }
        .fg-group { border:1px solid var(--border); border-radius:8px; padding:10px 12px; background:var(--surface2); }
        .fg-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
        .fg-title { font-size:12px; font-weight:600; color:var(--text); }
        .fg-opts { display:flex; flex-wrap:wrap; gap:6px 14px; }
        .fg-opt { display:flex; align-items:center; gap:7px; font-size:13px; color:var(--text); cursor:pointer; }
        .fg-opt input { width:15px; height:15px; cursor:pointer; }
        .al-cfinput { background:var(--surface2); border:1px solid var(--border2); border-radius:6px; color:var(--text); font-size:12px; font-family:var(--font); padding:6px 9px; width:100%; }
        .al-cfinput:focus { outline:none; border-color:var(--accent2); }
        .al-cfinput::placeholder { color:var(--muted); }
        .al-gridrow > .al-cell:last-child { border-right:none; }
        .al-metaicon { display:flex; align-items:center; gap:3px; cursor:pointer; color:var(--muted); font-size:11px; font-family:var(--mono); background:none; border:none; padding:2px; }
        .al-metaicon:hover { color:var(--accent2); }
        .al-name-input { background:transparent; border:1px solid transparent; border-radius:6px; color:var(--text); font-size:13px; font-weight:500; padding:5px 8px; width:100%; font-family:var(--font); }
        .al-name-input:hover { background:rgba(255,255,255,0.04); }
        .al-name-input:focus { outline:none; background:var(--surface2); border-color:var(--accent2); }
        .al-pill { font-size:12px; font-family:var(--font); border:1px solid transparent; border-radius:6px; padding:5px 10px; cursor:pointer; width:100%; -webkit-appearance:none; appearance:none; }
        .al-pill:focus { outline:none; border-color:var(--accent2); }
        .al-date { background:transparent; border:1px solid transparent; border-radius:6px; color:var(--muted); font-size:12px; font-family:var(--mono); padding:5px 6px; width:100%; cursor:pointer; }
        .al-date:hover { background:rgba(255,255,255,0.04); }
        .al-date:focus { outline:none; background:var(--surface2); border-color:var(--accent2); }
        .al-date::-webkit-calendar-picker-indicator { filter:invert(0.6); cursor:pointer; }
        .al-tab { font-size:13px; font-weight:500; color:var(--muted); padding:10px 4px; cursor:pointer; border-bottom:2px solid transparent; background:none; border-top:none; border-left:none; border-right:none; font-family:var(--font); }
        .al-tab:hover { color:var(--text); }
        .al-tab.active { color:var(--text); border-bottom-color:var(--accent); }
        .al-tool { display:flex; align-items:center; gap:6px; background:none; border:none; color:var(--muted); font-size:12px; font-family:var(--font); cursor:pointer; padding:6px 8px; border-radius:6px; }
        .al-tool:hover { color:var(--text); background:var(--surface2); }
        .al-avatar { width:24px; height:24px; border-radius:6px; background:rgba(74,222,128,0.2); color:#4ade80; font-size:10px; font-weight:600; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .al-addrow input { background:transparent; border:none; color:var(--text); font-size:13px; padding:7px 8px; width:100%; font-family:var(--font); }
        .al-addrow input:focus { outline:none; }
        [x-cloak] { display:none !important; }
        .proj-opt-item { display:flex; align-items:center; gap:10px; width:100%; background:none; border:none; text-align:left; cursor:pointer; padding:8px 10px; border-radius:8px; color:var(--text); font-size:13px; font-family:var(--font); transition:background .12s; }
        .proj-opt-item:hover { background:var(--surface2); }
        .proj-opt-item svg { flex-shrink:0; color:var(--muted); }
    </style>

    @php
        $PROJ_ICONS = [
            'grid'   => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
            'chart'  => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
            'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
            'flag'   => '<path d="M4 3v18"/><path d="M4 4h11l-1.5 4L15 12H4"/>',
            'folder' => '<path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>',
            'star'   => '<path d="M12 3l2.6 5.6L21 9.3l-4.5 4.2 1.2 6L12 16.8 6.3 19.5l1.2-6L3 9.3l6.4-.7L12 3z"/>',
        ];
        $PROJ_COLORS = ['#6b7385','#f87171','#fb923c','#fbbf24','#a3e635','#4ade80','#22d3ee','#38bdf8','#2dd4bf','#60a5fa','#a78bfa','#e879f9','#ec4899','#f472b6','#94a3b8'];
        $projIconKey = $project->icon && isset($PROJ_ICONS[$project->icon]) ? $project->icon : 'grid';
        $latestStatus = $statusUpdates->first();
    @endphp

    @php
        $projectTab = request('tab', 'list');
        if (! in_array($projectTab, ['overview','list','board','calendar','gantt','workload','dashboard'], true)) {
            $projectTab = 'list';
        }
    @endphp
    <div x-data="{ tab: @js($projectTab) }"
         x-init="$watch('tab', v => { const u = new URL(location.href); u.searchParams.set('tab', v); if (v !== 'calendar') { u.searchParams.delete('month'); u.searchParams.delete('week'); u.searchParams.delete('scale'); } history.replaceState(null,'', u); })">

        {{-- Header --}}
        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:10px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <div style="width:32px; height:32px; border-radius:8px; background:{{ $project->color ?: 'var(--accent)' }}; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="{{ $project->color ? 'white' : '#0d0f12' }}" stroke-width="2.5">{!! $PROJ_ICONS[$projIconKey] !!}</svg>
                </div>
                <div>
                    <div style="font-size:17px; font-weight:600; letter-spacing:-0.3px; color:var(--text);">{{ $project->name }}</div>
                    @if($project->description)<div style="font-size:12px; color:var(--muted); margin-top:1px;">{{ $project->description }}</div>@endif
                </div>

                {{-- Title options dropdown --}}
                <div x-data="{ open: false, colorOpen: false }" style="position:relative;" @click.outside="open=false; colorOpen=false">
                    <button @click="open = !open" title="Project options" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; border-radius:6px; display:flex;" onmouseover="this.style.background='var(--surface2)'" onmouseout="this.style.background='none'">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div x-show="open" x-cloak style="position:absolute; top:calc(100% + 6px); left:0; z-index:60; background:var(--surface); border:1px solid var(--border2); border-radius:10px; padding:6px; width:250px; box-shadow:0 8px 24px rgba(0,0,0,.35);">
                        <a href="{{ route('company.projects.edit', [$slug, $project]) }}" class="proj-opt-item" style="text-decoration:none;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Edit project settings
                        </a>
                        <button type="button" @click.stop="colorOpen = !colorOpen" class="proj-opt-item">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2a10 10 0 100 20c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1.1.9-2 2-2h2.3c1.8 0 3.2-1.4 3.2-3.2C20.5 7.1 16.7 2 12 2z"/></svg>
                            <span style="flex:1;">Set color & icon</span>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>
                        <div x-show="colorOpen" x-cloak style="padding:10px 10px 4px;">
                            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                                @foreach($PROJ_COLORS as $c)
                                <button type="button" onclick="pickProjectColor('{{ $c }}')" style="width:22px; height:22px; border-radius:50%; border:2px solid {{ $project->color === $c ? 'var(--text)' : 'transparent' }}; background:{{ $c }}; cursor:pointer; padding:0; box-sizing:border-box;"></button>
                                @endforeach
                            </div>
                            <div style="display:flex; flex-wrap:wrap; gap:8px;">
                                @foreach($PROJ_ICONS as $key => $svg)
                                <button type="button" onclick="pickProjectIcon('{{ $key }}')" style="width:30px; height:30px; border-radius:8px; background:var(--surface2); border:2px solid {{ $projIconKey === $key ? 'var(--accent)' : 'transparent' }}; color:var(--muted); display:flex; align-items:center; justify-content:center; cursor:pointer;">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $svg !!}</svg>
                                </button>
                                @endforeach
                            </div>
                        </div>
                        <div style="border-top:1px solid var(--border); margin:6px 2px;"></div>
                        <button type="button" class="proj-opt-item" @click="open=false" onclick="copyProjectLink()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.5.5l2-2a5 5 0 00-7-7l-1 1"/><path d="M14 11a5 5 0 00-7.5-.5l-2 2a5 5 0 007 7l1-1"/></svg>
                            Copy project link
                        </button>
                        <button type="button" class="proj-opt-item" onclick="duplicateThisProject()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            Duplicate
                        </button>
                        <button type="button" class="proj-opt-item" onclick="saveProjectAsTemplate()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                            Save as template
                        </button>
                        <div x-data="{ portOpen: false }" style="position:relative;">
                            <button type="button" @click.stop="portOpen = !portOpen" class="proj-opt-item">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                                <span style="flex:1;">Add to portfolio</span>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                            </button>
                            <div x-show="portOpen" x-cloak style="position:absolute; top:0; left:calc(100% + 4px); width:220px; max-height:260px; overflow-y:auto; background:var(--surface); border:1px solid var(--border2); border-radius:10px; padding:6px; box-shadow:0 10px 30px rgba(0,0,0,.4); z-index:70;">
                                @forelse($portfolios as $pf)
                                <button type="button" class="proj-opt-item" @click="open=false" onclick="addProjectToPortfolio({{ $pf->id }})">{{ $pf->title }}</button>
                                @empty
                                <div style="padding:8px 10px; font-size:12px; color:var(--muted);">No portfolios yet</div>
                                @endforelse
                            </div>
                        </div>
                        <div style="border-top:1px solid var(--border); margin:6px 2px;"></div>
                        <button type="button" class="proj-opt-item" @click="open=false" onclick="openImportModal()">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Import
                        </button>
                        <a href="{{ route('company.projects.export', [$slug, $project]) }}" class="proj-opt-item" style="text-decoration:none;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Export tasks (CSV)
                        </a>
                        @if(auth()->user()->hasPermission('project.edit'))
                        <div style="border-top:1px solid var(--border); margin:6px 2px;"></div>
                        <form method="POST" action="{{ route($project->isArchived() ? 'company.projects.unarchive' : 'company.projects.archive', [$slug, $project]) }}"
                              @unless($project->isArchived()) onsubmit="return confirm('Archive this project? It is hidden from lists and becomes read-only until you unarchive it.')" @endunless>
                            @csrf
                            <button type="submit" class="proj-opt-item">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v11a1 1 0 001 1h12a1 1 0 001-1V8"/><path d="M10 12h4"/></svg>
                                {{ $project->isArchived() ? 'Unarchive project' : 'Archive project' }}
                            </button>
                        </form>
                        @endif
                        @if(auth()->user()->hasPermission('project.delete'))
                        <div style="border-top:1px solid var(--border); margin:6px 2px;"></div>
                        <form method="POST" action="{{ route('company.projects.destroy', [$slug, $project]) }}"
                              onsubmit="return confirm('Delete this project? It moves to Trash with its tasks and can be restored for {{ \App\Support\Trash::RETENTION_DAYS }} days.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="proj-opt-item" style="color:var(--danger);">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--danger);"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 011-1h6a1 1 0 011 1v2"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>
                                Delete project
                            </button>
                        </form>
                        @endif
                    </div>
                </div>

                {{-- Star / favorite --}}
                <button onclick="toggleProjectFavorite()" title="{{ $project->is_favorite ? 'Remove from favorites' : 'Add to favorites' }}" style="background:none; border:none; color:{{ $project->is_favorite ? '#fbbf24' : 'var(--muted)' }}; cursor:pointer; padding:4px; border-radius:6px; display:flex;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="{{ $project->is_favorite ? '#fbbf24' : 'none' }}" stroke="currentColor" stroke-width="1.8"><path d="M12 3l2.6 5.6L21 9.3l-4.5 4.2 1.2 6L12 16.8 6.3 19.5l1.2-6L3 9.3l6.4-.7L12 3z"/></svg>
                </button>

                {{-- Set status pill (narrative status-update feed, separate from the lifecycle status badge) --}}
                <div x-data="{ open: false }" style="position:relative;" @click.outside="open=false">
                    <button @click="open = !open" style="display:inline-flex; align-items:center; gap:6px; background:none; border:1px solid var(--border2); border-radius:20px; padding:5px 12px; cursor:pointer; font-size:12px; color:var(--text); font-family:var(--font);">
                        <span style="width:8px; height:8px; border-radius:50%; background:{{ $latestStatus?->color ?? 'transparent' }}; border:{{ $latestStatus ? 'none' : '1px solid var(--muted)' }};"></span>
                        {{ $latestStatus?->label ?? 'Set status' }}
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div x-show="open" x-cloak style="position:absolute; top:calc(100% + 6px); left:0; z-index:60; background:var(--surface); border:1px solid var(--border2); border-radius:12px; padding:14px; width:320px; box-shadow:0 10px 30px rgba(0,0,0,.4);">
                        <div style="font-size:12px; font-weight:600; color:var(--text); margin-bottom:10px;">Post status update</div>
                        <select id="statusUpdateSelect" style="width:100%; background:var(--bg); border:1px solid var(--border); border-radius:8px; padding:8px 10px; color:var(--text); font-size:13px; font-family:var(--font); margin-bottom:8px; box-sizing:border-box;">
                            <option value="on_track">On track</option>
                            <option value="at_risk">At risk</option>
                            <option value="off_track">Off track</option>
                            <option value="on_hold">On hold</option>
                        </select>
                        <textarea id="statusUpdateMessage" rows="3" placeholder="What's the update?" style="width:100%; background:var(--bg); border:1px solid var(--border); border-radius:8px; padding:8px 10px; color:var(--text); font-size:13px; font-family:var(--font); resize:vertical; margin-bottom:10px; box-sizing:border-box;"></textarea>
                        <button type="button" onclick="postStatusUpdate()" id="postStatusBtn" style="width:100%; background:var(--accent); border:none; color:#0a0f1a; border-radius:8px; padding:8px; font-size:13px; font-weight:600; cursor:pointer; font-family:var(--font);">Post update</button>

                        @if($statusUpdates->isNotEmpty())
                        <div style="border-top:1px solid var(--border); margin-top:14px; padding-top:10px; max-height:200px; overflow-y:auto;">
                            @foreach($statusUpdates as $su)
                            <div style="display:flex; gap:8px; margin-bottom:10px;">
                                <span style="width:8px; height:8px; border-radius:50%; background:{{ $su->color }}; margin-top:5px; flex-shrink:0;"></span>
                                <div style="min-width:0;">
                                    <div style="font-size:12px; color:var(--text);"><strong>{{ $su->label }}</strong> · {{ $su->user->name }} · <span style="color:var(--muted);">{{ $su->created_at->diffForHumans() }}</span></div>
                                    @if($su->message)<div style="font-size:12px; color:var(--muted); margin-top:2px;">{{ $su->message }}</div>@endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                {{-- Member avatars --}}
                <div style="display:flex; align-items:center;">
                    @foreach($projectMembers->take(4) as $i => $pm)
                    <div title="{{ $pm->name }}" style="width:30px; height:30px; border-radius:50%; background:#7c3aed; color:#fff; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center; border:2px solid var(--bg); margin-left:{{ $i > 0 ? '-8px' : '0' }}; position:relative; z-index:{{ 10 - $i }}; cursor:default;">{{ strtoupper(substr($pm->name,0,2)) }}</div>
                    @endforeach
                    @if($projectMembers->count() > 4)
                    <div style="width:30px; height:30px; border-radius:50%; background:var(--surface2); color:var(--muted); font-size:11px; font-weight:600; display:flex; align-items:center; justify-content:center; border:2px solid var(--bg); margin-left:-8px; cursor:pointer;" onclick="openShareModal()">+{{ $projectMembers->count() - 4 }}</div>
                    @endif
                    <button onclick="openShareModal()" title="Manage members" style="width:30px; height:30px; border-radius:50%; background:var(--surface2); border:2px dashed var(--border2); color:var(--muted); display:flex; align-items:center; justify-content:center; cursor:pointer; margin-left:-8px;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    </button>
                </div>

                {{-- Share button --}}
                <button onclick="openShareModal()" style="display:inline-flex; align-items:center; gap:6px; background:#2563eb; border:none; color:#fff; border-radius:8px; padding:7px 14px; font-size:13px; font-weight:600; cursor:pointer; font-family:var(--font);">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                    Share
                </button>

                {{-- Customize button --}}
                <button onclick="openCustomizePanel()" id="customizeBtn" style="display:inline-flex; align-items:center; gap:6px; background:var(--surface2); border:1px solid var(--border2); color:var(--text); border-radius:8px; padding:7px 14px; font-size:13px; font-weight:600; cursor:pointer; font-family:var(--font);">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    Customize
                </button>

                <span style="font-size:11px; font-family:var(--mono); padding:5px 10px; border-radius:6px; border:1px solid;
                    {{ $project->status === 'in_progress' ? 'color:#22d3ee; border-color:rgba(34,211,238,0.3); background:rgba(34,211,238,0.08);' :
                       ($project->status === 'completed' ? 'color:#4ade80; border-color:rgba(74,222,128,0.3); background:rgba(74,222,128,0.08);' :
                       ($project->status === 'on_hold' ? 'color:#fbbf24; border-color:rgba(251,191,36,0.3); background:rgba(251,191,36,0.08);' : 'color:var(--muted); border-color:var(--border2); background:transparent;')) }}">
                    {{ ucfirst(str_replace('_',' ',$project->status)) }}
                </span>
            </div>
        </div>

        {{-- Import tasks CSV modal --}}
        <div id="importTasksModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:1000; align-items:center; justify-content:center;">
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:26px; width:420px; max-width:95vw;">
                <div style="font-size:16px; font-weight:700; color:var(--text); margin-bottom:16px;">Import tasks from CSV</div>
                <p style="font-size:12px; color:var(--muted); margin:0 0 14px;">Columns: Title, Section, Status, Priority, Due date, Assignee, Description. Only Title is required.</p>
                <input type="file" id="importFileInput" accept=".csv,text/csv" style="width:100%; margin-bottom:16px; color:var(--text); font-size:13px;">
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="closeImportModal()" style="background:none; border:1px solid var(--border2); color:var(--muted); border-radius:8px; padding:8px 16px; font-size:13px; cursor:pointer; font-family:var(--font);">Cancel</button>
                    <button type="button" id="importSaveBtn" onclick="submitImportCsv()" style="background:var(--accent); border:none; color:#0a0f1a; border-radius:8px; padding:8px 20px; font-size:13px; font-weight:600; cursor:pointer; font-family:var(--font);">Import</button>
                </div>
            </div>
        </div>

        {{-- Edit Priority field modal --}}
        <div id="priorityFieldModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.6); z-index:500; align-items:flex-start; justify-content:center; padding-top:60px; overflow-y:auto;">
            @include('company.priorities._editor', ['closeAction' => "closePriorityFieldModal()"])
        </div>

        {{-- Progress / 6-month timeline / weekly execution (seo_dashboard style) --}}
        @php
            $timelineTasks = $tasks->map(fn($t) => [
                'id' => $t->id, 'title' => $t->title,
                'due' => $t->due_date?->format('Y-m-d'), 'status' => $t->status,
            ])->values();
            $timelineStart = ($project->start_date ?? $project->created_at)->format('Y-m-d');
        @endphp

        <style>
            .tl-metrics { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:14px; }
            .tl-mcard { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px 16px; }
            .tl-mlabel { font-size:11px; color:var(--muted); font-family:var(--mono); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:6px; }
            .tl-mvalue { font-size:24px; font-weight:600; letter-spacing:-0.5px; }
            .tl-msub { font-size:12px; color:var(--muted); margin-top:4px; }
            .tl-pbar { height:3px; background:var(--border); border-radius:2px; margin-top:8px; }
            .tl-pfill { height:100%; border-radius:2px; transition:width 0.3s; }
            .tl-section { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:16px 18px; margin-bottom:14px; }
            .tl-stitle { font-size:11px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.08em; font-family:var(--mono); margin-bottom:14px; }
            .tl-months { display:grid; grid-template-columns:repeat(6,1fr); gap:8px; }
            .tl-mblock { border:1px solid var(--border); border-radius:10px; overflow:hidden; cursor:pointer; transition:all 0.15s; }
            .tl-mblock:hover { border-color:var(--border2); }
            .tl-mblock.active { box-shadow:0 0 0 1px rgba(74,222,128,0.2); }
            .tl-mhead { padding:9px 11px; font-size:12px; font-weight:600; display:flex; align-items:center; justify-content:space-between; }
            .tl-mstatus { width:8px; height:8px; border-radius:50%; }
            .tl-mweeks { padding:0 11px 9px; display:flex; gap:4px; }
            .tl-wdot { flex:1; height:4px; border-radius:2px; }
            .tl-tabs { display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap; }
            .tl-tab { padding:6px 13px; border-radius:20px; border:1px solid var(--border); background:transparent; color:var(--muted); font-family:var(--font); font-size:12px; cursor:pointer; transition:all 0.15s; }
            .tl-tab:hover { border-color:var(--border2); color:var(--text); }
            .tl-tab.active { background:var(--surface2); border-color:var(--border2); color:var(--text); }
            .tl-tab.done { border-color:rgba(74,222,128,0.3); color:var(--accent); }
            .tl-task { display:flex; align-items:center; gap:10px; padding:9px 12px; background:var(--surface2); border-radius:8px; margin-bottom:6px; cursor:pointer; border:1px solid transparent; transition:all 0.15s; }
            .tl-task:hover { border-color:var(--border); }
            .tl-check { width:18px; height:18px; border-radius:5px; border:1.5px solid var(--border2); flex-shrink:0; display:flex; align-items:center; justify-content:center; transition:all 0.15s; }
            .tl-task.done .tl-check { background:var(--accent); border-color:var(--accent); }
        </style>

        <div id="timelineRoot"></div>

        <script>
        (function(){
            const TASKS = @json($timelineTasks);
            const GOALS = @json($project->month_goals ?: (object)[]);
            const PROJECT_ID = {{ $project->id }};
            const START = '{{ $timelineStart }}';
            const PAL = ['#4ade80','#22d3ee','#a78bfa','#fbbf24','#f87171','#fb923c'];
            const MN = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            const pad = n => String(n).padStart(2,'0');
            const esc = s => (s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');

            const sd = new Date(parseInt(START.slice(0,4)), parseInt(START.slice(5,7))-1, 1);
            const months = [];
            for(let i=0;i<6;i++){ const d=new Date(sd.getFullYear(), sd.getMonth()+i, 1); months.push({ y:d.getFullYear(), m:d.getMonth()+1, key:d.getFullYear()+'-'+pad(d.getMonth()+1), label:MN[d.getMonth()]+' '+d.getFullYear(), color:PAL[i] }); }

            const weekRanges = (y,m)=>{ const dim=new Date(y,m,0).getDate(); return [[1,7],[8,14],[15,21],[22,dim]]; };
            const tasksInMonth = mo => TASKS.filter(t=>t.due && t.due.slice(0,7)===mo.key);
            const tasksInWeek = (mo,r)=> tasksInMonth(mo).filter(t=>{ const d=parseInt(t.due.slice(8,10)); return d>=r[0]&&d<=r[1]; });
            const weekDone = wt => wt.length>0 && wt.every(t=>t.status==='done');

            const now = new Date();
            const curKey = now.getFullYear()+'-'+pad(now.getMonth()+1);
            let activeMonth = months.findIndex(mo=>mo.key===curKey); if(activeMonth<0) activeMonth=0;
            let activeWeek = 0;

            function syncRow(id, ns){
                const sel=document.querySelector('#row-'+id+' .al-status'); if(sel){ sel.value=ns; if(typeof applyStatus==='function') applyStatus(sel); }
                if(typeof updateDone==='function') updateDone(id, ns);
            }
            window.tlSelectMonth = i => { activeMonth=i; activeWeek=0; render(); };
            window.tlSelectWeek = i => { activeWeek=i; render(); };
            window.tlSaveGoal = (month, val) => {
                GOALS[month] = val;
                fetch(`/${slug}/admin/projects/${PROJECT_ID}/goal`, { method:'PATCH', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken,'Accept':'application/json'}, body:JSON.stringify({month, goal:val}) });
            };
            window.tlToggleTask = id => {
                const t=TASKS.find(x=>x.id===id); if(!t) return;
                const ns = t.status==='done' ? 'todo' : 'done'; t.status=ns;
                if(typeof patchField==='function') patchField(id,'status',ns);
                syncRow(id, ns); render();
            };
            window.tlToggleWeek = () => {
                const mo=months[activeMonth]; const wt=tasksInWeek(mo, weekRanges(mo.y,mo.m)[activeWeek]); if(!wt.length) return;
                const ns = wt.every(t=>t.status==='done') ? 'todo' : 'done';
                wt.forEach(t=>{ t.status=ns; if(typeof patchField==='function') patchField(t.id,'status',ns); syncRow(t.id, ns); });
                render();
            };

            /* ---- widget (section) show/hide ---- */
            const WIDGETS = [{key:'metrics',label:'Progress'},{key:'timeline',label:'6-Month Timeline'},{key:'goal',label:'Month Goal'},{key:'weekly',label:'Weekly Execution'}];
            const W_KEY = 'widgets_hidden_{{ $project->id }}';
            function getHiddenW(){ try { return new Set(JSON.parse(localStorage.getItem(W_KEY)||'[]')); } catch(e){ return new Set(); } }
            function saveHiddenW(s){ localStorage.setItem(W_KEY, JSON.stringify([...s])); }
            window.hideWidget = k => { const s=getHiddenW(); s.add(k); saveHiddenW(s); render(); };
            window.toggleWidget = (k,show) => { const s=getHiddenW(); if(show) s.delete(k); else s.add(k); saveHiddenW(s); render(); };
            window.toggleWidgetMenu = e => { e.stopPropagation(); const m=document.getElementById('wMenu'); if(m) m.style.display = (m.style.display==='block'?'none':'block'); };
            function xBtn(k){ return `<button onclick="hideWidget('${k}')" title="Hide section" style="background:none;border:none;color:var(--muted);cursor:pointer;padding:2px 7px;font-size:14px;line-height:1;border-radius:6px;" onmouseover="this.style.color='var(--danger)';this.style.background='var(--surface2)'" onmouseout="this.style.color='var(--muted)';this.style.background='transparent'">✕</button>`; }
            document.addEventListener('click', function(ev){ const m=document.getElementById('wMenu'); if(m && m.style.display==='block' && !m.contains(ev.target) && !ev.target.closest('[onclick*="toggleWidgetMenu"]')) m.style.display='none'; });

            function render(){
                const hw = getHiddenW();
                const total=TASKS.length, done=TASKS.filter(t=>t.status==='done').length;
                const pct = total? Math.round(done/total*100):0;
                let doneWeeks=0; months.forEach(mo=>weekRanges(mo.y,mo.m).forEach(r=>{ if(weekDone(tasksInWeek(mo,r))) doneWeeks++; }));
                const am=months[activeMonth]; const amTasks=tasksInMonth(am);

                let h='';

                // Sections (widget) control
                h+=`<div style="display:flex;justify-content:flex-end;margin-bottom:10px;position:relative;">
                    <button onclick="toggleWidgetMenu(event)" style="display:flex;align-items:center;gap:6px;background:none;border:1px solid var(--border2);color:var(--muted);font-size:12px;font-family:var(--font);cursor:pointer;padding:6px 12px;border-radius:8px;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        Sections${hw.size? ` <span style="color:var(--accent2);">${WIDGETS.length-hw.size}/${WIDGETS.length}</span>`:''}
                    </button>
                    <div id="wMenu" style="display:none;position:absolute;top:calc(100% + 6px);right:0;width:220px;background:var(--surface);border:1px solid var(--border2);border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,0.4);z-index:60;padding:8px;text-align:left;">
                        <div style="font-size:10px;color:var(--muted);font-family:var(--mono);text-transform:uppercase;letter-spacing:0.06em;padding:2px 8px 6px;">Show sections</div>
                        ${WIDGETS.map(w=>`<label style="display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:6px;cursor:pointer;font-size:13px;color:var(--text);" onmouseover="this.style.background='var(--surface2)'" onmouseout="this.style.background='transparent'"><input type="checkbox" ${hw.has(w.key)?'':'checked'} onchange="toggleWidget('${w.key}', this.checked)" style="width:15px;height:15px;cursor:pointer;"> ${w.label}</label>`).join('')}
                    </div>
                </div>`;

                if(!hw.has('metrics')){
                    h+=`<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;"><span class="tl-stitle" style="margin-bottom:0;">Progress</span>${xBtn('metrics')}</div>`;
                    h+=`<div class="tl-metrics">
                        <div class="tl-mcard"><div class="tl-mlabel">Overall Progress</div><div class="tl-mvalue" style="color:${am.color}">${pct}%</div><div class="tl-pbar"><div class="tl-pfill" style="width:${pct}%;background:${am.color}"></div></div></div>
                        <div class="tl-mcard"><div class="tl-mlabel">Tasks Done</div><div class="tl-mvalue">${done}<span style="font-size:15px;color:var(--muted)"> / ${total}</span></div><div class="tl-msub">across all months</div></div>
                        <div class="tl-mcard"><div class="tl-mlabel">Weeks Complete</div><div class="tl-mvalue">${doneWeeks}<span style="font-size:15px;color:var(--muted)"> / 24</span></div><div class="tl-msub">fully-done weeks</div></div>
                        <div class="tl-mcard"><div class="tl-mlabel">Selected Month</div><div class="tl-mvalue" style="font-size:16px;line-height:1.3">${am.label}</div><div class="tl-msub">Month ${activeMonth+1} of 6 · ${amTasks.length} tasks</div></div>
                    </div>`;
                }

                if(!hw.has('timeline')){
                    h+=`<div class="tl-section"><div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;"><span class="tl-stitle" style="margin-bottom:0;">6-Month Timeline</span>${xBtn('timeline')}</div><div class="tl-months">`;
                    months.forEach((mo,mi)=>{
                        const ranges=weekRanges(mo.y,mo.m); const mt=tasksInMonth(mo);
                        const allDone=mt.length>0 && mt.every(t=>t.status==='done'); const someDone=mt.some(t=>t.status==='done');
                        const statusColor = allDone? '#4ade80' : someDone? mo.color : 'var(--border2)';
                        const active = mi===activeMonth;
                        h+=`<div class="tl-mblock ${active?'active':''}" onclick="tlSelectMonth(${mi})" style="${active?`border-color:${mo.color}`:''}">
                            <div class="tl-mhead" style="color:${active?mo.color:'var(--muted)'}">M${mi+1}<div class="tl-mstatus" style="background:${statusColor}"></div></div>
                            <div style="padding:0 11px 4px;font-size:11px;color:var(--muted);line-height:1.3">${mo.label}</div>
                            <div class="tl-mweeks">${ranges.map((r,wi)=>{ const wt=tasksInWeek(mo,r); const c=weekDone(wt)?mo.color:(active&&wi===activeWeek?mo.color+'55':(wt.length?'var(--border2)':'var(--border)')); return `<div class="tl-wdot" style="background:${c}"></div>`; }).join('')}</div>
                        </div>`;
                    });
                    h+=`</div></div>`;
                }

                if(!hw.has('goal')){
                    const goalVal = GOALS[activeMonth+1] || '';
                    h+=`<div class="tl-section" style="border-color:${am.color}33;"><div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;"><span class="tl-stitle" style="margin-bottom:0;">Month ${activeMonth+1} Goal</span>${xBtn('goal')}</div>
                        <textarea onchange="tlSaveGoal(${activeMonth+1}, this.value)" placeholder="Set the goal for ${am.label}..." style="width:100%;background:var(--surface2);border:1px solid var(--border2);border-radius:8px;color:var(--text);font-size:14px;font-family:var(--font);padding:11px 13px;resize:vertical;line-height:1.6;min-height:62px;">${esc(goalVal)}</textarea>
                    </div>`;
                }

                if(!hw.has('weekly')){
                    h+=`<div class="tl-section"><div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;"><span class="tl-stitle" style="margin-bottom:0;">Weekly Execution — ${am.label}</span>${xBtn('weekly')}</div><div class="tl-tabs">`;
                    const ranges=weekRanges(am.y,am.m);
                    ranges.forEach((r,wi)=>{ const wt=tasksInWeek(am,r); const isDone=weekDone(wt); h+=`<button class="tl-tab ${wi===activeWeek?'active':''} ${isDone?'done':''}" onclick="tlSelectWeek(${wi})">${isDone?'✓ ':''}Week ${wi+1} · ${r[0]}–${r[1]} ${MN[am.m-1]} <span style="opacity:0.55">(${wt.length})</span></button>`; });
                    h+=`</div>`;

                    const wr=ranges[activeWeek]; const wt=tasksInWeek(am,wr);
                    const wdoneCount=wt.filter(t=>t.status==='done').length; const wpct=wt.length?Math.round(wdoneCount/wt.length*100):0;
                    h+=`<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:12px;">
                        <div><div style="font-size:15px;font-weight:600;">Week ${activeWeek+1}</div>
                        <div style="font-size:11px;color:var(--muted);margin-top:3px;">${wdoneCount}/${wt.length} tasks · ${wpct}% done</div>
                        <div class="tl-pbar" style="width:200px;margin-top:6px;"><div class="tl-pfill" style="width:${wpct}%;background:${am.color}"></div></div></div>
                        ${wt.length? `<button onclick="tlToggleWeek()" style="padding:7px 14px;border-radius:8px;border:1px solid ${wpct===100?am.color:'var(--border2)'};background:${wpct===100?am.color+'22':'transparent'};color:${wpct===100?am.color:'var(--muted)'};font-size:12px;cursor:pointer;font-family:var(--font);white-space:nowrap;">${wpct===100?'✓ Week Complete':'Mark all complete'}</button>`:''}
                    </div>`;

                    if(!wt.length){ h+=`<div style="font-size:12px;color:var(--muted);font-family:var(--mono);padding:6px 0;">No tasks scheduled for this week.</div>`; }
                    else { h+=`<div>`; wt.forEach(t=>{ h+=`<div class="tl-task ${t.status==='done'?'done':''}" onclick="tlToggleTask(${t.id})">
                        <div class="tl-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#0d0f12" stroke-width="3" style="opacity:${t.status==='done'?1:0}"><polyline points="20 6 9 17 4 12"/></svg></div>
                        <div style="font-size:13px;line-height:1.5;${t.status==='done'?'text-decoration:line-through;color:var(--muted);':''}">${esc(t.title)}</div>
                    </div>`; }); h+=`</div>`; }
                    h+=`</div>`;
                }

                document.getElementById('timelineRoot').innerHTML=h;
            }
            render();
        })();
        </script>

        {{-- Tabs --}}
        <div style="display:flex; align-items:center; gap:20px; border-bottom:1px solid var(--border); margin-bottom:16px;">
            <button class="al-tab" :class="{ 'active': tab==='overview' }" @click="tab='overview'">Overview</button>
            <button class="al-tab" :class="{ 'active': tab==='list' }" @click="tab='list'">List</button>
            <button class="al-tab" :class="{ 'active': tab==='board' }" @click="tab='board'">Board</button>
            <button class="al-tab" :class="{ 'active': tab==='calendar' }" @click="tab='calendar'">Calendar</button>
            <button class="al-tab" :class="{ 'active': tab==='gantt' }" @click="tab='gantt'">Timeline</button>
            <button class="al-tab" :class="{ 'active': tab==='workload' }" @click="tab='workload'">Workload</button>
            <button class="al-tab" :class="{ 'active': tab==='dashboard' }" @click="tab='dashboard'">Dashboard</button>
        </div>

        {{-- ============================ LIST TAB ============================ --}}
        <div x-show="tab==='list'">

            {{-- Toolbar --}}
            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <button onclick="focusFirstAdd()" class="ptm-btn-primary" style="display:flex; align-items:center; gap:7px; font-size:13px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Add task
                    </button>
                    <form method="POST" action="{{ route('company.sections.store', [$slug, $project]) }}" style="display:flex; align-items:center; gap:6px;">
                        @csrf
                        <input type="text" name="name" placeholder="Add section..." required class="ptm-input" style="font-size:12px; padding:7px 11px; width:170px;">
                        <button type="submit" class="ptm-btn-ghost" style="display:flex; align-items:center; gap:6px; font-size:12px; white-space:nowrap;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Add section
                        </button>
                    </form>
                </div>
                <div class="al-toolbar" style="display:flex; align-items:center; gap:2px;">
                    {{-- Filter --}}
                    <div style="position:relative;">
                        <button class="tb-btn" onclick="tbToggle(event,'tbFilter')" id="tbFilterBtn">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                            Filter <span id="tbFilterCount" style="display:none; color:var(--accent2); font-family:var(--mono);"></span>
                        </button>
                        <div id="tbFilter" class="tb-menu" style="width:480px; max-width:92vw; padding:18px 20px;">
                            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
                                <span style="font-size:16px; font-weight:600; color:var(--text);">Filters</span>
                                <button onclick="tbClearFilters()" style="background:none; border:none; color:var(--muted); font-size:13px; cursor:pointer; font-family:var(--font);" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">Clear</button>
                            </div>
                            <div class="tb-mlabel" style="padding-left:0;">Quick filters</div>
                            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:8px;">
                                <button class="qf-pill" data-qf="incomplete" onclick="tbQuick('incomplete')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/></svg> Incomplete tasks
                                </button>
                                <button class="qf-pill" data-qf="completed" onclick="tbQuick('completed')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg> Completed tasks
                                </button>
                                <button class="qf-pill" data-qf="mine" onclick="tbQuick('mine')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/></svg> Just my tasks
                                </button>
                                <button class="qf-pill" data-qf="due_this_week" onclick="tbQuick('due_this_week')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg> Due this week
                                </button>
                                <button class="qf-pill" data-qf="due_next_week" onclick="tbQuick('due_next_week')">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg> Due next week
                                </button>
                            </div>
                            {{-- active filter groups render here --}}
                            <div id="tbFilterGroups" style="margin-top:12px; display:flex; flex-direction:column; gap:10px;"></div>

                            <div style="border-top:1px solid var(--border); margin-top:14px; padding-top:12px; position:relative;">
                                <button onclick="tbToggleAddFields(event)" style="display:flex; align-items:center; gap:7px; background:none; border:none; color:var(--muted); font-size:13px; cursor:pointer; font-family:var(--font);" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                    Add filter
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                                </button>
                                <div id="tbAddFields" style="display:none; position:absolute; bottom:calc(100% + 6px); left:0; width:240px; background:var(--surface); border:1px solid var(--border2); border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,0.45); z-index:70; padding:6px; max-height:320px; overflow-y:auto;">
                                    <button class="tb-field" onclick="addFilterField('completion')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg> Completion status</button>
                                    <button class="tb-field" onclick="addFilterField('due')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg> Due date</button>
                                    <button class="tb-field" onclick="addFilterField('createdby')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/></svg> Created by</button>
                                    <button class="tb-field" onclick="addFilterField('created')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> Created on</button>
                                    <button class="tb-field" onclick="addFilterField('modified')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/></svg> Last modified on</button>
                                    <button class="tb-field" onclick="addFilterField('assignee')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/></svg> Assignee</button>
                                    <button class="tb-field" onclick="addFilterField('status')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/></svg> Status</button>
                                    <button class="tb-field" onclick="addFilterField('priority')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/></svg> Priority</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- Sort --}}
                    <div style="position:relative;">
                        <button class="tb-btn" onclick="tbToggle(event,'tbSort')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5h10M11 9h7M11 13h4M3 17l3 3 3-3M6 18V4"/></svg>
                            Sort
                        </button>
                        <div id="tbSort" class="tb-menu" style="width:210px;">
                            <div class="tb-mlabel" style="padding-left:0;">Sort by</div>
                            @php $sortOpts = [
                                ['default','Default','<circle cx="12" cy="12" r="9"/>'],
                                ['due','Due date','<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/>'],
                                ['assignee','Assignee','<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/>'],
                                ['createdby','Created by','<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/>'],
                                ['created','Created on','<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
                                ['modified','Last modified on','<path d="M12 20h9M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>'],
                                ['title','Alphabetical','<path d="M5 19l4-12 4 12M6.5 15h5M15 8h5M15 8l2.5 6M20 8l-2.5 6"/>'],
                                ['status','Status','<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>'],
                                ['priority','Priority','<path d="M4 21V4M4 4l14 4-14 4"/>'],
                            ]; @endphp
                            @foreach($sortOpts as $o)
                            <label class="tb-opt"><input type="radio" name="tbsort" value="{{ $o[0] }}" {{ $o[0]==='default'?'checked':'' }} onchange="tbSetSort('{{ $o[0] }}')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $o[2] !!}</svg> {{ $o[1] }}</label>
                            @endforeach
                        </div>
                    </div>
                    {{-- Group --}}
                    <div style="position:relative;">
                        <button class="tb-btn" onclick="tbToggle(event,'tbGroup')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="4" rx="1"/><rect x="3" y="10" width="18" height="4" rx="1"/><rect x="3" y="17" width="18" height="4" rx="1"/></svg>
                            Group
                        </button>
                        <div id="tbGroup" class="tb-menu" style="width:380px; max-width:92vw; padding:18px 20px;">
                            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
                                <span style="font-size:16px; font-weight:600; color:var(--text);">Groups</span>
                                <button onclick="setGroupBy('section')" style="background:none; border:none; color:var(--muted); font-size:13px; cursor:pointer; font-family:var(--font);" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">Clear</button>
                            </div>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <svg width="12" height="16" viewBox="0 0 24 24" fill="var(--muted)" style="flex-shrink:0;"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
                                <div style="position:relative; flex:1;">
                                    <button onclick="toggleGroupFields(event)" style="display:flex; align-items:center; justify-content:space-between; width:100%; gap:8px; background:var(--surface2); border:1px solid var(--border2); border-radius:8px; padding:10px 12px; color:var(--text); font-size:14px; font-family:var(--font); cursor:pointer;">
                                        <span style="display:flex; align-items:center; gap:8px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg> <span id="gbLabel">Sections</span></span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                                    </button>
                                    <div id="gbFields" style="display:none; position:absolute; top:calc(100% + 6px); left:0; width:260px; background:var(--surface); border:1px solid var(--border2); border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,0.45); z-index:80; padding:6px; max-height:340px; overflow-y:auto;">
                                        @php $groupFields = [
                                            ['section','Sections','<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>'],
                                            ['due','Due date','<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/>'],
                                            ['assignee','Assignee','<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/>'],
                                            ['createdby','Created by','<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0114 0"/>'],
                                            ['created','Created on','<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
                                            ['modified','Last modified on','<path d="M12 20h9M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>'],
                                            ['status','Status','<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>'],
                                            ['priority','Priority','<path d="M4 21V4M4 4l14 4-14 4"/>'],
                                            ['none','None','<circle cx="12" cy="12" r="9"/><line x1="5" y1="5" x2="19" y2="19"/>'],
                                        ]; @endphp
                                        @foreach($groupFields as $gf)
                                        <button class="tb-field" onclick="setGroupBy('{{ $gf[0] }}')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $gf[2] !!}</svg> {{ $gf[1] }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <div style="position:relative;">
                                    <button onclick="toggleOrderMenu(event)" style="display:flex; align-items:center; gap:8px; background:var(--surface2); border:1px solid var(--border2); border-radius:8px; padding:10px 12px; color:var(--text); font-size:14px; font-family:var(--font); cursor:pointer; white-space:nowrap;">
                                        <span id="goLabel">Custom order</span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                                    </button>
                                    <div id="goMenu" style="display:none; position:absolute; top:calc(100% + 6px); right:0; width:180px; background:var(--surface); border:1px solid var(--border2); border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,0.45); z-index:80; padding:6px;">
                                        <button class="tb-field" onclick="setGroupOrder('custom')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 13l4 4L19 7"/></svg> Custom order</button>
                                        <button class="tb-field" onclick="setGroupOrder('asc')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5h10M11 9h7M11 13h4M4 17l3-3 3 3M7 14V4"/></svg> Ascending</button>
                                        <button class="tb-field" onclick="setGroupOrder('desc')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5h4M11 9h7M11 13h10M4 7l3 3 3-3M7 6v10"/></svg> Descending</button>
                                    </div>
                                </div>
                            </div>
                            <button onclick="document.getElementById('gbFields').style.display='block'" style="margin-top:12px; display:flex; align-items:center; gap:7px; background:none; border:none; color:var(--muted); font-size:13px; cursor:pointer; font-family:var(--font);" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                Change grouping
                            </button>
                        </div>
                    </div>
                    {{-- Options --}}
                    <button class="tb-btn" onclick="openOptions()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 112.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 112.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                        Options
                    </button>
                    <div style="width:1px; height:20px; background:var(--border2); margin:0 6px;"></div>
                    {{-- Search --}}
                    <div style="position:relative; display:flex; align-items:center;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2" style="position:absolute; left:9px; pointer-events:none;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" oninput="filterTasks(this.value)" placeholder="Search..." class="ptm-input" style="font-size:12px; padding:6px 10px 6px 28px; width:150px;">
                    </div>
                </div>
            </div>

            {{-- Table --}}
            <div class="ptm-card" style="overflow-x:auto; overflow-y:visible;">
                <div class="al-table-inner" style="min-width:{{ $tableMinWidth }}px;">
                {{-- Column header --}}
                <div class="al-gridrow" style="display:grid; {{ $colGrid }} background:var(--surface2); border-bottom:1px solid var(--border); border-radius:12px 12px 0 0;">
                    <div class="al-cell ptm-section-title c-name">Name</div>
                    <div class="al-cell ptm-section-title c-due">Due date</div>
                    <div class="al-cell ptm-section-title c-assignee">Assignee</div>
                    <div class="al-cell ptm-section-title c-status">Status</div>
                    <div class="al-cell ptm-section-title c-priority" x-data="{ open: false }" style="position:relative; cursor:pointer;" @click.outside="open=false">
                        <span @click="open = !open" style="display:flex; align-items:center; gap:4px;">
                            Priority
                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                        </span>
                        <div x-show="open" x-cloak @click.stop style="position:absolute; top:calc(100% + 4px); left:0; z-index:80; background:var(--surface); border:1px solid var(--border2); border-radius:10px; padding:6px; width:200px; box-shadow:0 10px 30px rgba(0,0,0,.4); font-weight:400; text-transform:none; letter-spacing:normal; font-family:var(--font);">
                            <button type="button" class="proj-opt-item" @click="open=false" onclick="openPriorityFieldModal()">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Edit field
                            </button>
                        </div>
                    </div>
                    @php $cfTypeIcon = ['text'=>'T','number'=>'#','date'=>'📅','select'=>'▾']; @endphp
                    @foreach($customFields as $cf)
                    <div class="al-cell ptm-section-title c-cf-{{ $cf->id }} al-cfhead" style="justify-content:space-between; gap:6px;">
                        <span style="display:flex; align-items:center; gap:6px; min-width:0;">
                            <span style="font-size:10px; color:var(--accent2); font-family:var(--mono); opacity:0.7; flex-shrink:0;">{{ $cfTypeIcon[$cf->type] ?? 'T' }}</span>
                            <span style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $cf->name }}</span>
                        </span>
                        <form method="POST" action="{{ route('company.custom_fields.destroy', [$slug, $cf->id]) }}" onsubmit="return confirm('Remove field “{{ addslashes($cf->name) }}”?')" class="al-cfdel" style="display:flex; flex-shrink:0;">
                            @csrf @method('DELETE')
                            <button type="submit" title="Remove field" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:0 2px; font-size:11px;" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">✕</button>
                        </form>
                    </div>
                    @endforeach
                    <div class="al-cell c-actions" style="border-right:none; justify-content:center; position:relative; overflow:visible;">
                        <button onclick="event.stopPropagation(); document.getElementById('colMenu').classList.toggle('show')" title="Add / show fields" style="background:none; border:none; color:var(--muted); cursor:pointer; font-size:16px; line-height:1; padding:2px 6px; border-radius:6px;" onmouseover="this.style.color='var(--accent2)'; this.style.background='var(--surface)'" onmouseout="this.style.color='var(--muted)'; this.style.background='transparent'">+</button>
                        <div id="colMenu" class="col-menu" style="display:none; position:absolute; top:calc(100% + 6px); right:0; width:250px; background:var(--surface); border:1px solid var(--border2); border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,0.4); z-index:60; padding:10px; text-align:left;">
                            <div style="font-size:10px; color:var(--muted); font-family:var(--mono); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:8px;">Show columns</div>
                            @foreach([['due','Due date'],['assignee','Assignee'],['status','Status'],['priority','Priority']] as $bc)
                            <label style="display:flex; align-items:center; gap:8px; padding:5px 6px; border-radius:6px; cursor:pointer; font-size:13px; color:var(--text);" onmouseover="this.style.background='var(--surface2)'" onmouseout="this.style.background='transparent'">
                                <input type="checkbox" class="col-toggle" value="{{ $bc[0] }}" checked onchange="toggleCol('{{ $bc[0] }}', this.checked)" style="width:15px; height:15px; cursor:pointer;">
                                {{ $bc[1] }}
                            </label>
                            @endforeach
                            @foreach($customFields as $cf)
                            <label style="display:flex; align-items:center; gap:8px; padding:5px 6px; border-radius:6px; cursor:pointer; font-size:13px; color:var(--text);" onmouseover="this.style.background='var(--surface2)'" onmouseout="this.style.background='transparent'">
                                <input type="checkbox" class="col-toggle" value="cf-{{ $cf->id }}" checked onchange="toggleCol('cf-{{ $cf->id }}', this.checked)" style="width:15px; height:15px; cursor:pointer;">
                                {{ $cf->name }} <span style="font-size:10px; color:var(--muted); font-family:var(--mono);">{{ $cf->type }}</span>
                            </label>
                            @endforeach
                            <div style="border-top:1px solid var(--border); margin:8px 0; padding-top:8px;">
                                <div style="font-size:10px; color:var(--muted); font-family:var(--mono); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:8px;">Add new field</div>
                                <form method="POST" action="{{ route('company.custom_fields.store', [$slug, $project]) }}" style="display:flex; flex-direction:column; gap:7px;">
                                    @csrf
                                    <input type="text" name="name" placeholder="Field name" required class="ptm-input" style="font-size:12px; padding:7px 9px;">
                                    <select name="type" class="ptm-select" style="font-size:12px; padding:7px 9px;" onchange="document.getElementById('cfOpts').style.display = this.value==='select' ? 'block' : 'none'">
                                        <option value="text">Text</option>
                                        <option value="number">Number</option>
                                        <option value="date">Date</option>
                                        <option value="select">Dropdown</option>
                                    </select>
                                    <input type="text" id="cfOpts" name="options" placeholder="Options: a, b, c" class="ptm-input" style="font-size:12px; padding:7px 9px; display:none;">
                                    <button type="submit" class="ptm-btn-primary" style="font-size:12px; padding:7px 10px;">Add field</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                @foreach($groups as $group)
                <div x-data="{ open: true }" data-section-block data-sectionname="{{ $group['name'] }}">
                    {{-- Section header --}}
                    <div class="al-sechead" style="display:flex; align-items:center; gap:8px; padding:10px 14px; border-bottom:1px solid var(--border); background:{{ !empty($group['is_linked_group']) ? 'rgba(167,139,250,0.06)' : 'var(--surface)' }};">
                        <svg @click="open=!open" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" :style="open ? '' : 'transform:rotate(-90deg)'" style="color:var(--muted); transition:transform 0.15s; cursor:pointer; flex-shrink:0;"><path d="M19 9l-7 7-7-7"/></svg>

                        @if($group['id'])
                            <span id="secname-{{ $group['id'] }}" style="font-size:13px; font-weight:600; color:var(--text); cursor:pointer;" ondblclick="toggleSecRename({{ $group['id'] }})">{{ $group['name'] }}</span>
                            <form method="POST" action="{{ route('company.sections.update', [$slug, $group['id']]) }}" id="secform-{{ $group['id'] }}" style="display:none; gap:6px; align-items:center;">
                                @csrf @method('PATCH')
                                <input type="text" name="name" value="{{ $group['name'] }}" class="ptm-input" style="font-size:12px; padding:4px 8px; width:200px;" required>
                                <button type="submit" class="ptm-btn-primary" style="padding:4px 10px; font-size:11px;">Save</button>
                                <button type="button" onclick="toggleSecRename({{ $group['id'] }})" class="ptm-btn-ghost" style="padding:4px 9px; font-size:11px;">✕</button>
                            </form>
                        @else
                            <span style="font-size:13px; font-weight:600; color:{{ !empty($group['is_linked_group']) ? '#a78bfa' : 'var(--muted)' }};">{{ $group['name'] }}</span>
                        @endif

                        @if($group['id'])
                        <div class="sec-actions" style="display:flex; align-items:center; gap:2px;">
                            <button type="button" class="sa-btn" onclick="event.stopPropagation(); focusSectionAdd(this)" title="Add task to section">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </button>
                            <div style="position:relative;">
                                <button type="button" class="sa-btn" onclick="toggleSecMenu(event, {{ $group['id'] }})" title="Section options">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
                                </button>
                                <div id="secmenu-{{ $group['id'] }}" class="sec-menu">
                                    <div class="sec-mi has-sub">
                                        <span style="display:flex; align-items:center; gap:10px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#facc15" stroke-width="2"><path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z"/></svg> Add rule to section</span>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                                        <div class="sec-sub" style="width:300px;">
                                            <button onclick="alert('Automation rules (AI Studio) are an Asana feature and are not available in this app.')"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> New rule</button>
                                            <div style="font-size:10px; color:var(--muted); font-family:var(--mono); text-transform:uppercase; padding:8px 10px 4px;">Suggested AI Studio rules</div>
                                            <div style="padding:8px 10px; opacity:0.55;"><div style="font-size:13px; color:var(--text);">↕ Smart section sorting</div><div style="font-size:11px; color:var(--muted);">Automatically sort relevant tasks into this section</div></div>
                                            <div style="padding:8px 10px; opacity:0.55;"><div style="font-size:13px; color:var(--text);">✎ Automatically name tasks</div><div style="font-size:11px; color:var(--muted);">Ensures consistent naming for tasks in this section</div></div>
                                            <div style="padding:8px 10px; opacity:0.55;"><div style="font-size:13px; color:var(--text);">💬 Summarize work that's been done</div><div style="font-size:11px; color:var(--muted);">Writes a summary when a task moves here</div></div>
                                            <div style="font-size:11px; color:var(--muted); padding:8px 10px; border-top:1px solid var(--border);">Automation is not available in this app.</div>
                                        </div>
                                    </div>
                                    <button class="sec-mi" onclick="toggleSecRename({{ $group['id'] }}); closeSecMenus()"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg> Rename section</button>
                                    <div class="sec-mi has-sub">
                                        <span style="display:flex; align-items:center; gap:10px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg> Add section</span>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                                        <div class="sec-sub"><button onclick="focusAddSectionInput(); closeSecMenus()"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> New section</button></div>
                                    </div>
                                    <button class="sec-mi" onclick="if(confirm('Duplicate this section and its tasks?')) document.getElementById('secdup-{{ $group['id'] }}').submit()"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg> Duplicate section</button>
                                    <div class="sec-mi has-sub">
                                        <span style="display:flex; align-items:center; gap:10px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3v12"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 01-9 9"/></svg> Expand or collapse subtasks</span>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                                        <div class="sec-sub">
                                            <button onclick="sectionSubs(this, true)">Expand all</button>
                                            <button onclick="sectionSubs(this, false)">Collapse all</button>
                                        </div>
                                    </div>
                                    <div class="sec-mi has-sub">
                                        <span style="display:flex; align-items:center; gap:10px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="4" rx="1"/><rect x="3" y="10" width="18" height="4" rx="1"/><rect x="3" y="17" width="18" height="4" rx="1"/></svg> Expand or collapse groups</span>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                                        <div class="sec-sub">
                                            <button onclick="allGroups(true); closeSecMenus()">Expand all groups</button>
                                            <button onclick="allGroups(false); closeSecMenus()">Collapse all groups</button>
                                        </div>
                                    </div>
                                    <button class="sec-mi" onclick="hideEmptyGroups()"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10 10 0 016 6m2-2a10 10 0 0114 8 10 10 0 01-1.5 3M1 1l22 22"/></svg> Hide all empty groups</button>
                                    <div style="border-top:1px solid var(--border); margin:5px 0;"></div>
                                    <button class="sec-mi" onclick="if(confirm('Delete section “{{ addslashes($group['name']) }}”? Its tasks move to (No section).')) document.getElementById('secdel-{{ $group['id'] }}').submit()" style="color:var(--danger);"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg> Delete section</button>
                                </div>
                            </div>
                            <form id="secdel-{{ $group['id'] }}" method="POST" action="{{ route('company.sections.destroy', [$slug, $group['id']]) }}" style="display:none;">@csrf @method('DELETE')</form>
                            <form id="secdup-{{ $group['id'] }}" method="POST" action="{{ route('company.sections.duplicate', [$slug, $group['id']]) }}" style="display:none;">@csrf</form>
                        </div>
                        @endif
                    </div>

                    {{-- Task rows --}}
                    <div x-show="open" class="al-tasklist" data-section-id="{{ $group['id'] }}">
                        @foreach($group['tasks'] as $task)
                            @php
                                $sm = $statusMeta[$task->status] ?? $statusMeta['todo'];
                                $isLinkedRow = !empty($group['is_linked_group']);
                            @endphp
                            <div class="al-row al-gridrow{{ $isLinkedRow ? ' al-row-linked' : '' }}" id="row-{{ $task->id }}" data-title="{{ strtolower($task->title) }}" data-status="{{ $task->status }}" data-priority="{{ $task->priority }}" data-due="{{ $task->due_date?->format('Y-m-d') }}" data-assignees="{{ $task->assignees->pluck('id')->push($task->assigned_to)->filter()->unique()->implode(',') }}" data-createdby="{{ $task->created_by }}" data-created="{{ $task->created_at?->format('Y-m-d') }}" data-modified="{{ $task->updated_at?->format('Y-m-d') }}" data-section="{{ $isLinkedRow ? '' : $group['id'] }}" data-sectionname="{{ $group['name'] }}" style="display:grid; {{ $colGrid }} border-bottom:1px solid var(--border); transition:background 0.1s;">
                                {{-- Name --}}
                                <div class="al-cell c-name" style="gap:6px;">
                                    <span class="al-drag" title="Drag to move / reorder">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
                                    </span>
                                    @if(($task->subtasks_count ?? 0) > 0)
                                    <span class="al-subtoggle" onclick="toggleSubs({{ $task->id }}, this)" title="{{ $task->subtasks_count }} subtask(s)" style="display:flex; align-items:center; gap:2px; cursor:pointer; color:var(--muted); flex-shrink:0; font-size:10px; font-family:var(--mono);">
                                        <svg class="al-chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="transform:rotate(-90deg); transition:transform 0.15s;"><path d="M19 9l-7 7-7-7"/></svg>
                                        {{ $task->subtasks_count }}
                                    </span>
                                    @else
                                    <span style="width:15px; flex-shrink:0;"></span>
                                    @endif
                                    <div id="done-{{ $task->id }}" onclick="cycleDone({{ $task->id }}, '{{ $task->status }}')" title="Toggle done" style="width:15px; height:15px; border-radius:50%; border:1.5px solid {{ $task->status === 'done' ? '#4ade80' : 'var(--border2)' }}; background:{{ $task->status === 'done' ? '#4ade80' : 'transparent' }}; flex-shrink:0; display:flex; align-items:center; justify-content:center; cursor:pointer;">
                                        @if($task->status === 'done')<svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="#0d0f12" stroke-width="3"><path d="M5 13l4 4L19 7"/></svg>@endif
                                    </div>
                                    <input class="al-name-input" value="{{ $task->title }}" onchange="patchField({{ $task->id }}, 'title', this.value)" onkeydown="if(event.key==='Enter'){this.blur();}">
                                    @if($isLinkedRow && $task->project)
                                    <span style="font-size:10px; font-family:var(--mono); padding:2px 8px; border-radius:6px; color:#a78bfa; border:1px solid rgba(167,139,250,0.35); background:rgba(167,139,250,0.08); flex-shrink:0;" title="Primary project">{{ $task->project->name }}</span>
                                    @endif
                                    {{-- Hover-only meta/actions: move · comment · attachment · open details --}}
                                    <div class="al-row-actions">
                                        <button class="al-metaicon" onclick="openMoveMenu(event, {{ $task->id }})" title="Move to section">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 7l-4 4 4 4M4 11h10M16 17l4-4-4-4M20 13H10"/></svg>
                                        </button>
                                        <button class="al-metaicon" onclick="openPanel({{ $task->id }})" title="Comments">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
                                            @if(($task->comments_count ?? 0) > 0){{ $task->comments_count }}@endif
                                        </button>
                                        <button class="al-metaicon" onclick="openPanel({{ $task->id }})" title="Attachments">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.83-2.83l8.49-8.48"/></svg>
                                            @if(($task->attachments_count ?? 0) > 0){{ $task->attachments_count }}@endif
                                        </button>
                                        <button class="al-metaicon" onclick="openPanel({{ $task->id }})" title="Open details">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6M14 10l7-7M21 14v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5"/></svg>
                                        </button>
                                    </div>
                                </div>

                                {{-- Due date --}}
                                <div class="al-cell c-due">
                                    <input type="date" id="due-{{ $task->id }}" class="al-date" value="{{ $task->due_date?->format('Y-m-d') }}"
                                        style="{{ $task->due_date?->isPast() && $task->status !== 'done' ? 'color:#f87171;' : '' }}"
                                        onchange="patchField({{ $task->id }}, 'due_date', this.value).then(d => recolorDue({{ $task->id }}, d))">
                                </div>

                                {{-- Assignee --}}
                                <div class="al-cell c-assignee" x-data="{ open:false }" style="position:relative; overflow:visible;">
                                    <div @click="open=!open" id="asg-{{ $task->id }}" style="display:flex; align-items:center; gap:4px; cursor:pointer; min-height:24px; flex-wrap:wrap;">
                                        @forelse($task->assignees->take(3) as $a)
                                            <div class="al-avatar" title="{{ $a->name }}">{{ strtoupper(substr($a->name,0,1)) }}</div>
                                        @empty
                                            <span style="font-size:12px; color:var(--muted);">—</span>
                                        @endforelse
                                        @if($task->assignees->count() > 3)<span style="font-size:11px; color:var(--muted); font-family:var(--mono);">+{{ $task->assignees->count()-3 }}</span>@endif
                                    </div>
                                    <div class="asg-dropdown" x-show="open" @click.outside="open=false" x-cloak style="position:absolute; top:calc(100% + 4px); left:0; width:220px; background:var(--surface); border:1px solid var(--border2); border-radius:8px; box-shadow:0 8px 24px rgba(0,0,0,0.35); z-index:50; max-height:240px; overflow-y:auto; padding:6px;">
                                        @foreach($members as $member)
                                        <label style="display:flex; align-items:center; gap:8px; padding:7px 9px; border-radius:6px; cursor:pointer;" onmouseover="this.style.background='var(--surface2)'" onmouseout="this.style.background='transparent'">
                                            <input type="checkbox" value="{{ $member->id }}" {{ $task->assignees->contains('id',$member->id) ? 'checked' : '' }} onchange="onAssigneeChange(this, {{ $task->id }})" style="width:15px; height:15px; cursor:pointer;">
                                            <div class="al-avatar">{{ strtoupper(substr($member->name,0,1)) }}</div>
                                            <span style="font-size:13px; color:var(--text);">{{ $member->name }}</span>
                                        </label>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Status --}}
                                <div class="al-cell c-status">
                                    <select class="al-pill al-status" onchange="applyStatus(this); patchField({{ $task->id }}, 'status', this.value).then(()=>updateDone({{ $task->id }}, this.value))">
                                        @foreach(['todo'=>'To Do','in_progress'=>'In Progress','in_review'=>'In Review','done'=>'Done'] as $val=>$lbl)
                                        <option value="{{ $val }}" {{ $task->status===$val?'selected':'' }}>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Priority --}}
                                <div class="al-cell c-priority">
                                    <select class="al-pill al-pri" onchange="applyPri(this); patchField({{ $task->id }}, 'priority', this.value)">
                                        @foreach($companyPriorities as $p)
                                        <option value="{{ $p->slug }}" {{ $task->priority===$p->slug?'selected':'' }}>{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Custom fields --}}
                                @foreach($customFields as $cf)
                                    @php $cval = ($task->custom_values[$cf->id] ?? '') ?: (($task->custom_values[(string)$cf->id] ?? '')); @endphp
                                    <div class="al-cell c-cf-{{ $cf->id }}">
                                        @if($cf->type === 'select')
                                            <select class="al-pill" style="background:var(--surface2); color:var(--text);" onchange="saveCustom({{ $task->id }}, {{ $cf->id }}, this.value)">
                                                <option value="">—</option>
                                                @foreach(($cf->options ?? []) as $opt)
                                                <option value="{{ $opt }}" {{ $cval===$opt?'selected':'' }}>{{ $opt }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input type="{{ $cf->type === 'number' ? 'number' : ($cf->type === 'date' ? 'date' : 'text') }}" class="al-cfinput" value="{{ $cval }}" onchange="saveCustom({{ $task->id }}, {{ $cf->id }}, this.value)" placeholder="—">
                                        @endif
                                    </div>
                                @endforeach

                                {{-- Delete --}}
                                <div class="al-cell c-actions" style="border-right:none; justify-content:center;">
                                    <button onclick="deleteTask({{ $task->id }})" title="Delete task" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px;" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </div>

                            {{-- Subtasks (collapsible) --}}
                            @if($task->subtasks->count() > 0)
                            <div id="subs-{{ $task->id }}" data-open="0" style="display:none;">
                                @foreach($task->subtasks as $sub)
                                <div class="al-subrow al-gridrow" id="row-{{ $sub->id }}" data-title="{{ strtolower($sub->title) }}" style="display:grid; {{ $colGrid }} border-bottom:1px solid var(--border); background:rgba(255,255,255,0.02); transition:background 0.1s;">
                                    <div class="al-cell c-name" style="gap:7px; padding-left:52px;">
                                        <div id="done-{{ $sub->id }}" onclick="cycleDone({{ $sub->id }}, '{{ $sub->status }}')" title="Toggle done" style="width:14px; height:14px; border-radius:50%; border:1.5px solid {{ $sub->status === 'done' ? '#4ade80' : 'var(--border2)' }}; background:{{ $sub->status === 'done' ? '#4ade80' : 'transparent' }}; flex-shrink:0; display:flex; align-items:center; justify-content:center; cursor:pointer;">
                                            @if($sub->status === 'done')<svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="#0d0f12" stroke-width="3"><path d="M5 13l4 4L19 7"/></svg>@endif
                                        </div>
                                        <input class="al-name-input" value="{{ $sub->title }}" onchange="patchField({{ $sub->id }}, 'title', this.value)" onkeydown="if(event.key==='Enter'){this.blur();}" style="font-weight:400;">
                                        <button class="al-metaicon" onclick="openPanel({{ $sub->id }})" title="Open details" style="opacity:0.6;">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6M14 10l7-7M21 14v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5"/></svg>
                                        </button>
                                    </div>
                                    <div class="al-cell c-due">
                                        <input type="date" id="due-{{ $sub->id }}" class="al-date" value="{{ $sub->due_date?->format('Y-m-d') }}"
                                            style="{{ $sub->due_date?->isPast() && $sub->status !== 'done' ? 'color:#f87171;' : '' }}"
                                            onchange="patchField({{ $sub->id }}, 'due_date', this.value).then(d => recolorDue({{ $sub->id }}, d))">
                                    </div>
                                    <div class="al-cell c-assignee">
                                        @forelse($sub->assignees->take(3) as $a)
                                            <div class="al-avatar" title="{{ $a->name }}" style="margin-right:2px;">{{ strtoupper(substr($a->name,0,1)) }}</div>
                                        @empty
                                            <span style="font-size:12px; color:var(--muted);">—</span>
                                        @endforelse
                                    </div>
                                    <div class="al-cell c-status">
                                        <select class="al-pill al-status" onchange="applyStatus(this); patchField({{ $sub->id }}, 'status', this.value).then(()=>updateDone({{ $sub->id }}, this.value))">
                                            @foreach(['todo'=>'To Do','in_progress'=>'In Progress','in_review'=>'In Review','done'=>'Done'] as $val=>$lbl)
                                            <option value="{{ $val }}" {{ $sub->status===$val?'selected':'' }}>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="al-cell c-priority">
                                        <select class="al-pill al-pri" onchange="applyPri(this); patchField({{ $sub->id }}, 'priority', this.value)">
                                            @foreach($companyPriorities as $p)
                                            <option value="{{ $p->slug }}" {{ $sub->priority===$p->slug?'selected':'' }}>{{ $p->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @foreach($customFields as $cf)
                                        @php $scval = ($sub->custom_values[$cf->id] ?? '') ?: (($sub->custom_values[(string)$cf->id] ?? '')); @endphp
                                        <div class="al-cell c-cf-{{ $cf->id }}">
                                            @if($cf->type === 'select')
                                                <select class="al-pill" style="background:var(--surface2); color:var(--text);" onchange="saveCustom({{ $sub->id }}, {{ $cf->id }}, this.value)">
                                                    <option value="">—</option>
                                                    @foreach(($cf->options ?? []) as $opt)
                                                    <option value="{{ $opt }}" {{ $scval===$opt?'selected':'' }}>{{ $opt }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="{{ $cf->type === 'number' ? 'number' : ($cf->type === 'date' ? 'date' : 'text') }}" class="al-cfinput" value="{{ $scval }}" onchange="saveCustom({{ $sub->id }}, {{ $cf->id }}, this.value)" placeholder="—">
                                            @endif
                                        </div>
                                    @endforeach
                                    <div class="al-cell c-actions" style="border-right:none; justify-content:center;">
                                        <button onclick="deleteTask({{ $sub->id }})" title="Delete subtask" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px;" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        @endforeach

                        {{-- Add task row --}}
                        <form method="POST" action="{{ route('company.tasks.quick_store', [$slug, $project]) }}" class="al-addrow" style="display:flex; align-items:center; gap:6px; padding:4px 14px; border-bottom:1px solid var(--border);">
                            @csrf
                            <input type="hidden" name="section_id" value="{{ $group['id'] }}">
                            <span style="color:var(--muted); font-size:14px; flex-shrink:0;">+</span>
                            <input type="text" name="title" placeholder="Add task..." required>
                        </form>
                    </div>
                </div>
                @endforeach
                </div>
            </div>
        </div>

        {{-- ============================ BOARD TAB ============================ --}}
        <div x-show="tab==='board'" x-cloak>
            <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:12px;">
                @foreach($statusMeta as $colStatus => $cfg)
                <div class="ptm-kanban-col" style="padding:12px;">
                    <div style="display:flex; align-items:center; gap:7px; margin-bottom:12px;">
                        <div style="width:7px; height:7px; border-radius:50%; background:{{ $cfg['color'] }};"></div>
                        <span style="font-size:10px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.08em; font-family:var(--mono);">{{ $cfg['label'] }}</span>
                        <span style="margin-left:auto; font-size:11px; color:var(--muted); background:var(--surface2); padding:1px 7px; border-radius:10px; font-family:var(--mono);">{{ $tasks->where('status',$colStatus)->count() }}</span>
                    </div>
                    <div class="kanban-column" data-status="{{ $colStatus }}" style="display:flex; flex-direction:column; gap:8px; min-height:80px;">
                        @foreach($tasks->where('status',$colStatus) as $task)
                        <div class="kanban-task-wrapper" data-task-id="{{ $task->id }}" style="cursor:grab;">
                            <div class="ptm-kanban-card" style="padding:10px 12px;">
                                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:4px;">
                                    <a href="{{ route('company.tasks.show', [$slug, $task]) }}" class="task-title-link" style="font-size:13px; font-weight:500; color:var(--text); line-height:1.4; text-decoration:none; flex:1;">{{ $task->title }}</a>
                                    <button onclick="event.stopPropagation(); deleteTask({{ $task->id }})" class="task-actions" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:2px; flex-shrink:0;" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                                @if($task->section)<div style="font-size:10px; font-family:var(--mono); color:var(--muted); margin-top:5px;">▸ {{ $task->section->name }}</div>@endif
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-top:8px;">
                                    @php $taskPriorityObj = $companyPriorities->firstWhere('slug', $task->priority); @endphp
                                    <span class="ptm-badge" style="border:1px solid; {{ $priorityStyles[$task->priority] ?? $defaultPriorityStyle }}">{{ $taskPriorityObj->name ?? ucfirst($task->priority) }}</span>
                                    <div style="display:flex; align-items:center; gap:6px;">
                                        @if($task->due_date)<span style="font-size:11px; font-family:var(--mono); {{ $task->due_date->isPast() && $task->status !== 'done' ? 'color:#f87171;' : 'color:var(--muted);' }}">{{ $task->due_date->format('d M') }}</span>@endif
                                        @foreach($task->assignees->take(2) as $a)<div class="al-avatar" style="width:20px; height:20px; font-size:9px;" title="{{ $a->name }}">{{ strtoupper(substr($a->name,0,1)) }}</div>@endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- ============================ CALENDAR TAB ============================ --}}
        <div x-show="tab==='calendar'" x-cloak>
            @include('company.projects._calendar')
        </div>

        {{-- ============================ TIMELINE / GANTT TAB ============================ --}}
        <div x-show="tab==='gantt'" x-cloak>
            @include('company.projects._gantt')
        </div>

        {{-- ============================ WORKLOAD TAB ============================ --}}
        <div x-show="tab==='workload'" x-cloak>
            @include('company.projects._workload')
        </div>

        {{-- ============================ OVERVIEW TAB ============================ --}}
        <div x-show="tab==='overview'" x-cloak>
            <div style="display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap;">

                <div style="flex:1; min-width:320px; display:flex; flex-direction:column; gap:20px;">

                    {{-- What's the status? --}}
                    <div class="ptm-card" style="padding:18px 22px;">
                        <div style="font-size:14px; font-weight:600; color:var(--text); margin-bottom:12px;">What's the status?</div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button onclick="quickSetStatus('on_track')" class="ov-status-btn" style="border-color:rgba(74,222,128,.35);"><span style="background:#4ade80;"></span>On track</button>
                            <button onclick="quickSetStatus('at_risk')" class="ov-status-btn" style="border-color:rgba(251,191,36,.35);"><span style="background:#fbbf24;"></span>At risk</button>
                            <button onclick="quickSetStatus('off_track')" class="ov-status-btn" style="border-color:rgba(248,113,113,.35);"><span style="background:#f87171;"></span>Off track</button>
                        </div>
                    </div>

                    {{-- Overall Progress --}}
                    <div class="ptm-card" style="padding:18px 22px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                            <span style="font-size:13px; font-weight:600; color:var(--text);">Overall Progress</span>
                            <span style="font-size:14px; font-weight:600; font-family:var(--mono); color:#4ade80;">{{ $project->progressPercentage() }}%</span>
                        </div>
                        <div class="ptm-progress-track"><div class="ptm-progress-fill" style="width:{{ $project->progressPercentage() }}%;"></div></div>
                        <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:14px; margin-top:18px;">
                            <div><div style="font-size:11px; color:var(--muted); font-family:var(--mono);">TOTAL TASKS</div><div style="font-size:20px; font-weight:600; color:var(--text);">{{ $tasks->count() }}</div></div>
                            <div><div style="font-size:11px; color:var(--muted); font-family:var(--mono);">SECTIONS</div><div style="font-size:20px; font-weight:600; color:var(--text);">{{ $sections->count() }}</div></div>
                            <div><div style="font-size:11px; color:var(--muted); font-family:var(--mono);">IN PROGRESS</div><div style="font-size:20px; font-weight:600; color:#22d3ee;">{{ $tasks->where('status','in_progress')->count() }}</div></div>
                            <div><div style="font-size:11px; color:var(--muted); font-family:var(--mono);">DONE</div><div style="font-size:20px; font-weight:600; color:#4ade80;">{{ $tasks->where('status','done')->count() }}</div></div>
                        </div>
                        @if($project->description)<div style="margin-top:18px; padding-top:16px; border-top:1px solid var(--border); font-size:13px; color:var(--muted); line-height:1.6;">{{ $project->description }}</div>@endif
                        @if($project->due_date)<div style="margin-top:12px; font-size:12px; font-family:var(--mono); {{ $project->due_date->isPast() && $project->status !== 'completed' ? 'color:#f87171;' : 'color:var(--muted);' }}">Due {{ $project->due_date->format('d M Y') }}</div>@endif
                    </div>

                    {{-- Project roles --}}
                    <div class="ptm-card" style="padding:18px 22px;">
                        <div style="font-size:14px; font-weight:600; color:var(--text); margin-bottom:14px;">Project roles</div>
                        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:14px;">
                            <button onclick="openAddMemberModal()" style="display:flex; align-items:center; gap:8px; background:none; border:none; cursor:pointer; color:var(--muted); font-size:13px; font-family:var(--font); padding:2px; text-align:left;">
                                <span style="width:28px; height:28px; border-radius:50%; border:1px dashed var(--border2); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                </span>
                                Add member
                            </button>
                            @foreach($projectMembers as $pm)
                            <div style="display:flex; align-items:center; gap:8px; position:relative;" class="ov-member-row">
                                <span style="width:28px; height:28px; border-radius:50%; background:#7c3aed; color:#fff; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0;">{{ strtoupper(substr($pm->name,0,2)) }}</span>
                                <div style="min-width:0; flex:1;">
                                    <div style="font-size:13px; color:var(--text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $pm->name }}</div>
                                    @if($pm->pivot->role === 'owner')<div style="font-size:11px; color:var(--muted);">Project owner</div>@endif
                                </div>
                                @if($pm->pivot->role !== 'owner')
                                <button onclick="removeProjectMember({{ $pm->id }})" title="Remove from project" class="ov-member-remove">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                </button>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Client access --}}
                    <div class="ptm-card" style="padding:18px 22px;">
                        <div style="font-size:14px; font-weight:600; color:var(--text); margin-bottom:4px;">Client access</div>
                        <div style="font-size:12px; color:var(--muted); margin-bottom:14px;">Clients you add here can view this project's status, progress, and tasks in review from their own portal.</div>
                        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:14px;">
                            <button onclick="openAddClientModal()" style="display:flex; align-items:center; gap:8px; background:none; border:none; cursor:pointer; color:var(--muted); font-size:13px; font-family:var(--font); padding:2px; text-align:left;">
                                <span style="width:28px; height:28px; border-radius:50%; border:1px dashed var(--border2); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                </span>
                                Add client
                            </button>
                            @foreach($projectClients as $pc)
                            @php
                                $clientAccessMode = $pc->pivot->access_mode ?? 'view';
                            @endphp
                            <div style="display:flex; align-items:flex-start; gap:8px; position:relative; padding:8px 10px; border:1px solid var(--border); border-radius:10px; background:var(--surface2);" class="ov-member-row">
                                <span style="width:28px; height:28px; border-radius:50%; background:#d97706; color:#fff; font-size:11px; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0; margin-top:2px;">{{ strtoupper(substr($pc->name,0,2)) }}</span>
                                <div style="min-width:0; flex:1;">
                                    <div style="font-size:13px; color:var(--text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $pc->name }}</div>
                                    <div style="font-size:11px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $pc->email }}</div>
                                    <select class="ptm-select client-access-mode-select" data-user-id="{{ $pc->id }}" data-last-value="{{ $clientAccessMode }}" style="font-size:11px; padding:5px 8px; width:100%; margin-top:8px;" onchange="updateProjectClientMode({{ $pc->id }}, this)">
                                        <option value="view" @selected($clientAccessMode === 'view')>View only</option>
                                        <option value="collaborate" @selected($clientAccessMode === 'collaborate')>Collaborate</option>
                                        <option value="contribute" @selected($clientAccessMode === 'contribute')>Contribute</option>
                                        <option value="approve" @selected($clientAccessMode === 'approve')>Approve</option>
                                    </select>
                                </div>
                                <button onclick="removeProjectClient({{ $pc->id }})" title="Remove access" class="ov-member-remove" style="margin-top:2px;">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                </button>
                            </div>
                            @endforeach
                        </div>
                        @if($projectClients->isEmpty())
                        <div style="font-size:11px; color:var(--muted); margin-top:10px;">No clients have access to this project yet.</div>
                        @endif
                    </div>

                    {{-- Key resources --}}
                    <div class="ptm-card" style="padding:18px 22px;">
                        <div style="font-size:14px; font-weight:600; color:var(--text); margin-bottom:14px;">Key resources</div>
                        @if($resources->isEmpty())
                        <div style="text-align:center; padding:24px 16px; border:1px dashed var(--border2); border-radius:10px;">
                            <div style="font-size:13px; color:var(--muted); margin-bottom:14px;">Align your team around a shared vision with a project brief and supporting resources.</div>
                            <div style="display:flex; gap:20px; justify-content:center;">
                                <button onclick="openResourceModal('brief')" class="al-tool" style="padding:6px 10px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    Create project brief
                                </button>
                                <button onclick="openResourceModal('link')" class="al-tool" style="padding:6px 10px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.5.5l2-2a5 5 0 00-7-7l-1 1"/><path d="M14 11a5 5 0 00-7.5-.5l-2 2a5 5 0 007 7l1-1"/></svg>
                                    Add links & files
                                </button>
                            </div>
                        </div>
                        @else
                        @foreach($resources as $r)
                        <div style="display:flex; align-items:center; justify-content:space-between; padding:9px 0; border-bottom:1px solid var(--border);">
                            <div style="min-width:0;">
                                <a href="{{ $r->url ?: '#' }}" target="_blank" style="font-size:13px; color:var(--text); text-decoration:none; font-weight:500;">{{ $r->title }}</a>
                                @if($r->type === 'brief' && $r->content)<div style="font-size:12px; color:var(--muted); margin-top:2px; max-width:420px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $r->content }}</div>@endif
                            </div>
                            <button onclick="deleteResource({{ $r->id }})" class="ov-member-remove" title="Remove">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </div>
                        @endforeach
                        <button onclick="openResourceModal('link')" class="al-tool" style="margin-top:10px; padding:6px 10px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Add resource
                        </button>
                        @endif
                    </div>

                    {{-- Milestones --}}
                    <div class="ptm-card" style="padding:18px 22px;">
                        <div style="font-size:14px; font-weight:600; color:var(--text); margin-bottom:14px;">Milestones</div>
                        <div id="milestoneList">
                        @forelse($milestones as $m)
                        <div style="display:flex; align-items:center; gap:10px; padding:7px 0; border-bottom:1px solid var(--border);">
                            <input type="checkbox" {{ $m->status==='done'?'checked':'' }} onchange="toggleMilestoneStatus({{ $m->id }})" style="width:15px; height:15px; cursor:pointer;">
                            <span style="font-size:13px; color:var(--text); flex:1; {{ $m->status==='done' ? 'text-decoration:line-through; color:var(--muted);' : '' }}">{{ $m->title }}</span>
                            @if($m->due_date)<span style="font-size:11px; color:var(--muted); font-family:var(--mono);">{{ $m->due_date->format('d M') }}</span>@endif
                        </div>
                        @empty
                        <div style="font-size:12px; color:var(--muted); padding:6px 0 12px;">No milestones yet.</div>
                        @endforelse
                        </div>
                        <div style="display:flex; gap:8px; margin-top:12px;">
                            <input type="text" id="newMilestoneTitle" placeholder="Add milestone" class="ptm-input" style="font-size:13px; flex:1;">
                            <input type="date" id="newMilestoneDate" class="ptm-input" style="width:150px; font-size:13px;">
                            <button onclick="addMilestone()" class="ptm-btn-ghost" style="flex-shrink:0;">Add</button>
                        </div>
                    </div>

                </div>

                {{-- Right: Activity feed --}}
                <div style="width:300px; flex-shrink:0;">
                    <div class="ptm-card" style="padding:16px 18px;">
                        <button onclick="openSendMessageModal()" style="display:flex; align-items:center; gap:8px; background:none; border:none; color:var(--accent2); cursor:pointer; font-size:13px; font-family:var(--font); margin-bottom:16px; padding:0;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                            Send message to members
                        </button>
                        <div style="display:flex; flex-direction:column; gap:16px; max-height:600px; overflow-y:auto;">
                            @forelse($activity as $ev)
                            <div style="display:flex; gap:10px;">
                                <span style="width:26px; height:26px; border-radius:50%; background:#7c3aed; color:#fff; font-size:10px; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0;">{{ strtoupper(substr($ev['user']->name,0,2)) }}</span>
                                <div style="min-width:0;">
                                    @if($ev['type'] === 'joined')
                                    <div style="font-size:13px; color:var(--text);">{{ $ev['user']->id === auth()->id() ? 'You' : $ev['user']->name }} joined</div>
                                    @else
                                    <div style="font-size:13px; color:var(--text);"><strong>{{ $ev['user']->name }}</strong>: {{ \Illuminate\Support\Str::limit($ev['body'], 80) }}</div>
                                    @endif
                                    <div style="font-size:11px; color:var(--muted); margin-top:2px;">{{ $ev['at']->diffForHumans() }}</div>
                                </div>
                            </div>
                            @empty
                            <div style="font-size:12px; color:var(--muted);">No activity yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <style>
        .ov-status-btn { display:inline-flex; align-items:center; gap:8px; background:none; border:1px solid var(--border2); border-radius:8px; padding:8px 14px; font-size:13px; color:var(--text); font-family:var(--font); cursor:pointer; transition:background .12s; }
        .ov-status-btn:hover { background:var(--surface2); }
        .ov-status-btn span { width:9px; height:9px; border-radius:50%; flex-shrink:0; }
        .ov-member-remove { background:none; border:none; color:var(--muted); cursor:pointer; padding:3px; border-radius:6px; flex-shrink:0; }
        .ov-member-remove:hover { color:var(--danger); background:rgba(248,113,113,.1); }
        </style>

        {{-- Customize Panel (slide-in from right, with sub-pages) --}}
        <div id="customizePanel" style="position:fixed; inset:0; z-index:300; pointer-events:none;">
            <div id="customizeOverlay" onclick="closeCustomizePanel()" style="position:absolute; inset:0; background:rgba(0,0,0,0.45); opacity:0; transition:opacity 0.2s;"></div>
            <div id="customizePanelInner" style="position:absolute; top:0; right:0; height:100%; width:380px; max-width:95vw; background:var(--surface); border-left:1px solid var(--border2); display:flex; flex-direction:column; transform:translateX(100%); transition:transform 0.25s ease; box-shadow:-10px 0 40px rgba(0,0,0,0.35); overflow:hidden;">

                {{-- PAGE: Main --}}
                <div id="cz-main" style="display:flex; flex-direction:column; height:100%;">
                    <div style="display:flex; align-items:center; justify-content:space-between; padding:18px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                        <span style="font-size:17px; font-weight:700; color:var(--text);">Customize</span>
                        <button onclick="closeCustomizePanel()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:5px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div style="flex:1; overflow-y:auto; padding:20px;">
                        <div style="font-size:13px; font-weight:600; color:var(--text); margin-bottom:2px;">This project</div>
                        <div style="font-size:12px; color:var(--muted); margin-bottom:18px;">View and edit features on this project</div>

                        <div style="font-size:11px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.07em; font-family:var(--mono); margin-bottom:10px;">Workflow features</div>

                        <button onclick="czNav('fields')" class="cz-item">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><circle cx="12" cy="12" r="9"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="12" y1="8" x2="12" y2="16"/></svg>
                                <div><div style="font-size:14px; font-weight:500; color:var(--text);">Fields</div><div style="font-size:11px; color:var(--muted); margin-top:1px;">{{ $customFields->count() }} custom field{{ $customFields->count() !== 1 ? 's' : '' }}</div></div>
                            </div>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                        </button>

                        <button onclick="czNav('import')" class="cz-item">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                <div><div style="font-size:14px; font-weight:500; color:var(--text);">Import</div><div style="font-size:11px; color:var(--muted); margin-top:1px;">Import tasks from CSV</div></div>
                            </div>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                        </button>

                        <button onclick="czNav('export')" class="cz-item">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <div><div style="font-size:14px; font-weight:500; color:var(--text);">Export</div><div style="font-size:11px; color:var(--muted); margin-top:1px;">Download tasks as CSV</div></div>
                            </div>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                        </button>

                        <div style="border-top:1px solid var(--border); margin:16px 0;"></div>
                        <div style="font-size:11px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.07em; font-family:var(--mono); margin-bottom:10px;">Project settings</div>

                        <button onclick="czNav('edit')" class="cz-item">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                <div><div style="font-size:14px; font-weight:500; color:var(--text);">Edit project</div><div style="font-size:11px; color:var(--muted); margin-top:1px;">Name, description, dates, status</div></div>
                            </div>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                        </button>

                        <button onclick="czNav('duplicate')" class="cz-item">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                                <div><div style="font-size:14px; font-weight:500; color:var(--text);">Duplicate project</div><div style="font-size:11px; color:var(--muted); margin-top:1px;">Copy all tasks and sections</div></div>
                            </div>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                        </button>

                        <button onclick="czNav('template')" class="cz-item">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                                <div><div style="font-size:14px; font-weight:500; color:var(--text);">Save as template</div><div style="font-size:11px; color:var(--muted); margin-top:1px;">Reuse this project structure</div></div>
                            </div>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </div>

                {{-- PAGE: Fields --}}
                <div id="cz-fields" style="display:none; flex-direction:column; height:100%;">
                    <div style="display:flex; align-items:center; gap:10px; padding:18px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                        <button onclick="czBack()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                        </button>
                        <span style="font-size:16px; font-weight:700; color:var(--text);">Fields</span>
                    </div>
                    <div style="flex:1; overflow-y:auto; padding:20px;">
                        <div style="font-size:12px; color:var(--muted); margin-bottom:16px;">Custom fields for this project</div>
                        @forelse($customFields as $cf)
                        <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 14px; background:var(--surface2); border-radius:8px; margin-bottom:8px;">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span style="font-size:11px; color:var(--accent2); font-family:var(--mono); background:rgba(34,211,238,0.1); padding:2px 7px; border-radius:4px;">{{ strtoupper($cf->type) }}</span>
                                <span style="font-size:13px; color:var(--text); font-weight:500;">{{ $cf->name }}</span>
                            </div>
                            <form method="POST" action="{{ route('company.custom_fields.destroy', [$slug, $cf->id]) }}" onsubmit="return confirm('Remove field?')" style="display:flex;">
                                @csrf @method('DELETE')
                                <button type="submit" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:3px;" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                        @empty
                        <div style="font-size:13px; color:var(--muted); padding:10px 0;">No custom fields yet.</div>
                        @endforelse
                        <div style="border-top:1px solid var(--border); margin-top:16px; padding-top:16px;">
                            <div style="font-size:12px; font-weight:600; color:var(--text); margin-bottom:10px;">Add new field</div>
                            <form method="POST" action="{{ route('company.custom_fields.store', [$slug, $project]) }}" style="display:flex; flex-direction:column; gap:8px;">
                                @csrf
                                <input type="text" name="name" placeholder="Field name" required class="ptm-input" style="font-size:13px;">
                                <select name="type" class="ptm-select" style="font-size:13px;">
                                    <option value="text">Text</option>
                                    <option value="number">Number</option>
                                    <option value="date">Date</option>
                                    <option value="select">Dropdown</option>
                                </select>
                                <button type="submit" class="ptm-btn-primary" style="font-size:13px;">Add field</button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- PAGE: Import --}}
                <div id="cz-import" style="display:none; flex-direction:column; height:100%;">
                    <div style="display:flex; align-items:center; gap:10px; padding:18px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                        <button onclick="czBack()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                        </button>
                        <span style="font-size:16px; font-weight:700; color:var(--text);">Import</span>
                    </div>
                    <div style="flex:1; overflow-y:auto; padding:20px;">
                        <div style="font-size:13px; color:var(--muted); margin-bottom:16px; line-height:1.6;">Import tasks from a CSV file. Supports Asana export format and our own format.</div>
                        <div style="font-size:12px; color:var(--muted); background:var(--surface2); border-radius:8px; padding:12px 14px; margin-bottom:16px; line-height:1.7;">
                            <strong style="color:var(--text);">Supported columns:</strong><br>
                            Name / Title, Section/Column, Assignee, Assignee Email, Due Date, Start Date, Notes / Description, Priority, Status, Parent Task
                        </div>
                        <input type="file" id="czImportFile" accept=".csv,text/csv" class="ptm-input" style="width:100%; margin-bottom:12px; font-size:13px;">
                        <button id="czImportBtn" onclick="czSubmitImport()" class="ptm-btn-primary" style="width:100%; font-size:13px;">Import tasks</button>
                    </div>
                </div>

                {{-- PAGE: Export --}}
                <div id="cz-export" style="display:none; flex-direction:column; height:100%;">
                    <div style="display:flex; align-items:center; gap:10px; padding:18px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                        <button onclick="czBack()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                        </button>
                        <span style="font-size:16px; font-weight:700; color:var(--text);">Export</span>
                    </div>
                    <div style="flex:1; overflow-y:auto; padding:20px;">
                        <div style="font-size:13px; color:var(--muted); margin-bottom:20px; line-height:1.6;">Export all tasks from this project as a CSV file. Compatible with Asana import format.</div>
                        <div style="background:var(--surface2); border-radius:10px; padding:14px 16px; margin-bottom:16px;">
                            <div style="font-size:13px; font-weight:500; color:var(--text); margin-bottom:4px;">{{ $project->name }}</div>
                            <div style="font-size:12px; color:var(--muted);">{{ $tasks->count() }} tasks · {{ $sections->count() }} sections</div>
                        </div>
                        <a href="{{ route('company.projects.export', [$slug, $project]) }}" class="ptm-btn-primary" style="display:flex; align-items:center; justify-content:center; gap:8px; width:100%; font-size:13px; text-decoration:none; padding:10px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Download CSV
                        </a>
                    </div>
                </div>

                {{-- PAGE: Edit --}}
                <div id="cz-edit" style="display:none; flex-direction:column; height:100%;">
                    <div style="display:flex; align-items:center; gap:10px; padding:18px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                        <button onclick="czBack()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                        </button>
                        <span style="font-size:16px; font-weight:700; color:var(--text);">Edit project</span>
                    </div>
                    <div style="flex:1; overflow-y:auto; padding:20px;">
                        <div style="font-size:13px; color:var(--muted); margin-bottom:16px;">Go to the full edit page to update project settings.</div>
                        <a href="{{ route('company.projects.edit', [$slug, $project]) }}" class="ptm-btn-primary" style="display:flex; align-items:center; justify-content:center; gap:8px; width:100%; font-size:13px; text-decoration:none; padding:10px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Open edit page
                        </a>
                    </div>
                </div>

                {{-- PAGE: Duplicate --}}
                <div id="cz-duplicate" style="display:none; flex-direction:column; height:100%;">
                    <div style="display:flex; align-items:center; gap:10px; padding:18px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                        <button onclick="czBack()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                        </button>
                        <span style="font-size:16px; font-weight:700; color:var(--text);">Duplicate project</span>
                    </div>
                    <div style="flex:1; overflow-y:auto; padding:20px;">
                        <div style="font-size:13px; color:var(--muted); margin-bottom:20px; line-height:1.6;">Creates a full copy of this project including all sections and tasks.</div>
                        <button onclick="closeCustomizePanel(); duplicateThisProject()" class="ptm-btn-primary" style="width:100%; font-size:13px; padding:10px;">Duplicate now</button>
                    </div>
                </div>

                {{-- PAGE: Template --}}
                <div id="cz-template" style="display:none; flex-direction:column; height:100%;">
                    <div style="display:flex; align-items:center; gap:10px; padding:18px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                        <button onclick="czBack()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                        </button>
                        <span style="font-size:16px; font-weight:700; color:var(--text);">Save as template</span>
                    </div>
                    <div style="flex:1; overflow-y:auto; padding:20px;">
                        <div style="font-size:13px; color:var(--muted); margin-bottom:20px; line-height:1.6;">Save this project as a template so you can reuse its structure when creating new projects.</div>
                        <button onclick="closeCustomizePanel(); saveProjectAsTemplate()" class="ptm-btn-primary" style="width:100%; font-size:13px; padding:10px;">Save as template</button>
                    </div>
                </div>

            </div>
        </div>

        <style>
        .cz-item { display:flex; align-items:center; justify-content:space-between; width:100%; background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:14px 16px; cursor:pointer; margin-bottom:8px; text-align:left; transition:border-color 0.12s; }
        .cz-item:hover { border-color:var(--border2); }
        </style>

        {{-- Share / Members modal --}}

                    <div style="font-size:13px; font-weight:600; color:var(--text); margin-bottom:2px;">This project</div>
                    <div style="font-size:12px; color:var(--muted); margin-bottom:18px;">View and edit features on this project</div>

                    {{-- Workflow features --}}
                    <div style="font-size:11px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.07em; font-family:var(--mono); margin-bottom:10px;">Workflow features</div>

                    {{-- Fields --}}
                    <button onclick="closeCustomizePanel(); document.getElementById('colMenu').classList.add('show'); document.querySelector('[x-show]')" style="display:flex; align-items:center; justify-content:space-between; width:100%; background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:14px 16px; cursor:pointer; margin-bottom:8px; text-align:left;" onmouseover="this.style.borderColor='var(--border2)'" onmouseout="this.style.borderColor='var(--border)'">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><circle cx="12" cy="12" r="9"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="12" y1="8" x2="12" y2="16"/></svg>
                            <div>
                                <div style="font-size:14px; font-weight:500; color:var(--text);">Fields</div>
                                <div style="font-size:11px; color:var(--muted); margin-top:1px;">{{ $customFields->count() }} custom field{{ $customFields->count() !== 1 ? 's' : '' }}</div>
                            </div>
                        </div>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                    </button>

                    {{-- Forms --}}
                    <button onclick="closeCustomizePanel(); openImportModal()" style="display:flex; align-items:center; justify-content:space-between; width:100%; background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:14px 16px; cursor:pointer; margin-bottom:8px; text-align:left;" onmouseover="this.style.borderColor='var(--border2)'" onmouseout="this.style.borderColor='var(--border)'">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            <div>
                                <div style="font-size:14px; font-weight:500; color:var(--text);">Import</div>
                                <div style="font-size:11px; color:var(--muted); margin-top:1px;">Import tasks from CSV</div>
                            </div>
                        </div>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                    </button>

                    {{-- Export --}}
                    <a href="{{ route('company.projects.export', [$slug, $project]) }}" onclick="closeCustomizePanel()" style="display:flex; align-items:center; justify-content:space-between; width:100%; background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:14px 16px; cursor:pointer; margin-bottom:8px; text-decoration:none;" onmouseover="this.style.borderColor='var(--border2)'" onmouseout="this.style.borderColor='var(--border)'">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            <div>
                                <div style="font-size:14px; font-weight:500; color:var(--text);">Export</div>
                                <div style="font-size:11px; color:var(--muted); margin-top:1px;">Download tasks as CSV</div>
                            </div>
                        </div>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                    </a>

                    {{-- Divider --}}
                    <div style="border-top:1px solid var(--border); margin:16px 0;"></div>

                    {{-- Project settings --}}
                    <div style="font-size:11px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.07em; font-family:var(--mono); margin-bottom:10px;">Project settings</div>

                    <a href="{{ route('company.projects.edit', [$slug, $project]) }}" style="display:flex; align-items:center; justify-content:space-between; width:100%; background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:14px 16px; cursor:pointer; margin-bottom:8px; text-decoration:none;" onmouseover="this.style.borderColor='var(--border2)'" onmouseout="this.style.borderColor='var(--border)'">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            <div>
                                <div style="font-size:14px; font-weight:500; color:var(--text);">Edit project</div>
                                <div style="font-size:11px; color:var(--muted); margin-top:1px;">Name, description, dates, status</div>
                            </div>
                        </div>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                    </a>

                    <button onclick="closeCustomizePanel(); duplicateThisProject()" style="display:flex; align-items:center; justify-content:space-between; width:100%; background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:14px 16px; cursor:pointer; margin-bottom:8px; text-align:left;" onmouseover="this.style.borderColor='var(--border2)'" onmouseout="this.style.borderColor='var(--border)'">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                            <div>
                                <div style="font-size:14px; font-weight:500; color:var(--text);">Duplicate project</div>
                                <div style="font-size:11px; color:var(--muted); margin-top:1px;">Copy all tasks and sections</div>
                            </div>
                        </div>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                    </button>

                    <button onclick="closeCustomizePanel(); saveProjectAsTemplate()" style="display:flex; align-items:center; justify-content:space-between; width:100%; background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:14px 16px; cursor:pointer; margin-bottom:8px; text-align:left;" onmouseover="this.style.borderColor='var(--border2)'" onmouseout="this.style.borderColor='var(--border)'">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                            <div>
                                <div style="font-size:14px; font-weight:500; color:var(--text);">Save as template</div>
                                <div style="font-size:11px; color:var(--muted); margin-top:1px;">Reuse this project structure</div>
                            </div>
                        </div>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                    </button>

                </div>
            </div>
        </div>

        {{-- Share / Members modal --}}
        <div id="shareModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:1000; align-items:center; justify-content:center;" onclick="if(event.target===this) closeShareModal()">
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:26px; width:440px; max-width:95vw;">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:18px;">
                    <div style="font-size:16px; font-weight:700; color:var(--text);">Share project</div>
                    <button onclick="closeShareModal()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:4px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                {{-- Add new member --}}
                @if($availableMembers->isNotEmpty())
                <div style="margin-bottom:18px;">
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <select id="shareMemberSelect" class="ptm-select" style="flex:1; min-width:140px;">
                            @foreach($availableMembers as $am)
                            <option value="{{ $am->id }}">{{ $am->name }}</option>
                            @endforeach
                        </select>
                        <select id="shareMemberRole" class="ptm-select" style="width:140px;">
                            <option value="viewer">Viewer</option>
                            <option value="commenter">Commenter</option>
                            <option value="editor" selected>Editor</option>
                            <option value="admin">Admin</option>
                        </select>
                        <button id="shareMemberSaveBtn" onclick="submitShareMember()" class="ptm-btn-primary" style="white-space:nowrap;">Add</button>
                    </div>
                    <div style="font-size:11px; color:var(--muted); margin-top:8px; line-height:1.45;">
                        <strong style="color:var(--text); font-weight:500;">Project access</strong> — what they can do on <em>this</em> project only. Their workspace role (Members / Roles) controls company-wide features like Time or Reports.
                    </div>
                </div>
                @endif

                @if($shareMisplacedClients->isNotEmpty())
                <div style="font-size:12px; color:var(--warn); background:rgba(251,191,36,0.08); border:1px solid rgba(251,191,36,0.25); border-radius:8px; padding:10px 12px; margin-bottom:12px; line-height:1.45;">
                    {{ $shareMisplacedClients->count() === 1 ? 'This client was added via Share by mistake.' : 'These clients were added via Share by mistake.' }}
                    Use <strong style="color:var(--text);">Overview → Client access</strong> instead. Remove them here if they should not be project members.
                </div>
                @foreach($shareMisplacedClients as $pm)
                <div style="display:flex; align-items:center; gap:10px; padding:8px 10px; border-radius:8px; background:rgba(251,191,36,0.06); border:1px solid rgba(251,191,36,0.2); margin-bottom:8px;">
                    <div style="flex:1; min-width:0;">
                        <div style="font-size:13px; color:var(--text); font-weight:500;">{{ $pm->name }} <span style="font-size:10px; font-family:var(--mono); color:var(--warn);">CLIENT</span></div>
                        <div style="font-size:11px; color:var(--muted);">{{ $pm->email }}</div>
                    </div>
                    <button onclick="removeProjectMember({{ $pm->id }}); closeShareModal()" title="Remove from Share list" style="font-size:11px; color:var(--muted); background:none; border:1px solid var(--border2); border-radius:6px; padding:4px 10px; cursor:pointer;">Remove</button>
                </div>
                @endforeach
                @endif

                {{-- Current members --}}
                <div style="font-size:11px; color:var(--muted); font-family:var(--mono); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:10px;">Members with access</div>
                <div style="display:flex; flex-direction:column; gap:6px; max-height:280px; overflow-y:auto;">
                    @foreach($shareProjectMembers as $pm)
                    <div style="display:flex; align-items:center; gap:10px; padding:8px 10px; border-radius:8px; background:var(--surface2);">
                        <div style="width:32px; height:32px; border-radius:50%; background:#7c3aed; color:#fff; font-size:12px; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0;">{{ strtoupper(substr($pm->name,0,2)) }}</div>
                        <div style="flex:1; min-width:0;">
                            <div style="font-size:13px; color:var(--text); font-weight:500;">{{ $pm->name }}</div>
                            <div style="font-size:11px; color:var(--muted);">{{ $pm->email }}</div>
                        </div>
                        <span style="font-size:11px; color:var(--muted); font-family:var(--mono); background:var(--surface); border:1px solid var(--border2); border-radius:6px; padding:3px 8px;">{{ \App\Support\PermissionCatalog::projectRoleLabel($pm->pivot->role) }}</span>
                        @if($pm->pivot->role !== 'owner')
                        <button onclick="removeProjectMember({{ $pm->id }}); closeShareModal()" title="Remove" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:3px; border-radius:6px; display:flex;" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                        @endif
                    </div>
                    @endforeach
                </div>

                {{-- Copy link --}}
                <div style="border-top:1px solid var(--border); margin-top:16px; padding-top:14px; display:flex; align-items:center; justify-content:space-between;">
                    <span style="font-size:12px; color:var(--muted);">Anyone with the link</span>
                    <button onclick="copyProjectLink(); this.textContent='Copied!'" style="display:inline-flex; align-items:center; gap:6px; background:none; border:1px solid var(--border2); color:var(--text); border-radius:8px; padding:6px 12px; font-size:12px; cursor:pointer; font-family:var(--font);">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.5.5l2-2a5 5 0 00-7-7l-1 1"/><path d="M14 11a5 5 0 00-7.5-.5l-2 2a5 5 0 007 7l1-1"/></svg>
                        Copy link
                    </button>
                </div>
            </div>
        </div>

        {{-- Add member modal --}}
        <div id="addMemberModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:1000; align-items:center; justify-content:center;">
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:26px; width:400px; max-width:95vw;">
                <div style="font-size:16px; font-weight:700; color:var(--text); margin-bottom:16px;">Add member</div>
                @if($availableMembers->isEmpty())
                <div style="font-size:13px; color:var(--muted);">Everyone in your company is already on this project.</div>
                @else
                <select id="addMemberSelect" class="ptm-select" style="width:100%; margin-bottom:10px;">
                    @foreach($availableMembers as $am)
                    <option value="{{ $am->id }}">{{ $am->name }}</option>
                    @endforeach
                </select>
                <select id="addMemberRole" class="ptm-select" style="width:100%; margin-bottom:16px;">
                    <option value="editor">Editor</option>
                    <option value="admin">Project Admin</option>
                    <option value="commenter">Commenter</option>
                    <option value="viewer">Viewer</option>
                </select>
                @endif
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="closeAddMemberModal()" class="ptm-btn-ghost">Cancel</button>
                    @if($availableMembers->isNotEmpty())
                    <button type="button" id="addMemberSaveBtn" onclick="submitAddMember()" class="ptm-btn-primary">Add</button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Add client modal --}}
        <div id="addClientModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:1000; align-items:center; justify-content:center;">
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:26px; width:400px; max-width:95vw;">
                <div style="font-size:16px; font-weight:700; color:var(--text); margin-bottom:16px;">Add client</div>
                @if($availableClients->isEmpty())
                <div style="font-size:13px; color:var(--muted);">No client accounts available. Create one from the <a href="{{ route('company.members.index', $slug) }}" style="color:var(--accent2);">Members</a> page first (role: Client).</div>
                @else
                <select id="addClientSelect" class="ptm-select" style="width:100%; margin-bottom:10px;">
                    @foreach($availableClients as $ac)
                    <option value="{{ $ac->id }}">{{ $ac->name }} ({{ $ac->email }})</option>
                    @endforeach
                </select>
                <select id="addClientMode" class="ptm-select" style="width:100%; margin-bottom:16px;">
                    <option value="view">View only</option>
                    <option value="collaborate">Collaborate</option>
                    <option value="contribute">Contribute</option>
                    <option value="approve">Approve</option>
                </select>
                @endif
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="closeAddClientModal()" class="ptm-btn-ghost">Cancel</button>
                    @if($availableClients->isNotEmpty())
                    <button type="button" id="addClientSaveBtn" onclick="submitAddClient()" class="ptm-btn-primary">Add</button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Resource modal (brief / link) --}}
        <div id="resourceModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:1000; align-items:center; justify-content:center;">
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:26px; width:440px; max-width:95vw;">
                <div style="font-size:16px; font-weight:700; color:var(--text); margin-bottom:16px;" id="resourceModalTitle">Add resource</div>
                <input type="hidden" id="resourceType" value="link">
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:11px; color:var(--muted); font-family:var(--mono); margin-bottom:6px;">TITLE</label>
                    <input type="text" id="resourceTitle" class="ptm-input" style="width:100%;">
                </div>
                <div id="resourceUrlRow" style="margin-bottom:12px;">
                    <label style="display:block; font-size:11px; color:var(--muted); font-family:var(--mono); margin-bottom:6px;">URL</label>
                    <input type="text" id="resourceUrl" class="ptm-input" style="width:100%;" placeholder="https://">
                </div>
                <div id="resourceContentRow" style="display:none; margin-bottom:12px;">
                    <label style="display:block; font-size:11px; color:var(--muted); font-family:var(--mono); margin-bottom:6px;">BRIEF</label>
                    <textarea id="resourceContent" rows="4" class="ptm-input" style="width:100%; resize:vertical;"></textarea>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="closeResourceModal()" class="ptm-btn-ghost">Cancel</button>
                    <button type="button" id="resourceSaveBtn" onclick="submitResource()" class="ptm-btn-primary">Save</button>
                </div>
            </div>
        </div>

        {{-- Send message modal --}}
        <div id="sendMessageModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:1000; align-items:center; justify-content:center;">
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:26px; width:440px; max-width:95vw;">
                <div style="font-size:16px; font-weight:700; color:var(--text); margin-bottom:16px;">Send message to members</div>
                <textarea id="messageBody" rows="4" class="ptm-input" style="width:100%; resize:vertical; margin-bottom:16px;" placeholder="Write an update for the project team…"></textarea>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" onclick="closeSendMessageModal()" class="ptm-btn-ghost">Cancel</button>
                    <button type="button" id="sendMessageSaveBtn" onclick="submitSendMessage()" class="ptm-btn-primary">Send</button>
                </div>
            </div>
        </div>

        {{-- ============================ DASHBOARD TAB ============================ --}}
        <div x-show="tab==='dashboard'" x-cloak>
            <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:12px;">
                @foreach($statusMeta as $st => $cfg)
                <div class="ptm-card" style="padding:16px 18px;">
                    <div style="display:flex; align-items:center; gap:7px; margin-bottom:10px;">
                        <div style="width:7px; height:7px; border-radius:50%; background:{{ $cfg['color'] }};"></div>
                        <span style="font-size:11px; color:var(--muted); font-family:var(--mono); text-transform:uppercase;">{{ $cfg['label'] }}</span>
                    </div>
                    <div style="font-size:28px; font-weight:600; color:var(--text);">{{ $tasks->where('status',$st)->count() }}</div>
                </div>
                @endforeach
            </div>
            <div style="display:grid; grid-template-columns:repeat({{ max($companyPriorities->count(), 1) }},1fr); gap:12px; margin-top:12px;">
                @foreach($companyPriorities as $p)
                <div class="ptm-card" style="padding:16px 18px;">
                    <div style="font-size:11px; color:var(--muted); font-family:var(--mono); text-transform:uppercase; margin-bottom:10px;">{{ $p->name }} priority</div>
                    <div style="font-size:28px; font-weight:600; color:{{ $p->color }};">{{ $tasks->where('priority',$p->slug)->count() }}</div>
                </div>
                @endforeach
            </div>
        </div>

    </div>

    <script>
    /* ---- field styling ---- */
    function statusStyle(v){
        const m={todo:['#6b7385','rgba(107,115,133,0.14)'],in_progress:['#22d3ee','rgba(34,211,238,0.14)'],in_review:['#a78bfa','rgba(167,139,250,0.14)'],done:['#4ade80','rgba(74,222,128,0.14)']};
        return m[v]||m.todo;
    }
    function applyStatus(sel){ const [c,b]=statusStyle(sel.value); sel.style.color=c; sel.style.background=b; }
    const PRIORITY_COLORS = @json($companyPriorities->pluck('color', 'slug'));
    function priStyle(v){
        const c = PRIORITY_COLORS[v] || '#9aa3b2';
        return [c, c + '1f'];
    }
    function applyPri(sel){ const [c,b]=priStyle(sel.value); sel.style.color=c; sel.style.background=b; }

    document.querySelectorAll('.al-status').forEach(applyStatus);
    document.querySelectorAll('.al-pri').forEach(applyPri);

    /* ---- inline PATCH ---- */
    function patchField(id, field, value){
        const body={}; body[field] = value;
        return fetch(`/${slug}/admin/tasks/${id}/inline`, {
            method:'PATCH',
            headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken,'Accept':'application/json'},
            body: JSON.stringify(body)
        }).then(r=>r.json());
    }

    function recolorDue(id, d){
        const el=document.getElementById('due-'+id);
        if(!el) return;
        el.style.color = (d && d.task && d.task.overdue) ? '#f87171' : '';
    }

    function updateDone(id, status){
        const c=document.getElementById('done-'+id);
        if(!c) return;
        if(status==='done'){ c.style.background='#4ade80'; c.style.borderColor='#4ade80'; c.innerHTML='<svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="#0d0f12" stroke-width="3"><path d="M5 13l4 4L19 7"/></svg>'; }
        else { c.style.background='transparent'; c.style.borderColor='var(--border2)'; c.innerHTML=''; }
    }

    function cycleDone(id, current){
        const next = current==='done' ? 'todo' : 'done';
        const sel = document.querySelector(`#row-${id} .al-status`);
        if(sel){ sel.value=next; applyStatus(sel); }
        patchField(id,'status',next).then(()=>{ updateDone(id,next); document.getElementById('done-'+id).setAttribute('onclick', `cycleDone(${id}, '${next}')`); });
    }

    function onAssigneeChange(cb, id){
        const dd = cb.closest('.asg-dropdown');
        const ids = [...dd.querySelectorAll('input:checked')].map(c=>parseInt(c.value));
        patchField(id, 'assignees', ids).then(d=>renderAssignees(id, d.task.assignees));
    }
    function renderAssignees(id, arr){
        const cell=document.getElementById('asg-'+id);
        if(!cell) return;
        if(!arr.length){ cell.innerHTML='<span style="font-size:12px; color:var(--muted);">—</span>'; return; }
        let html = arr.slice(0,3).map(a=>`<div class="al-avatar" title="${a.name}">${a.initial}</div>`).join('');
        if(arr.length>3) html += `<span style="font-size:11px; color:var(--muted); font-family:var(--mono);">+${arr.length-3}</span>`;
        cell.innerHTML = html;
    }

    function deleteTask(id){
        if(!confirm('Delete this task?')) return;
        fetch(`/${slug}/admin/tasks/${id}`, { method:'DELETE', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'} })
            .then(r=>r.json()).then(()=>{ document.getElementById('row-'+id)?.remove(); document.querySelector(`.kanban-task-wrapper[data-task-id="${id}"]`)?.remove(); });
    }

    /* ---- section rename toggle ---- */
    function toggleSecRename(id){
        const form=document.getElementById('secform-'+id);
        const name=document.getElementById('secname-'+id);
        const showing = form.style.display==='flex';
        form.style.display = showing ? 'none' : 'flex';
        name.style.display = showing ? 'inline' : 'none';
        if(!showing){ form.querySelector('input[name=name]').focus(); }
    }

    /* ---- section header + / ... menu ---- */
    function closeSecMenus(){ document.querySelectorAll('.sec-menu.show').forEach(m=>m.classList.remove('show')); document.querySelectorAll('.sec-actions.pinned').forEach(a=>a.classList.remove('pinned')); }
    function toggleSecMenu(e, id){
        e.stopPropagation();
        const menu=document.getElementById('secmenu-'+id); const open=menu.classList.contains('show');
        closeSecMenus();
        if(!open){ menu.classList.add('show'); menu.closest('.sec-actions').classList.add('pinned'); }
    }
    function focusSectionAdd(btn){
        const block=btn.closest('[data-section-block]');
        const inp=block && block.querySelector('.al-addrow input[name="title"]');
        if(inp){ inp.focus(); inp.scrollIntoView({block:'center', behavior:'smooth'}); }
    }
    function focusAddSectionInput(){
        const inp=document.querySelector('input[name="name"][placeholder^="Add section"]');
        if(inp){ inp.focus(); inp.scrollIntoView({block:'center', behavior:'smooth'}); }
    }
    function sectionSubs(btn, open){
        const block=btn.closest('[data-section-block]');
        if(block){
            block.querySelectorAll('[id^="subs-"]').forEach(box=>{ box.style.display=open?'block':'none'; box.setAttribute('data-open', open?'1':'0'); });
            block.querySelectorAll('.al-chev').forEach(ch=> ch.style.transform=open?'rotate(0deg)':'rotate(-90deg)');
        }
        closeSecMenus();
    }
    function allGroups(open){
        document.querySelectorAll('[data-section-block]').forEach(b=>{ try { if(window.Alpine) Alpine.$data(b).open = open; } catch(e){} });
    }
    function hideEmptyGroups(){
        document.querySelectorAll('[data-section-block]').forEach(b=>{
            const has=b.querySelector('.al-tasklist > .al-row');
            if(!has) b.style.display = b.style.display==='none' ? '' : 'none';
        });
        closeSecMenus();
    }
    document.addEventListener('click', function(e){ if(!e.target.closest('.sec-actions')) closeSecMenus(); });

    /* ---- move task to section (row hover) ---- */
    let moveTaskId=null;
    function openMoveMenu(e, taskId){
        e.stopPropagation();
        moveTaskId=taskId;
        const cur=document.getElementById('row-'+taskId)?.dataset.section || '';
        const m=document.getElementById('moveMenu');
        m.innerHTML = '<div class="tb-mlabel" style="padding-left:8px;">Move between sections</div>'
            + SECTIONS.map(s=>`<button class="mv-opt" onclick="moveTaskToSection(${taskId}, '${s.id}')">${String(s.id)===cur?'✓ ':'　'}${(s.name||'').replace(/</g,'&lt;')}</button>`).join('')
            + `<button class="mv-opt" onclick="moveTaskToSection(${taskId}, '')">${cur===''?'✓ ':'　'}(No section)</button>`;
        const r=e.currentTarget.getBoundingClientRect();
        m.style.left=Math.min(r.left-100, window.innerWidth-236)+'px';
        m.style.top='auto';
        m.style.bottom=(window.innerHeight - r.top + 4)+'px';
        m.style.display='block';
    }
    function moveTaskToSection(taskId, sectionId){
        document.getElementById('moveMenu').style.display='none';
        patchField(taskId, 'section_id', sectionId);
        const row=document.getElementById('row-'+taskId);
        if(!row) return;
        row.dataset.section = sectionId;
        if(typeof GB_KEY!=='undefined' && GB_KEY!=='section') return; // grouped view: just save
        const list=document.querySelector('.al-tasklist[data-section-id="'+sectionId+'"]');
        if(list){
            const add=list.querySelector(':scope > .al-addrow');
            if(add) list.insertBefore(row, add); else list.appendChild(row);
            const subs=document.getElementById('subs-'+taskId);
            if(subs){ if(add) list.insertBefore(subs, add); else list.appendChild(subs); }
        }
    }
    document.addEventListener('click', function(e){ const m=document.getElementById('moveMenu'); if(m && m.style.display==='block' && !m.contains(e.target) && !e.target.closest('[onclick*="openMoveMenu"]')) m.style.display='none'; });

    /* ---- toolbar ---- */
    function focusFirstAdd(){
        const input=document.querySelector('.al-addrow input[name=title]');
        if(input){ input.focus(); input.scrollIntoView({block:'center', behavior:'smooth'}); }
    }
    /* ================= LIST TOOLBAR (filter / sort / group / options) ================= */
    const MY_ID = {{ auth()->id() }};
    const MEMBERS = @json($members->map(fn($m)=>['id'=>$m->id,'name'=>$m->name])->values());
    const MEMBER_NAME = {}; MEMBERS.forEach(m=> MEMBER_NAME[String(m.id)] = m.name);
    const SECTIONS = @json($sections->map(fn($s)=>['id'=>$s->id,'name'=>$s->name])->values());
    const PRIORITIES = @json($companyPriorities->map(fn($p)=>['slug'=>$p->slug,'name'=>$p->name,'color'=>$p->color])->values());
    const PRIORITY_NAME = {}; PRIORITIES.forEach(p=> PRIORITY_NAME[p.slug] = p.name);
    const PRIORITY_ORDER_DESC = PRIORITIES.slice().reverse().map(p=>p.slug); // most urgent (highest position) first
    const PRIO_ORDER = {}; PRIORITY_ORDER_DESC.forEach((s,i)=> PRIO_ORDER[s] = i);
    let TB = { q:'', status:new Set(), priority:new Set(), qf:new Set(), assignee:new Set(), createdby:new Set(), created:new Set(), modified:new Set(), hideDone:false, fields:new Set() };

    function tbToggle(e, id){
        e.stopPropagation();
        const m=document.getElementById(id); const open=m.classList.contains('show');
        document.querySelectorAll('.tb-menu').forEach(x=>x.classList.remove('show'));
        if(!open) m.classList.add('show');
    }
    document.addEventListener('click', function(e){
        if(!e.target.closest('.al-toolbar') && !e.target.closest('.pj-cal-toolbar')) document.querySelectorAll('.tb-menu').forEach(x=>x.classList.remove('show'));
    });

    function fmtDate(d){ return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0'); }
    function weekBounds(offset){
        const now=new Date(); now.setHours(0,0,0,0);
        const day=(now.getDay()+6)%7; // Monday=0
        const mon=new Date(now); mon.setDate(now.getDate()-day + offset*7);
        const sun=new Date(mon); sun.setDate(mon.getDate()+6);
        return [fmtDate(mon), fmtDate(sun)];
    }
    function dueInWeek(due, offset){ if(!due) return false; const [s,e]=weekBounds(offset); return due>=s && due<=e; }
    function dateInRange(d, key){
        if(!d) return false;
        const now=new Date(), today=fmtDate(now);
        if(key==='today') return d===today;
        if(key==='this_week') return dueInWeek(d,0);
        if(key==='this_month') return d.slice(0,7)===(now.getFullYear()+'-'+String(now.getMonth()+1).padStart(2,'0'));
        if(key==='older') return d < fmtDate(new Date(now.getFullYear(), now.getMonth(), 1));
        return false;
    }

    function rowVisible(row){
        if(TB.q && !row.dataset.title.includes(TB.q)) return false;
        if(TB.status.size && !TB.status.has(row.dataset.status)) return false;
        if(TB.priority.size && !TB.priority.has(row.dataset.priority)) return false;
        if(TB.hideDone && row.dataset.status==='done') return false;
        if(TB.qf.has('incomplete') && row.dataset.status==='done') return false;
        if(TB.qf.has('completed') && row.dataset.status!=='done') return false;
        if(TB.qf.has('mine') && !(row.dataset.assignees||'').split(',').includes(String(MY_ID))) return false;
        // due filters (OR within due keys)
        const dueKeys=['due_this_week','due_next_week','overdue','no_date'].filter(k=>TB.qf.has(k));
        if(dueKeys.length){
            const due=row.dataset.due, today=fmtDate(new Date());
            const ok = dueKeys.some(k =>
                (k==='due_this_week' && dueInWeek(due,0)) ||
                (k==='due_next_week' && dueInWeek(due,1)) ||
                (k==='overdue' && due && due<today && row.dataset.status!=='done') ||
                (k==='no_date' && !due)
            );
            if(!ok) return false;
        }
        // assignee (OR within selected assignees)
        if(TB.assignee.size){
            const ids=(row.dataset.assignees||'').split(',');
            if(![...TB.assignee].some(a=>ids.includes(String(a)))) return false;
        }
        if(TB.createdby.size && !TB.createdby.has(row.dataset.createdby)) return false;
        if(TB.created.size && ![...TB.created].some(k=>dateInRange(row.dataset.created,k))) return false;
        if(TB.modified.size && ![...TB.modified].some(k=>dateInRange(row.dataset.modified,k))) return false;
        return true;
    }
    function tbFilterCount(){
        const n = TB.status.size + TB.priority.size + TB.qf.size + TB.assignee.size + TB.createdby.size + TB.created.size + TB.modified.size;
        const c=document.getElementById('tbFilterCount'), b=document.getElementById('tbFilterBtn');
        if(n){ c.textContent=n; c.style.display='inline'; b.style.color='var(--text)'; } else { c.style.display='none'; b.style.color=''; }
    }
    function tbQuick(key){
        if(TB.qf.has(key)){ TB.qf.delete(key); }
        else {
            if(key==='incomplete') TB.qf.delete('completed');
            if(key==='completed') TB.qf.delete('incomplete');
            TB.qf.add(key);
        }
        document.querySelectorAll('#tbFilter .qf-pill, #calFilter .qf-pill').forEach(p=> p.classList.toggle('active', TB.qf.has(p.dataset.qf)));
        if(typeof renderFilterGroups==='function') renderFilterGroups();
        tbFilterCount(); applyRowVisibility();
    }
    /* ---- Add filter: field groups ---- */
    const FIELD_DEFS = {
        completion: { label:'Completion status', target:'qf', opts:[['incomplete','Incomplete'],['completed','Completed']] },
        due:        { label:'Due date', target:'qf', opts:[['due_this_week','This week'],['due_next_week','Next week'],['overdue','Overdue'],['no_date','No due date']] },
        assignee:   { label:'Assignee', target:'assignee', opts: MEMBERS.map(m=>[String(m.id), m.name]) },
        createdby:  { label:'Created by', target:'createdby', opts: MEMBERS.map(m=>[String(m.id), m.name]) },
        created:    { label:'Created on', target:'created', opts:[['today','Today'],['this_week','This week'],['this_month','This month'],['older','Older']] },
        modified:   { label:'Last modified on', target:'modified', opts:[['today','Today'],['this_week','This week'],['this_month','This month'],['older','Older']] },
        status:     { label:'Status', target:'status', opts:[['todo','To Do'],['in_progress','In Progress'],['in_review','In Review'],['done','Done']] },
        priority:   { label:'Priority', target:'priority', opts: PRIORITIES.map(p=>[p.slug, p.name]) },
    };
    function tbSetForTarget(t){ return TB[t]; }
    function tbToggleAddFields(e){ e.stopPropagation(); const m=document.getElementById('tbAddFields'); m.style.display = m.style.display==='block'?'none':'block'; }
    function addFilterField(key){ TB.fields.add(key); document.getElementById('tbAddFields').style.display='none'; renderFilterGroups(); }
    function removeFilterField(key){
        TB.fields.delete(key);
        const def=FIELD_DEFS[key]; const set=tbSetForTarget(def.target);
        def.opts.forEach(([v])=> set.delete(v));
        renderFilterGroups(); tbFilterCount(); applyRowVisibility();
    }
    function fgToggle(key, val, on){
        const set=tbSetForTarget(FIELD_DEFS[key].target);
        if(on){ if(key==='completion' && val==='incomplete') set.delete('completed'); if(key==='completion' && val==='completed') set.delete('incomplete'); set.add(val); }
        else set.delete(val);
        // keep quick pills in sync for qf
        document.querySelectorAll('#tbFilter .qf-pill, #calFilter .qf-pill').forEach(p=> p.classList.toggle('active', TB.qf.has(p.dataset.qf)));
        renderFilterGroups(); tbFilterCount(); applyRowVisibility();
    }
    function renderFilterGroups(){
        const wrap=document.getElementById('tbFilterGroups');
        wrap.innerHTML = [...TB.fields].map(key=>{
            const def=FIELD_DEFS[key]; const set=tbSetForTarget(def.target);
            const opts=def.opts.map(([v,l])=>`<label class="fg-opt"><input type="checkbox" ${set.has(v)?'checked':''} onchange="fgToggle('${key}','${v}',this.checked)"> ${l}</label>`).join('');
            return `<div class="fg-group"><div class="fg-head"><span class="fg-title">${def.label}</span><button onclick="removeFilterField('${key}')" title="Remove" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:12px;" onmouseover="this.style.color='var(--danger)'" onmouseout="this.style.color='var(--muted)'">✕</button></div><div class="fg-opts">${opts}</div></div>`;
        }).join('');
    }
    function applyRowVisibility(){
        document.querySelectorAll('.al-tasklist > .al-row').forEach(row=>{
            const vis=rowVisible(row);
            row.style.display = vis ? 'grid' : 'none';
            const subs=document.getElementById('subs-'+row.id.replace('row-',''));
            if(subs){ if(!vis) subs.style.display='none'; else if(subs.getAttribute('data-open')==='1') subs.style.display='block'; }
        });
        document.querySelectorAll('.pj-cal-pill').forEach(el=>{
            el.style.display = rowVisible(el) ? '' : 'none';
        });
        const calCount = document.getElementById('calFilterCount');
        const calBtn = document.getElementById('calFilterBtn');
        if (calCount && calBtn) {
            const n = TB.status.size + TB.priority.size + TB.qf.size + TB.assignee.size + TB.createdby.size + TB.created.size + TB.modified.size + (TB.hideDone ? 1 : 0);
            if (n) { calCount.textContent = n; calCount.style.display = 'inline'; calBtn.classList.add('active'); }
            else { calCount.style.display = 'none'; calBtn.classList.remove('active'); }
        }
    }
    function filterTasks(q){ TB.q=(q||'').trim().toLowerCase(); applyRowVisibility(); }

    function tbFilterChange(type, val, on){
        const set = type==='status' ? TB.status : TB.priority;
        if(on) set.add(val); else set.delete(val);
        tbFilterCount(); applyRowVisibility();
    }
    function tbClearFilters(){
        TB.status.clear(); TB.priority.clear(); TB.qf.clear(); TB.assignee.clear(); TB.createdby.clear(); TB.created.clear(); TB.modified.clear(); TB.fields.clear();
        document.querySelectorAll('#tbFilter .qf-pill, #calFilter .qf-pill').forEach(p=>p.classList.remove('active'));
        renderFilterGroups(); tbFilterCount(); applyRowVisibility();
    }
    function tbHideCompleted(on){ TB.hideDone=on; applyRowVisibility(); }

    function tbExpandAllSubs(open){
        document.querySelectorAll('[id^="subs-"]').forEach(box=>{ box.style.display=open?'block':'none'; box.setAttribute('data-open', open?'1':'0'); });
        document.querySelectorAll('.al-chev').forEach(ch=> ch.style.transform = open?'rotate(0deg)':'rotate(-90deg)');
        if(open) applyRowVisibility();
        document.querySelectorAll('.tb-menu').forEach(x=>x.classList.remove('show'));
    }
    /* ---- Group by (client-side re-bucket) ---- */
    const GROUP_LABEL = { section:'Sections', due:'Due date', assignee:'Assignee', createdby:'Created by', created:'Created on', modified:'Last modified on', status:'Status', priority:'Priority', none:'None' };
    const STATUS_LABEL = { todo:'To Do', in_progress:'In Progress', in_review:'In Review', done:'Done' };
    function cap(s){ return s ? s.charAt(0).toUpperCase()+s.slice(1) : s; }
    function dateBucket(d){ if(!d) return {k:'zzz_none', l:'No date'}; if(dateInRange(d,'today')) return {k:'0_today', l:'Today'}; if(dateInRange(d,'this_week')) return {k:'1_week', l:'This week'}; if(dateInRange(d,'this_month')) return {k:'2_month', l:'This month'}; return {k:'3_older', l:'Older'}; }
    function dueBucket(due, status){ if(!due) return {k:'zzz_none', l:'No due date'}; const today=fmtDate(new Date()); if(due<today && status!=='done') return {k:'0_over', l:'Overdue'}; if(dueInWeek(due,0)) return {k:'1_week', l:'This week'}; if(dueInWeek(due,1)) return {k:'2_next', l:'Next week'}; return {k:'3_later', l:'Later'}; }
    function groupInfo(row, key){
        if(key==='status') return [row.dataset.status||'todo', STATUS_LABEL[row.dataset.status]||row.dataset.status];
        if(key==='priority') return [row.dataset.priority||'zzz_none', PRIORITY_NAME[row.dataset.priority]||cap(row.dataset.priority)];
        if(key==='assignee'){ const id=(row.dataset.assignees||'').split(',')[0]; return id ? [id, MEMBER_NAME[id]||('User '+id)] : ['zzz_none','Unassigned']; }
        if(key==='createdby'){ const id=row.dataset.createdby; return id ? [id, MEMBER_NAME[id]||('User '+id)] : ['zzz_none','Unknown']; }
        if(key==='created'){ const b=dateBucket(row.dataset.created); return [b.k,b.l]; }
        if(key==='modified'){ const b=dateBucket(row.dataset.modified); return [b.k,b.l]; }
        if(key==='due'){ const b=dueBucket(row.dataset.due, row.dataset.status); return [b.k,b.l]; }
        return [row.dataset.section||'', row.dataset.sectionname||'(No section)'];
    }
    function orderGroupKeys(key, keys){
        const fixed = { status:['todo','in_progress','in_review','done'], priority: PRIORITY_ORDER_DESC };
        if(fixed[key]){ return keys.slice().sort((a,b)=> ((fixed[key].indexOf(a)+1)||99)-((fixed[key].indexOf(b)+1)||99)); }
        return keys.slice().sort();
    }
    let GB_KEY='section', GB_ORDER='custom';
    window.toggleGroupFields = e => { e.stopPropagation(); const m=document.getElementById('gbFields'); m.style.display = m.style.display==='block'?'none':'block'; };
    window.toggleOrderMenu = e => { e.stopPropagation(); const m=document.getElementById('goMenu'); m.style.display = m.style.display==='block'?'none':'block'; };
    window.setGroupOrder = o => { GB_ORDER=o; document.getElementById('goLabel').textContent = o==='asc'?'Ascending':o==='desc'?'Descending':'Custom order'; document.getElementById('goMenu').style.display='none'; setGroupBy(GB_KEY); };
    function reorderSectionBlocks(){
        const inner=document.querySelector('.al-table-inner');
        const blocks=[...inner.querySelectorAll('[data-section-block]')];
        blocks.sort((a,b)=>{ if(GB_ORDER==='asc') return (a.dataset.sectionname||'').localeCompare(b.dataset.sectionname||''); if(GB_ORDER==='desc') return (b.dataset.sectionname||'').localeCompare(a.dataset.sectionname||''); return (+a.dataset.secpos||0)-(+b.dataset.secpos||0); });
        blocks.forEach(b=> inner.appendChild(b));
    }
    function restoreToSections(){
        const gv=document.getElementById('groupedView');
        if(gv){
            gv.querySelectorAll('.al-row').forEach(row=>{
                const list=document.querySelector('.al-tasklist[data-section-id="'+(row.dataset.section||'')+'"]');
                if(list){ list.appendChild(row); const s=document.getElementById('subs-'+row.id.replace('row-','')); if(s) list.appendChild(s); }
            });
            gv.remove();
        }
        document.querySelectorAll('[data-section-block]').forEach(b=> b.style.display='');
        document.querySelectorAll('.al-tasklist').forEach(list=>{
            [...list.querySelectorAll(':scope > .al-row')].sort((a,b)=>(+a.dataset.pos||0)-(+b.dataset.pos||0)).forEach(r=>{ list.appendChild(r); const s=document.getElementById('subs-'+r.id.replace('row-','')); if(s) list.appendChild(s); });
            const add=list.querySelector(':scope > .al-addrow'); if(add) list.appendChild(add);
        });
    }
    function buildGrouped(key){
        const rows=[...document.querySelectorAll('.al-tasklist > .al-row')];
        const groups=new Map();
        rows.forEach(row=>{ const [k,l]=groupInfo(row,key); if(!groups.has(k)) groups.set(k,{label:l, rows:[]}); groups.get(k).rows.push(row); });
        document.querySelectorAll('[data-section-block]').forEach(b=> b.style.display='none');
        const gv=document.createElement('div'); gv.id='groupedView';
        let orderedKeys=[...groups.keys()];
        if(GB_ORDER==='asc') orderedKeys.sort((a,b)=> groups.get(a).label.localeCompare(groups.get(b).label));
        else if(GB_ORDER==='desc') orderedKeys.sort((a,b)=> groups.get(b).label.localeCompare(groups.get(a).label));
        else orderedKeys=orderGroupKeys(key, orderedKeys);
        orderedKeys.forEach(k=>{
            const g=groups.get(k);
            const head=document.createElement('div'); head.className='al-sechead'; head.style.cssText='display:flex; align-items:center; gap:8px; padding:10px 14px; border-bottom:1px solid var(--border); background:var(--surface); cursor:pointer;';
            head.innerHTML=`<svg class="gh-chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color:var(--muted); transition:transform 0.15s;"><path d="M19 9l-7 7-7-7"/></svg><span style="font-size:13px; font-weight:600; color:var(--text);">${g.label}</span><span style="font-size:11px; color:var(--muted); background:var(--surface2); padding:1px 7px; border-radius:10px; font-family:var(--mono);">${g.rows.length}</span>`;
            const listDiv=document.createElement('div'); listDiv.className='al-tasklist';
            head.onclick=()=>{ const open=listDiv.style.display!=='none'; listDiv.style.display=open?'none':''; head.querySelector('.gh-chev').style.transform=open?'rotate(-90deg)':''; };
            g.rows.forEach(row=>{ listDiv.appendChild(row); const s=document.getElementById('subs-'+row.id.replace('row-','')); if(s) listDiv.appendChild(s); });
            gv.appendChild(head); gv.appendChild(listDiv);
        });
        document.querySelector('.al-table-inner').appendChild(gv);
        applyRowVisibility();
    }
    function setGroupBy(key){
        GB_KEY=key;
        document.getElementById('gbFields').style.display='none';
        document.getElementById('gbLabel').textContent = GROUP_LABEL[key] || 'Sections';
        const inner=document.querySelector('.al-table-inner');
        restoreToSections();
        inner.classList.remove('group-none');
        if(key==='section'){ if(GB_ORDER!=='custom') reorderSectionBlocks(); return; }
        if(key==='none'){ inner.classList.add('group-none'); return; }
        buildGrouped(key);
    }

    const STAT_ORDER={todo:0,in_progress:1,in_review:2,done:3};
    function tbSetSort(key){
        document.querySelectorAll('.al-tasklist').forEach(list=>{
            const rows=[...list.querySelectorAll(':scope > .al-row')];
            rows.sort((a,b)=>{
                if(key==='title') return a.dataset.title.localeCompare(b.dataset.title);
                if(key==='due') return (a.dataset.due||'9999-99').localeCompare(b.dataset.due||'9999-99');
                if(key==='created') return (a.dataset.created||'9999-99').localeCompare(b.dataset.created||'9999-99');
                if(key==='modified') return (b.dataset.modified||'').localeCompare(a.dataset.modified||''); // most recent first
                if(key==='priority') return (PRIO_ORDER[a.dataset.priority]??9)-(PRIO_ORDER[b.dataset.priority]??9);
                if(key==='status') return (STAT_ORDER[a.dataset.status]??9)-(STAT_ORDER[b.dataset.status]??9);
                if(key==='assignee') return (MEMBER_NAME[(a.dataset.assignees||'').split(',')[0]]||'zzzz').localeCompare(MEMBER_NAME[(b.dataset.assignees||'').split(',')[0]]||'zzzz');
                if(key==='createdby') return (MEMBER_NAME[a.dataset.createdby]||'zzzz').localeCompare(MEMBER_NAME[b.dataset.createdby]||'zzzz');
                return (+a.dataset.pos||0)-(+b.dataset.pos||0);
            });
            rows.forEach(row=>{
                list.appendChild(row);
                const subs=document.getElementById('subs-'+row.id.replace('row-',''));
                if(subs) list.appendChild(subs);
            });
            const addRow=list.querySelector(':scope > .al-addrow');
            if(addRow) list.appendChild(addRow);
        });
    }
    // remember original order for "Default" sort
    document.querySelectorAll('.al-tasklist').forEach(list=>{ [...list.querySelectorAll(':scope > .al-row')].forEach((r,i)=> r.dataset.pos=i); });
    document.querySelectorAll('[data-section-block]').forEach((b,i)=> b.dataset.secpos=i);

    /* ---- Options / view-settings drawer ---- */
    let optSubExpanded=false;
    function openOptions(){ document.getElementById('optDrawer').classList.add('open'); updateOptHidden(); }
    function closeOptions(){ document.getElementById('optDrawer').classList.remove('open'); }
    function toggleOptCols(){ const c=document.getElementById('optCols'); c.style.display = c.style.display==='block'?'none':'block'; }
    function updateOptHidden(){ const el=document.getElementById('optHiddenCount'); if(el){ const n=getHidden().size; el.textContent = n? (n+' hidden') : ''; } }
    function toggleOptSubtasks(){ optSubExpanded=!optSubExpanded; tbExpandAllSubs(optSubExpanded); const l=document.getElementById('optSubLabel'); if(l) l.textContent = optSubExpanded?'Expanded':'Collapsed'; }
    document.addEventListener('keydown', e=>{ if(e.key==='Escape'){ const d=document.getElementById('optDrawer'); if(d && d.classList.contains('open')) closeOptions(); } });

    /* ---- board drag ---- */
    if (window.Sortable) {
        document.querySelectorAll('.kanban-column').forEach(function(column){
            Sortable.create(column, {
                group:'kanban', animation:150, ghostClass:'sortable-ghost', draggable:'.kanban-task-wrapper',
                filter:'.task-actions, a.task-title-link', preventOnFilter:false,
                onEnd:function(evt){
                    const taskId=evt.item.getAttribute('data-task-id');
                    const newStatus=evt.to.getAttribute('data-status');
                    const oldStatus=evt.from.getAttribute('data-status');
                    if(newStatus===oldStatus) return;
                    fetch('/'+slug+'/admin/tasks/'+taskId+'/status',{
                        method:'PATCH',
                        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken,'Accept':'application/json'},
                        body:JSON.stringify({status:newStatus})
                    }).then(r=>r.json()).then(d=>{ if(d.success) location.reload(); }).catch(()=>location.reload());
                }
            });
        });
    }

    /* ================= SUBTASK EXPAND / COLLAPSE ================= */
    function toggleSubs(id, el){
        const box=document.getElementById('subs-'+id); if(!box) return;
        const chev=el.querySelector('.al-chev');
        if(box.getAttribute('data-open')==='1'){ box.style.display='none'; box.setAttribute('data-open','0'); if(chev) chev.style.transform='rotate(-90deg)'; }
        else { box.style.display='block'; box.setAttribute('data-open','1'); if(chev) chev.style.transform='rotate(0deg)'; }
    }

    /* ================= CUSTOM FIELD VALUE ================= */
    function saveCustom(taskId, fieldId, value){
        fetch(`/${slug}/admin/tasks/${taskId}/custom`, {
            method:'PATCH',
            headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken,'Accept':'application/json'},
            body: JSON.stringify({ field_id: fieldId, value: value })
        });
    }

    /* ================= COLUMN SHOW / HIDE ================= */
    const CF_IDS = @json($customFields->pluck('id'));
    const COL_DEFS = [
        {key:'name', w:'minmax(360px,1.5fr)', min:360},
        {key:'due', w:'150px', min:150},
        {key:'assignee', w:'175px', min:175},
        {key:'status', w:'150px', min:150},
        {key:'priority', w:'130px', min:130},
        ...CF_IDS.map(id=>({key:'cf-'+id, w:'160px', min:160})),
        {key:'actions', w:'44px', min:44},
    ];
    const COL_KEY = 'cols_hidden_{{ $project->id }}';
    function getHidden(){ try { return new Set(JSON.parse(localStorage.getItem(COL_KEY) || '[]')); } catch(e){ return new Set(); } }
    function applyCols(){
        const hidden = getHidden();
        COL_DEFS.forEach(c=>{
            if(c.key==='name' || c.key==='actions') return;
            const show = !hidden.has(c.key);
            document.querySelectorAll('.c-'+c.key).forEach(el=> el.style.display = show ? '' : 'none');
        });
        const visible = COL_DEFS.filter(c => c.key==='name' || c.key==='actions' || !hidden.has(c.key));
        const tmpl = visible.map(c=>c.w).join(' ');
        document.querySelectorAll('.al-gridrow').forEach(r=> r.style.gridTemplateColumns = tmpl);
        const inner = document.querySelector('.al-table-inner');
        if(inner) inner.style.minWidth = visible.reduce((a,c)=>a+c.min,0) + 'px';
        document.querySelectorAll('.col-toggle').forEach(cb=>{ cb.checked = !hidden.has(cb.value); });
    }
    function toggleCol(key, visible){
        const hidden = getHidden();
        if(visible) hidden.delete(key); else hidden.add(key);
        localStorage.setItem(COL_KEY, JSON.stringify([...hidden]));
        applyCols();
    }
    document.addEventListener('click', function(e){
        const menu=document.getElementById('colMenu');
        if(menu && menu.classList.contains('show') && !menu.contains(e.target) && !e.target.closest('[onclick*="colMenu"]')){
            menu.classList.remove('show');
        }
    });
    document.addEventListener('DOMContentLoaded', applyCols);
    applyCols();

    /* ================= LIST DRAG & DROP (reorder + move sections) ================= */
    if (window.Sortable) {
        document.querySelectorAll('.al-tasklist').forEach(function(list){
            Sortable.create(list, {
                group:'tasks', animation:150, handle:'.al-drag', draggable:'.al-row', ghostClass:'sortable-ghost',
                onEnd:function(evt){
                    const moved = evt.item;
                    // keep the moved task's subtask rows attached right below it
                    const mid = moved.id.replace('row-','');
                    const subs = document.getElementById('subs-'+mid);
                    if(subs){ moved.parentNode.insertBefore(subs, moved.nextSibling); }

                    const to = evt.to;
                    const sectionId = to.getAttribute('data-section-id') || '';
                    const ids = Array.from(to.querySelectorAll('.al-row')).map(r=>parseInt(r.id.replace('row-','')));
                    fetch(`/${slug}/admin/projects/{{ $project->id }}/tasks/reorder`, {
                        method:'POST',
                        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken,'Accept':'application/json'},
                        body:JSON.stringify({ section_id: sectionId, task_ids: ids })
                    });
                }
            });
        });
    }

    /* ================= TASK DETAIL PANEL (slide-in) ================= */
    let panelTaskId = null;
    let panelDirty = false;

    function openPanel(id){
        panelTaskId = id;
        document.getElementById('taskDrawer').classList.add('open');
        reloadPanel();
    }
    function closePanel(){
        document.getElementById('taskDrawer').classList.remove('open');
        if(panelDirty){ location.reload(); }
        panelTaskId = null;
    }
    function reloadPanel(){
        if(!panelTaskId) return;
        const body=document.getElementById('taskPanelBody');
        fetch(`/${slug}/admin/tasks/${panelTaskId}/panel`, { headers:{'Accept':'text/html'} })
            .then(r=>r.text()).then(html=>{
                body.innerHTML = html;
                body.querySelectorAll('.al-status').forEach(applyStatus);
                body.querySelectorAll('.al-pri').forEach(applyPri);
                if (window.Mention) Mention.bindAll(body);
            });
    }
    function panelAttachProject(projectId){
        if(!panelTaskId || !projectId) return;
        panelDirty = true;
        fetch(`/${slug}/admin/tasks/${panelTaskId}/projects`, {
            method:'POST',
            headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken,'Accept':'application/json'},
            body:JSON.stringify({ project_id: parseInt(projectId, 10) })
        }).then(r=>r.json()).then(d=>{ if(d.success) reloadPanel(); });
    }
    function panelDetachProject(projectId){
        if(!panelTaskId || !projectId) return;
        panelDirty = true;
        fetch(`/${slug}/admin/tasks/${panelTaskId}/projects/${projectId}`, {
            method:'DELETE',
            headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'}
        }).then(r=>r.json()).then(d=>{ if(d.success) reloadPanel(); });
    }

    function panelPatch(field, value){
        panelDirty = true;
        return patchField(panelTaskId, field, value);
    }
    function syncCompleteBtn(status){
        const btn=document.getElementById('panelComplete');
        if(!btn) return;
        if(status==='done'){ btn.style.background='rgba(74,222,128,0.15)'; btn.style.border='1px solid rgba(74,222,128,0.4)'; btn.style.color='#4ade80'; btn.innerHTML='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 13l4 4L19 7"/></svg> Completed'; btn.setAttribute('onclick',"panelMarkComplete('done')"); }
        else { btn.style.background='var(--surface2)'; btn.style.border='1px solid var(--border2)'; btn.style.color='var(--text)'; btn.innerHTML='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 13l4 4L19 7"/></svg> Mark complete'; btn.setAttribute('onclick',"panelMarkComplete('"+status+"')"); }
    }
    function panelMarkComplete(current){
        const next = current==='done' ? 'todo' : 'done';
        panelDirty = true;
        patchField(panelTaskId,'status',next).then(()=>reloadPanel());
    }
    function panelAssigneeChange(){
        const ids=[...document.querySelectorAll('.panel-asg-cb:checked')].map(c=>parseInt(c.value));
        panelDirty = true;
        patchField(panelTaskId,'assignees',ids).then(d=>{
            const sum=document.getElementById('panelAsgSummary');
            if(!sum) return;
            const a=d.task.assignees;
            if(!a.length){ sum.innerHTML='<div style="width:26px;height:26px;border-radius:50%;border:1.5px dashed var(--border2);display:flex;align-items:center;justify-content:center;color:var(--muted);"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 7a4 4 0 108 0 4 4 0 00-8 0"/></svg></div><span style="font-size:13px;color:var(--muted);">No assignee</span>'; }
            else { sum.innerHTML = a.map(x=>`<div style="display:flex;align-items:center;gap:6px;"><div class="al-avatar">${x.initial}</div><span style="font-size:13px;color:var(--text);">${x.name}</span></div>`).join(''); }
        });
    }
    function panelAddComment(form){
        panelDirty = true;
        fetch(form.action, { method:'POST', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'}, body:new FormData(form) })
            .then(r=>r.json()).then(()=>reloadPanel());
        return false;
    }
    function panelFollow(){
        panelDirty = true;
        fetch(`/${slug}/admin/tasks/${panelTaskId}/followers`, { method:'POST', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'} })
            .then(()=>reloadPanel());
    }
    function panelUnfollow(userId){
        panelDirty = true;
        fetch(`/${slug}/admin/tasks/${panelTaskId}/followers/${userId}`, { method:'DELETE', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'} })
            .then(()=>reloadPanel());
    }
    function panelDeleteComment(id){
        panelDirty = true;
        fetch(`/${slug}/admin/tasks/comments/${id}`, { method:'DELETE', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'} })
            .then(()=>reloadPanel());
    }
    function panelUpload(input){
        if(!input.files.length) return;
        panelDirty = true;
        const fd=new FormData(); fd.append('file', input.files[0]);
        input.value = '';
        fetch(input.dataset.action, { method:'POST', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'}, body:fd })
            .then(r=>r.json()).then(data=>{
                if (data.queued) {
                    if (typeof toastQueued === 'function') toastQueued('Upload queued. File appears when processing finishes.');
                    let n = 0;
                    const t = setInterval(() => { reloadPanel(); if (++n >= 6) clearInterval(t); }, 2500);
                } else {
                    reloadPanel();
                }
            });
    }
    function panelDeleteAttachment(id){
        panelDirty = true;
        fetch(`/${slug}/admin/tasks/attachments/${id}`, { method:'DELETE', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'} })
            .then(()=>reloadPanel());
    }
    function panelAddSubtask(form){
        panelDirty = true;
        fetch(form.action, { method:'POST', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'}, body:new FormData(form) })
            .then(r=>r.json()).then(()=>reloadPanel());
        return false;
    }
    function panelToggleSubtask(id, current){
        const next = current==='done' ? 'todo' : 'done';
        panelDirty = true;
        patchField(id,'status',next).then(()=>reloadPanel());
    }
    function panelDeleteTask(){
        if(!confirm('Delete this task?')) return;
        fetch(`/${slug}/admin/tasks/${panelTaskId}`, { method:'DELETE', headers:{'X-CSRF-TOKEN':csrfToken,'Accept':'application/json'} })
            .then(()=>{ panelDirty=false; document.getElementById('taskDrawer').classList.remove('open'); location.reload(); });
    }

    /* close assignee dropdown on outside click */
    document.addEventListener('click', function(e){
        const drop=document.getElementById('panelAsgDrop');
        const sum=document.getElementById('panelAsgSummary');
        if(drop && drop.classList.contains('show') && !drop.contains(e.target) && sum && !sum.contains(e.target)){
            drop.classList.remove('show');
        }
    });
    /* ESC closes panel */
    document.addEventListener('keydown', function(e){ if(e.key==='Escape'){ const d=document.getElementById('taskDrawer'); if(d.classList.contains('open')) closePanel(); } });

    /* Title dropdown: color/icon, copy link, duplicate, save-as-template, add-to-portfolio, import/export */
    const PROJECT_ID = {{ $project->id }};
    function projectUrl(suffix) {
        return `/${slug}/admin/projects/${PROJECT_ID}${suffix || ''}`;
    }

    function pickProjectColor(color) {
        fetch(projectUrl('/color-icon'), {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ color: color })
        }).then(r => r.json()).then(data => { if (data.success) location.reload(); });
    }
    function pickProjectIcon(icon) {
        fetch(projectUrl('/color-icon'), {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ icon: icon })
        }).then(r => r.json()).then(data => { if (data.success) location.reload(); });
    }

    function toggleProjectFavorite() {
        fetch(projectUrl('/favorite'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(r => r.json()).then(data => { if (data.success) location.reload(); });
    }

    function copyProjectLink() {
        navigator.clipboard.writeText(window.location.href).catch(() => {});
    }

    function duplicateThisProject() {
        fetch(projectUrl('/duplicate'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(r => r.json()).then(data => { if (data.url) window.location.href = data.url; });
    }

    function saveProjectAsTemplate() {
        fetch(projectUrl('/save-as-template'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(r => r.json()).then(data => { if (data.success) alert('Saved as a template. Pick it from "Start from a template" next time you create a project.'); });
    }

    function addProjectToPortfolio(portfolioId) {
        fetch(`/${slug}/admin/portfolios/${portfolioId}/projects`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ project_id: PROJECT_ID })
        }).then(r => r.json()).then(data => { if (data.success) alert('Added to portfolio.'); });
    }

    function openImportModal() {
        document.getElementById('importTasksModal').style.display = 'flex';
    }
    function closeImportModal() {
        document.getElementById('importTasksModal').style.display = 'none';
        document.getElementById('importFileInput').value = '';
    }

    function openPriorityFieldModal() {
        document.getElementById('priorityFieldModal').style.display = 'flex';
    }
    function closePriorityFieldModal() {
        document.getElementById('priorityFieldModal').style.display = 'none';
    }
    function submitImportCsv() {
        const file = document.getElementById('importFileInput').files[0];
        if (!file) return;
        const btn = document.getElementById('importSaveBtn');
        btn.disabled = true; btn.textContent = 'Importing…';

        const data = new FormData();
        data.append('file', file);

        fetch(projectUrl('/import'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: data
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false; btn.textContent = 'Import';
            if (data.queued || data.success) {
                closeImportModal();
                const el = document.createElement('div');
                el.textContent = 'Import queued. Check Inbox when it finishes.';
                el.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:2000;background:var(--surface);border:1px solid var(--border2);padding:12px 16px;border-radius:10px;font-size:13px;color:var(--text);box-shadow:0 8px 24px rgba(0,0,0,.4);';
                document.body.appendChild(el);
                setTimeout(() => el.remove(), 5000);
                return;
            }
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Import'; });
    }

    /* Set-status pill */
    function postStatusUpdate() {
        const status = document.getElementById('statusUpdateSelect').value;
        const message = document.getElementById('statusUpdateMessage').value.trim();
        const btn = document.getElementById('postStatusBtn');
        btn.disabled = true; btn.textContent = 'Posting…';

        fetch(projectUrl('/status-updates'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ status: status, message: message })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { location.reload(); return; }
            btn.disabled = false; btn.textContent = 'Post update';
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Post update'; });
    }

    function quickSetStatus(status) {
        fetch(projectUrl('/status-updates'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ status: status, message: '' })
        })
        .then(r => r.json())
        .then(data => { if (data.success) location.reload(); });
    }

    /* Customize panel */
    function openCustomizePanel() {
        const panel = document.getElementById('customizePanel');
        const inner = document.getElementById('customizePanelInner');
        const overlay = document.getElementById('customizeOverlay');
        czShowPage('main');
        panel.style.pointerEvents = 'auto';
        overlay.style.opacity = '1';
        inner.style.transform = 'translateX(0)';
        document.getElementById('customizeBtn').style.background = 'var(--surface)';
    }
    function closeCustomizePanel() {
        const panel = document.getElementById('customizePanel');
        const inner = document.getElementById('customizePanelInner');
        const overlay = document.getElementById('customizeOverlay');
        panel.style.pointerEvents = 'none';
        overlay.style.opacity = '0';
        inner.style.transform = 'translateX(100%)';
        document.getElementById('customizeBtn').style.background = 'var(--surface2)';
    }
    function czShowPage(name) {
        ['main','fields','import','export','edit','duplicate','template'].forEach(p => {
            const el = document.getElementById('cz-'+p);
            if (el) el.style.display = (p === name) ? 'flex' : 'none';
        });
    }
    function czNav(page) { czShowPage(page); }
    function czBack() { czShowPage('main'); }
    function czSubmitImport() {
        const file = document.getElementById('czImportFile').files[0];
        if (!file) return;
        const btn = document.getElementById('czImportBtn');
        btn.disabled = true; btn.textContent = 'Importing…';
        const data = new FormData(); data.append('file', file);
        fetch(projectUrl('/import'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: data
        }).then(r => r.json()).then(d => {
            if (d.success) { location.reload(); return; }
            btn.disabled = false; btn.textContent = 'Import tasks';
        }).catch(() => { btn.disabled = false; btn.textContent = 'Import tasks'; });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeCustomizePanel();
    });

    /* Customize panel */
    function openShareModal() { document.getElementById('shareModal').style.display = 'flex'; }
    function closeShareModal() { document.getElementById('shareModal').style.display = 'none'; }
    function submitShareMember() {
        const select = document.getElementById('shareMemberSelect');
        if (!select) return;
        const btn = document.getElementById('shareMemberSaveBtn');
        btn.disabled = true; btn.textContent = 'Adding…';
        fetch(projectUrl('/members'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({
                user_id: select.value,
                role: document.getElementById('shareMemberRole')?.value || 'editor'
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { location.reload(); return; }
            btn.disabled = false; btn.textContent = 'Add';
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Add'; });
    }

    /* Project roles / members */
    function openAddMemberModal() { document.getElementById('addMemberModal').style.display = 'flex'; }
    function closeAddMemberModal() { document.getElementById('addMemberModal').style.display = 'none'; }
    function submitAddMember() {
        const select = document.getElementById('addMemberSelect');
        if (!select) return;
        const btn = document.getElementById('addMemberSaveBtn');
        btn.disabled = true; btn.textContent = 'Adding…';
        fetch(projectUrl('/members'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ user_id: select.value, role: document.getElementById('addMemberRole')?.value || 'editor' })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { location.reload(); return; }
            btn.disabled = false; btn.textContent = 'Add';
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Add'; });
    }
    function removeProjectMember(userId) {
        if (!confirm('Remove from this project?\n\n• They lose project access\n• Open tasks become unassigned\n• Completed tasks keep their name as assignee')) return;
        fetch(`/${slug}/admin/projects/${PROJECT_ID}/members/${userId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
        });
    }

    /* Client access */
    function openAddClientModal() { document.getElementById('addClientModal').style.display = 'flex'; }
    function closeAddClientModal() { document.getElementById('addClientModal').style.display = 'none'; }
    function submitAddClient() {
        const select = document.getElementById('addClientSelect');
        if (!select) return;
        const btn = document.getElementById('addClientSaveBtn');
        btn.disabled = true; btn.textContent = 'Adding…';
        fetch(projectUrl('/clients'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ user_id: select.value, access_mode: document.getElementById('addClientMode')?.value || 'view' })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { location.reload(); return; }
            btn.disabled = false; btn.textContent = 'Add';
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Add'; });
    }
    function updateProjectClientMode(userId, selectEl) {
        const previous = selectEl.dataset.lastValue || selectEl.value;
        selectEl.dataset.lastValue = selectEl.value;
        selectEl.disabled = true;
        fetch(`/${slug}/admin/projects/${PROJECT_ID}/clients/${userId}`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ access_mode: selectEl.value })
        })
        .then(r => r.json())
        .then(data => {
            selectEl.disabled = false;
            if (!data.success) {
                selectEl.value = previous;
                return;
            }
            selectEl.dataset.lastValue = selectEl.value;
        })
        .catch(() => {
            selectEl.disabled = false;
            selectEl.value = previous;
        });
    }
    function removeProjectClient(userId) {
        if (!confirm('Remove this client\'s access to the project?')) return;
        fetch(`/${slug}/admin/projects/${PROJECT_ID}/clients/${userId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(() => location.reload());
    }

    /* Key resources */
    function openResourceModal(type) {
        document.getElementById('resourceType').value = type;
        document.getElementById('resourceModalTitle').textContent = type === 'brief' ? 'Create project brief' : 'Add resource';
        document.getElementById('resourceContentRow').style.display = type === 'brief' ? 'block' : 'none';
        document.getElementById('resourceUrlRow').style.display = type === 'brief' ? 'none' : 'block';
        document.getElementById('resourceModal').style.display = 'flex';
    }
    function closeResourceModal() {
        document.getElementById('resourceModal').style.display = 'none';
        document.getElementById('resourceTitle').value = '';
        document.getElementById('resourceUrl').value = '';
        document.getElementById('resourceContent').value = '';
    }
    function submitResource() {
        const title = document.getElementById('resourceTitle').value.trim();
        if (!title) return;
        const btn = document.getElementById('resourceSaveBtn');
        btn.disabled = true; btn.textContent = 'Saving…';
        fetch(projectUrl('/resources'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({
                type: document.getElementById('resourceType').value,
                title: title,
                url: document.getElementById('resourceUrl').value.trim(),
                content: document.getElementById('resourceContent').value.trim(),
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { location.reload(); return; }
            btn.disabled = false; btn.textContent = 'Save';
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Save'; });
    }
    function deleteResource(id) {
        if (!confirm('Remove this resource?')) return;
        fetch(`/${slug}/admin/projects/${PROJECT_ID}/resources/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(() => location.reload());
    }

    /* Milestones */
    function addMilestone() {
        const title = document.getElementById('newMilestoneTitle').value.trim();
        if (!title) return;
        fetch(projectUrl('/milestones'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ title: title, due_date: document.getElementById('newMilestoneDate').value })
        })
        .then(r => r.json())
        .then(data => { if (data.success) location.reload(); });
    }
    function toggleMilestoneStatus(taskId) {
        fetch(`/${slug}/admin/projects/${PROJECT_ID}/milestones/${taskId}/toggle`, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }).then(() => location.reload());
    }

    /* Send message to members */
    function openSendMessageModal() { document.getElementById('sendMessageModal').style.display = 'flex'; }
    function closeSendMessageModal() { document.getElementById('sendMessageModal').style.display = 'none'; }
    function submitSendMessage() {
        const body = document.getElementById('messageBody').value.trim();
        if (!body) return;
        const btn = document.getElementById('sendMessageSaveBtn');
        btn.disabled = true; btn.textContent = 'Sending…';
        fetch(projectUrl('/messages'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ body: body })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) { location.reload(); return; }
            btn.disabled = false; btn.textContent = 'Send';
        })
        .catch(() => { btn.disabled = false; btn.textContent = 'Send'; });
    }
    </script>

    {{-- Move-to-section menu --}}
    <div id="moveMenu" style="display:none; position:fixed; width:220px; max-height:300px; overflow-y:auto; background:var(--surface); border:1px solid var(--border2); border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,0.45); z-index:120; padding:6px;"></div>

    {{-- Options / View settings drawer --}}
    <div id="optDrawer" class="opt-drawer">
        <div class="opt-overlay" onclick="closeOptions()"></div>
        <div class="opt-panel">
            <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                <span style="font-size:16px; font-weight:600; color:var(--text);">List</span>
                <button onclick="closeOptions()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:5px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l-7 6 7 6"/></svg></button>
            </div>
            <div style="flex:1; overflow-y:auto; padding:18px 20px;">
                <div style="display:flex; gap:12px; align-items:flex-end; margin-bottom:18px;">
                    <div>
                        <div style="font-size:11px; color:var(--muted); font-family:var(--mono); margin-bottom:6px;">Icon</div>
                        <div style="width:42px; height:42px; border:1px solid var(--border2); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:18px; background:var(--surface2);">🗂️</div>
                    </div>
                    <div style="flex:1;">
                        <div style="font-size:11px; color:var(--muted); font-family:var(--mono); margin-bottom:6px;">View name</div>
                        <input type="text" value="List" class="ptm-input" style="width:100%;" readonly>
                    </div>
                </div>
                <div style="border-top:1px solid var(--border); margin:4px 0 8px;"></div>

                <div class="opt-row" onclick="toggleOptCols()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="9" y1="4" x2="9" y2="20"/></svg>
                    <span>Show/hide columns</span>
                    <span style="margin-left:auto; font-size:12px; color:var(--muted);" id="optHiddenCount"></span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                </div>
                <div id="optCols" style="display:none; padding:4px 0 8px 30px;">
                    @foreach(array_merge([['due','Due date'],['assignee','Assignee'],['status','Status'],['priority','Priority']], $customFields->map(fn($cf)=>['cf-'.$cf->id, $cf->name])->all()) as $oc)
                    <label class="opt-check"><input type="checkbox" class="col-toggle" value="{{ $oc[0] }}" checked onchange="toggleCol('{{ $oc[0] }}', this.checked); updateOptHidden()"> {{ $oc[1] }}</label>
                    @endforeach
                </div>

                <div class="opt-row" onclick="closeOptions(); setTimeout(()=>document.getElementById('tbFilter').classList.add('show'),260)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span>Filters</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2" style="margin-left:auto;"><path d="M9 6l6 6-6 6"/></svg>
                </div>
                <div class="opt-row" onclick="closeOptions(); setTimeout(()=>document.getElementById('tbSort').classList.add('show'),260)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5h10M11 9h7M11 13h4M3 17l3 3 3-3M6 18V4"/></svg>
                    <span>Sorts</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2" style="margin-left:auto;"><path d="M9 6l6 6-6 6"/></svg>
                </div>
                <div class="opt-row" onclick="closeOptions(); setTimeout(()=>document.getElementById('tbGroup').classList.add('show'),260)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="4" rx="1"/><rect x="3" y="10" width="18" height="4" rx="1"/><rect x="3" y="17" width="18" height="4" rx="1"/></svg>
                    <span>Groups</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2" style="margin-left:auto;"><path d="M9 6l6 6-6 6"/></svg>
                </div>
                <div class="opt-row" onclick="toggleOptSubtasks()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3v12"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 01-9 9"/></svg>
                    <span>Subtasks</span>
                    <span style="margin-left:auto; font-size:12px; color:var(--muted);" id="optSubLabel">Collapsed</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                </div>
                <div class="opt-row" style="cursor:default;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
                    <span>Hide completed tasks</span>
                    <label style="margin-left:auto; display:flex; align-items:center;"><input type="checkbox" onchange="tbHideCompleted(this.checked)" style="width:16px; height:16px; cursor:pointer;"></label>
                </div>
            </div>
        </div>
    </div>

    {{-- Slide-in task detail drawer --}}
    <div id="taskDrawer" class="task-drawer">
        <div class="task-drawer-overlay" onclick="closePanel()"></div>
        <div class="task-drawer-panel">
            <div style="display:flex; align-items:center; justify-content:space-between; padding:14px 20px; border-bottom:1px solid var(--border); flex-shrink:0;">
                <span style="font-size:12px; color:var(--muted); font-family:var(--mono); text-transform:uppercase; letter-spacing:0.06em;">Task details</span>
                <button onclick="closePanel()" style="background:none; border:none; color:var(--muted); cursor:pointer; padding:5px; display:flex;" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div id="taskPanelBody" style="flex:1; overflow-y:auto; padding:22px 24px;">
                <div style="text-align:center; color:var(--muted); padding:40px; font-size:13px;">Loading…</div>
            </div>
        </div>
    </div>

    <style>
        [x-cloak]{display:none!important;}
        .task-drawer { position:fixed; inset:0; z-index:200; pointer-events:none; }
        .task-drawer .task-drawer-overlay { position:absolute; inset:0; background:rgba(0,0,0,0.5); opacity:0; transition:opacity 0.2s; }
        .task-drawer .task-drawer-panel { position:absolute; top:0; right:0; height:100%; width:560px; max-width:92vw; background:var(--surface); border-left:1px solid var(--border2); display:flex; flex-direction:column; transform:translateX(100%); transition:transform 0.25s ease; box-shadow:-10px 0 40px rgba(0,0,0,0.35); }
        .task-drawer.open { pointer-events:auto; }
        .task-drawer.open .task-drawer-overlay { opacity:1; }
        .task-drawer.open .task-drawer-panel { transform:translateX(0); }
        .panel-drop.show { display:block !important; }
        .opt-drawer { position:fixed; inset:0; z-index:190; pointer-events:none; }
        .opt-drawer .opt-overlay { position:absolute; inset:0; background:rgba(0,0,0,0.4); opacity:0; transition:opacity 0.2s; }
        .opt-drawer .opt-panel { position:absolute; top:0; right:0; height:100%; width:420px; max-width:92vw; background:var(--surface); border-left:1px solid var(--border2); display:flex; flex-direction:column; transform:translateX(100%); transition:transform 0.25s ease; box-shadow:-10px 0 40px rgba(0,0,0,0.35); }
        .opt-drawer.open { pointer-events:auto; }
        .opt-drawer.open .opt-overlay { opacity:1; }
        .opt-drawer.open .opt-panel { transform:translateX(0); }
        .opt-row { display:flex; align-items:center; gap:12px; padding:12px 10px; border-radius:8px; cursor:pointer; font-size:14px; color:var(--text); }
        .opt-row:hover { background:var(--surface2); }
        .opt-row > svg:first-child { color:var(--muted); flex-shrink:0; }
        .opt-check { display:flex; align-items:center; gap:9px; padding:6px 8px; border-radius:6px; cursor:pointer; font-size:13px; color:var(--text); }
        .opt-check:hover { background:var(--surface2); }
        .opt-check input { width:15px; height:15px; cursor:pointer; }
    </style>

</x-company-layout>
