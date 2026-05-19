<?php

namespace App\Http\Controllers;

use App\Models\Borrow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function receipt(Borrow $borrow)
    {
        // Ensure only admin, librarian, or the user themselves can view the receipt
        if (!auth()->user()->isAdmin() && !auth()->user()->isLibrarian() && auth()->user()->id !== $borrow->user_id) {
            abort(403, 'Unauthorized action.');
        }

        $borrow->load(['user', 'book']);

        $pdf = Pdf::loadView('reports.receipt', compact('borrow'));
        
        return $pdf->download('receipt_' . $borrow->id . '.pdf');
    }

    public function activityReport()
    {
        $activities = \Spatie\Activitylog\Models\Activity::with('causer')
            ->orderBy('created_at', 'desc')
            ->get();

        $pdf = \PDF::loadView('reports.activity', compact('activities'));
        return $pdf->download('activity-report.pdf');
    }

    public function userActivityReport($userId = null)
    {
        $user = $userId ? \App\Models\User::find($userId) : auth()->user();
        
        $activities = \Spatie\Activitylog\Models\Activity::where('causer_id', $user->id)
            ->where('causer_type', \App\Models\User::class)
            ->orderBy('created_at', 'desc')
            ->get();

        $borrows = \App\Models\Borrow::where('user_id', $user->id)
            ->with('book')
            ->orderBy('created_at', 'desc')
            ->get();

        $pdf = \PDF::loadView('reports.user-activity', compact('activities', 'borrows', 'user'));
        return $pdf->download("user-activity-{$user->name}.pdf");
    }

    public function transactionSummary()
    {
        $startDate = request()->get('start_date', now()->subDays(30)->startOfDay());
        $endDate = request()->get('end_date', now()->endOfDay());

        $borrows = \App\Models\Borrow::with(['user', 'book'])
            ->whereBetween('borrowed_at', [$startDate, $endDate])
            ->orderBy('borrowed_at', 'desc')
            ->get();

        $summary = [
            'total_borrows' => $borrows->count(),
            'returned' => $borrows->where('status', 'returned')->count(),
            'active' => $borrows->where('status', 'borrowed')->count(),
            'overdue' => $borrows->where('status', 'borrowed')->where('due_at', '<', now())->count(),
            'total_penalties' => $borrows->sum('penalty'),
        ];

        $pdf = \PDF::loadView('reports.transaction-summary', compact('borrows', 'summary', 'startDate', 'endDate'));
        return $pdf->download('transaction-summary.pdf');
    }
}
