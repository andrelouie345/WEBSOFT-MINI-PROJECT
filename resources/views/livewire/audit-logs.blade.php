<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $dateFilter = '';
    public string $eventFilter = '';

    public function updatingSearch() { $this->resetPage(); }
    public function updatingDateFilter() { $this->resetPage(); }
    public function updatingEventFilter() { $this->resetPage(); }

    public function downloadReport()
    {
        return redirect()->route('reports.activity');
    }

    public function with(): array
    {
        return [
            'logs' => Activity::with('causer')
                ->when($this->search, function ($query) {
                    $query->where('description', 'like', '%' . $this->search . '%')
                          ->orWhereHas('causer', function ($q) {
                              $q->where('name', 'like', '%' . $this->search . '%');
                          });
                })
                ->when($this->eventFilter, function ($query) {
                    $query->where('event', $this->eventFilter);
                })
                ->when($this->dateFilter, function ($query) {
                    if ($this->dateFilter === 'today') {
                        $query->whereDate('created_at', today());
                    } elseif ($this->dateFilter === 'week') {
                        $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
                    } elseif ($this->dateFilter === 'month') {
                        $query->whereMonth('created_at', now()->month);
                    }
                })
                ->latest()
                ->paginate(15)
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold font-outfit text-slate-800 dark:text-white">Audit Logs</h3>
        <div class="flex gap-2">
            <a href="{{ route('reports.user-activity') }}" target="_blank" class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-semibold hover:bg-emerald-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                User Activity Report
            </a>
            <a href="{{ route('reports.transaction-summary') }}" target="_blank" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Transaction Summary
            </a>
            <button wire:click="downloadReport" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Activity Log Report
            </button>
        </div>
    </div>

    <!-- Controls -->
    <div class="card-premium p-4 flex flex-col sm:flex-row gap-4 items-center">
        <div class="relative w-full sm:w-80">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-10 pr-3 py-2 border border-slate-200 dark:border-slate-700 rounded-lg leading-5 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 sm:text-sm transition duration-150 ease-in-out" placeholder="Search logs...">
        </div>
        
        <select wire:model.live="eventFilter" class="block w-full sm:w-48 pl-3 pr-10 py-2 text-base border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-indigo-500 sm:text-sm rounded-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100">
            <option value="">All Events</option>
            <option value="created">Created</option>
            <option value="updated">Updated</option>
            <option value="deleted">Deleted</option>
        </select>

        <select wire:model.live="dateFilter" class="block w-full sm:w-48 pl-3 pr-10 py-2 text-base border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-indigo-500 sm:text-sm rounded-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100">
            <option value="">All Time</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
        </select>
    </div>

    <!-- Table -->
    <div class="card-premium overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Timestamp</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Causer</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Event</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Description</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Subject Type</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Subject ID</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                {{ $log->created_at->format('M d, Y H:i:s') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($log->causer)
                                    <div class="flex items-center">
                                        @if($log->causer->avatar)
                                            <img class="h-6 w-6 rounded-full object-cover mr-2" src="{{ asset('storage/' . $log->causer->avatar) }}" alt="">
                                        @else
                                            <div class="h-6 w-6 rounded-full bg-indigo-100 flex items-center justify-center text-xs text-indigo-600 font-bold mr-2">
                                                {{ substr($log->causer->name, 0, 1) }}
                                            </div>
                                        @endif
                                        <div class="text-sm font-medium text-slate-900 dark:text-white">{{ $log->causer->name }}</div>
                                    </div>
                                @else
                                    <span class="text-sm text-slate-500 italic">System</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                @if($log->event === 'created')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800">Created</span>
                                @elseif($log->event === 'updated')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Updated</span>
                                @elseif($log->event === 'deleted')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-rose-100 text-rose-800">Deleted</span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-slate-100 text-slate-800 capitalize">{{ $log->event ?? 'N/A' }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                                {{ ucfirst($log->description) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                {{ class_basename($log->subject_type) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400 font-mono">
                                {{ $log->subject_id ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                                <h3 class="mt-2 text-sm font-medium text-slate-900 dark:text-white">No logs found</h3>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700">
            {{ $logs->links() }}
        </div>
    </div>
</div>
