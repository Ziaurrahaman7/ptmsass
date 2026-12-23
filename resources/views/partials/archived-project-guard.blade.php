{{--
    Shown at the top of a project page when the project is archived.
    The server already refuses changes to tasks, sections, comments and
    attachments of an archived project (GuardsArchivedProject). The script
    below stops those requests in the browser first, so the page does not
    show a change that was never saved.

    Include with: @include('partials.archived-project-guard', ['project' => $project, 'unarchiveUrl' => ... or null])
--}}
@if($project->isArchived())
<div style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 14px; margin-bottom:14px; border-radius:10px; background:rgba(251,191,36,0.08); border:1px solid rgba(251,191,36,0.3); color:var(--text); font-size:13px;">
    <div style="display:flex; align-items:center; gap:10px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fbbf24" stroke-width="2"><rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v11a1 1 0 001 1h12a1 1 0 001-1V8"/><path d="M10 12h4"/></svg>
        <span>This project was archived on {{ $project->archived_at->format('M j, Y') }}. It is read-only until it is unarchived.</span>
    </div>
    @if(!empty($unarchiveUrl))
    <form method="POST" action="{{ $unarchiveUrl }}">
        @csrf
        <button class="ptm-btn-primary" style="font-size:12px; padding:6px 12px;">Unarchive</button>
    </form>
    @endif
</div>
<script>
(function () {
    const MESSAGE = 'This project is archived. Unarchive it to make changes.';
    // Requests that change tasks, sections, comments or attachments.
    const BLOCKED = /\/(tasks|sections)(\/|\?|$)/;
    const isBlocked = (url, method) =>
        (method || 'GET').toUpperCase() !== 'GET' && BLOCKED.test(new URL(url, location.href).pathname);
    const refuse = () => { alert(MESSAGE); location.reload(); };

    const nativeFetch = window.fetch.bind(window);
    window.fetch = function (input, init) {
        const url = typeof input === 'string' ? input : input.url;
        const method = (init && init.method) || (typeof input === 'string' ? 'GET' : input.method);
        if (isBlocked(url, method)) {
            refuse();
            return Promise.reject(new Error(MESSAGE));
        }
        return nativeFetch(input, init);
    };

    document.addEventListener('submit', function (e) {
        const form = e.target;
        const method = (form.querySelector('input[name="_method"]')?.value || form.method || 'GET');
        if (isBlocked(form.action, method)) {
            e.preventDefault();
            e.stopImmediatePropagation();
            refuse();
        }
    }, true);
})();
</script>
@endif
