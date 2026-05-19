<?php

use App\Models\Borrow;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $user = auth()->user();

        // Calculate Overview Metrics
        $totalLoans = Borrow::where('user_id', $user->id)->count();
        $activeLoans = Borrow::where('user_id', $user->id)->where('status', 'active')->count();
        $pendingRequests = Borrow::where('user_id', $user->id)->where('status', 'pending')->count();
        $outstandingFines = Borrow::where('user_id', $user->id)->sum('penalty') ?? 0.00;

        $borrowsQuery = Borrow::query()
            ->with('book')
            ->where('user_id', $user->id);

        if ($this->statusFilter) {
            if ($this->statusFilter === 'overdue') {
                $borrowsQuery->where(fn($q) => $q->where('status', 'overdue')->orWhere(fn($sq) => $sq->where('status', 'active')->where('due_at', '<', now())));
            } else {
                $borrowsQuery->where('status', $this->statusFilter);
            }
        }

        return [
            'borrows' => $borrowsQuery->latest()->paginate(10),
            'metrics' => [
                'total' => $totalLoans,
                'active' => $activeLoans,
                'pending' => $pendingRequests,
                'fines' => $outstandingFines,
            ]
        ];
    }
}; ?>

<div class="space-y-6">
    <!-- Header -->
    <div>
        <h2 class="text-2xl font-bold font-outfit text-slate-800 dark:text-white">My Loans & Fines</h2>
        <p class="text-xs text-slate-400">Track your borrowed books, active requests, due dates, and penalty invoices</p>
    </div>

    <!-- Personal Overview Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <!-- 1. Total Borrows -->
        <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-indigo-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Borrows</span>
                <div class="p-2 bg-indigo-100/80 dark:bg-indigo-900/30 rounded-xl text-indigo-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $metrics['total'] }}</h3>
                <p class="text-xs text-slate-450 mt-1">Lifetime check-out log history</p>
            </div>
        </div>

        <!-- 2. Active Loans -->
        <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-blue-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Active Loans</span>
                <div class="p-2 bg-blue-100/80 dark:bg-blue-900/30 rounded-xl text-blue-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $metrics['active'] }}</h3>
                <p class="text-xs text-blue-550 mt-1">Currently in your possession</p>
            </div>
        </div>

        <!-- 3. Pending Requests -->
        <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-amber-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pending Requests</span>
                <div class="p-2 bg-amber-100/80 dark:bg-amber-900/30 rounded-xl text-amber-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $metrics['pending'] }}</h3>
                <p class="text-xs text-amber-550 mt-1">Awaiting librarian check-out approval</p>
            </div>
        </div>

        <!-- 4. Fines Due -->
        <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-rose-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Fines Due</span>
                <div class="p-2 bg-rose-100/80 dark:bg-rose-900/30 rounded-xl text-rose-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M12 16v1"/></svg>
                </div>
            </div>
            <div class="mt-4">
                <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight {{ $metrics['fines'] > 0 ? 'text-rose-600 dark:text-rose-450' : '' }}">${{ number_format($metrics['fines'], 2) }}</h3>
                <p class="text-xs text-rose-550 mt-1">Outstanding overdue balances</p>
            </div>
        </div>
    </div>

    <!-- Status Tabs Selection -->
    <div class="card-premium p-2 flex space-x-2 border-slate-200/60 dark:border-slate-800/60 shadow-sm">
        <button wire:click="$set('statusFilter', '')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all duration-300 {{ $statusFilter === '' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            All Loans
        </button>
        <button wire:click="$set('statusFilter', 'active')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all duration-300 {{ $statusFilter === 'active' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Active
        </button>
        <button wire:click="$set('statusFilter', 'pending')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all duration-300 {{ $statusFilter === 'pending' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Pending Requests
        </button>
        <button wire:click="$set('statusFilter', 'overdue')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all duration-300 {{ $statusFilter === 'overdue' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Overdue
        </button>
        <button wire:click="$set('statusFilter', 'returned')" class="px-4 py-2 text-xs font-bold rounded-xl transition-all duration-300 {{ $statusFilter === 'returned' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            Returned
        </button>
    </div>

    <!-- High-Density History Table -->
    <div class="card-premium overflow-hidden border-slate-200/60 dark:border-slate-800/60 shadow-sm bg-white dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead class="bg-slate-50/50 dark:bg-slate-800/30">
                    <tr class="text-slate-450 dark:text-slate-400 text-xs font-bold uppercase text-left">
                        <th scope="col" class="px-6 py-4">Borrowed Book</th>
                        <th scope="col" class="px-6 py-4">Checkout Date</th>
                        <th scope="col" class="px-6 py-4">Due Date</th>
                        <th scope="col" class="px-6 py-4">Returned Date</th>
                        <th scope="col" class="px-6 py-4">Fine Penalty</th>
                        <th scope="col" class="px-6 py-4 text-center">Status</th>
                        <th scope="col" class="px-6 py-4 text-right">Receipt Voucher</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200 text-sm">
                    @forelse ($borrows as $borrow)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                            <!-- Book details -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-3">
                                    @if($borrow->book->image)
                                        <img class="h-9 w-6 object-cover rounded shadow-sm shrink-0" src="{{ asset('storage/' . $borrow->book->image) }}">
                                    @else
                                        <div class="h-9 w-6 bg-slate-100 dark:bg-slate-800 rounded flex items-center justify-center shadow-sm shrink-0">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-bold text-slate-850 dark:text-white leading-tight">{{ $borrow->book->title }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">ISBN: {{ $borrow->book->isbn }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Borrowed Date -->
                            <td class="px-6 py-4 whitespace-nowrap text-xs font-mono font-semibold text-slate-500 dark:text-slate-400">
                                @if($borrow->status === 'pending')
                                    <span class="text-slate-400 italic">Requested today</span>
                                @else
                                    {{ \Carbon\Carbon::parse($borrow->borrowed_at)->format('M d, Y') }}
                                @endif
                            </td>

                            <!-- Due Date -->
                            <td class="px-6 py-4 whitespace-nowrap text-xs font-mono font-semibold">
                                @if($borrow->status === 'pending')
                                    <span class="text-slate-400 italic">7 Days (Est.)</span>
                                @else
                                    <span class="{{ \Carbon\Carbon::parse($borrow->due_at)->isPast() && $borrow->status !== 'returned' ? 'text-rose-600 font-bold' : 'text-slate-500 dark:text-slate-400' }}">
                                        {{ \Carbon\Carbon::parse($borrow->due_at)->format('M d, Y') }}
                                    </span>
                                @endif
                            </td>

                            <!-- Returned Date -->
                            <td class="px-6 py-4 whitespace-nowrap text-xs font-mono font-semibold text-slate-500 dark:text-slate-400">
                                @if($borrow->returned_at)
                                    {{ \Carbon\Carbon::parse($borrow->returned_at)->format('M d, Y') }}
                                @else
                                    <span class="text-slate-350 dark:text-slate-650 font-sans italic">—</span>
                                @endif
                            </td>

                            <!-- Penalty fines -->
                            <td class="px-6 py-4 whitespace-nowrap text-xs font-mono font-bold">
                                @if($borrow->penalty > 0)
                                    <span class="text-rose-600 dark:text-rose-450">${{ number_format($borrow->penalty, 2) }}</span>
                                @else
                                    <span class="text-emerald-600 dark:text-emerald-450">$0.00</span>
                                @endif
                            </td>

                            <!-- Status badge -->
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($borrow->status === 'returned')
                                    <span class="badge-premium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/20 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/30">Returned</span>
                                @elseif($borrow->status === 'pending')
                                    <span class="badge-premium bg-amber-50 text-amber-700 dark:bg-amber-950/20 dark:text-amber-400 border border-amber-100 dark:border-amber-900/30 animate-pulse">Pending Request</span>
                                @elseif(\Carbon\Carbon::parse($borrow->due_at)->isPast())
                                    <span class="badge-premium bg-rose-50 text-rose-700 dark:bg-rose-950/20 dark:text-rose-400 border border-rose-100 dark:border-rose-900/30 animate-pulse">Overdue</span>
                                @else
                                    <span class="badge-premium bg-blue-50 text-blue-700 dark:bg-blue-950/20 dark:text-blue-400 border border-blue-100 dark:border-blue-900/30">Active</span>
                                @endif
                            </td>

                            <!-- Receipt download -->
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                @if($borrow->status !== 'pending')
                                    <a href="{{ route('reports.receipt', $borrow->id) }}" target="_blank" class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-xs font-bold text-slate-600 dark:text-slate-350 rounded-xl transition-all duration-300 inline-flex items-center space-x-1 border border-slate-150 dark:border-slate-700/60 group" title="Download Receipt slip">
                                        <svg class="w-4 h-4 text-slate-400 group-hover:text-indigo-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Print Receipt</span>
                                    </a>
                                @else
                                    <span class="text-xs text-slate-350 dark:text-slate-650 italic">Awaiting Approval</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500 dark:text-slate-450">
                                <svg class="mx-auto h-12 w-12 text-slate-350" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                <h3 class="mt-4 text-sm font-bold text-slate-800 dark:text-white">No loan records found</h3>
                                <p class="text-xs text-slate-400 mt-1">You do not have any borrows matching the selected status filter.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination controls -->
        <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800/60 bg-slate-50/50 dark:bg-slate-800/10">
            {{ $borrows->links() }}
        </div>
    </div>
</div>
