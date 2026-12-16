<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Support\Trash;
use Illuminate\Http\Request;

class TrashController extends Controller
{
    private function companyId(): int
    {
        return auth()->user()->company_id;
    }

    public function index(Request $request, string $slug)
    {
        $companyId = $this->companyId();
        $type = Trash::isType((string) $request->query('type')) ? $request->query('type') : 'tasks';

        $counts = [];
        foreach (array_keys(Trash::TYPES) as $key) {
            $counts[$key] = Trash::query($key, $companyId)->count();
        }

        $items = Trash::query($type, $companyId)
            ->orderByDesc('deleted_at')
            ->paginate(25)
            ->withQueryString();

        return view('company.trash.index', [
            'type'          => $type,
            'types'         => Trash::TYPES,
            'counts'        => $counts,
            'items'         => $items,
            'retentionDays' => Trash::RETENTION_DAYS,
        ]);
    }

    public function restore(string $slug, string $type, int $id)
    {
        abort_unless(Trash::isType($type), 404);
        $item = Trash::find($type, $id, $this->companyId());

        if ($blocker = Trash::restoreBlocker($type, $item)) {
            return back()->with('error', $blocker);
        }

        $item->restore();

        return back()->with('success', '"'.Trash::title($type, $item).'" restored.');
    }

    public function destroy(string $slug, string $type, int $id)
    {
        abort_unless(Trash::isType($type), 404);
        $item = Trash::find($type, $id, $this->companyId());
        $title = Trash::title($type, $item);

        $item->forceDelete();

        return back()->with('success', '"'.$title.'" deleted permanently.');
    }
}
