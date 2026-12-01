<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Support\TransactionFeed;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** "My Transactions": everything the signed-in resident submitted, across all modules. */
class TransactionsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $kind = array_key_exists((string) $request->input('type'), TransactionFeed::KINDS) ? $request->input('type') : null;
        $status = (string) $request->input('status');
        $term = trim((string) $request->input('q'));

        $transactions = TransactionFeed::forResident($user, $kind)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $q->where('reference_no', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Counts per status, over everything of the selected type (ignores the status/search filter).
        $counts = TransactionFeed::forResident($user, $kind)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('resident.transactions.index', compact('transactions', 'counts', 'kind', 'status', 'term'));
    }
}
