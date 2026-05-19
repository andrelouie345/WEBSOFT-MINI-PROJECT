<x-app-layout>
    <x-slot name="header">
        {{ __('Library Overview') }}
    </x-slot>

    <div class="space-y-8 animate-fade-in">
        <!-- Stats Widgets -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="card-premium p-6 flex items-center space-x-4 bg-gradient-to-br from-indigo-500/10 to-transparent">
                <div class="p-3 bg-indigo-100 dark:bg-indigo-900/30 rounded-2xl">
                    <svg class="w-8 h-8 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Total Books</p>
                    <h3 class="text-2xl font-bold text-slate-800 dark:text-white">{{ $stats['total_books'] }}</h3>
                </div>
            </div>

            <div class="card-premium p-6 flex items-center space-x-4 bg-gradient-to-br from-emerald-500/10 to-transparent">
                <div class="p-3 bg-emerald-100 dark:bg-emerald-900/30 rounded-2xl">
                    <svg class="w-8 h-8 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Total Students</p>
                    <h3 class="text-2xl font-bold text-slate-800 dark:text-white">{{ $stats['total_students'] }}</h3>
                </div>
            </div>

            <div class="card-premium p-6 flex items-center space-x-4 bg-gradient-to-br from-blue-500/10 to-transparent">
                <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-2xl">
                    <svg class="w-8 h-8 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Active Borrows</p>
                    <h3 class="text-2xl font-bold text-slate-800 dark:text-white">{{ $stats['active_borrows'] }}</h3>
                </div>
            </div>

            <div class="card-premium p-6 flex items-center space-x-4 bg-gradient-to-br from-rose-500/10 to-transparent">
                <div class="p-3 bg-rose-100 dark:bg-rose-900/30 rounded-2xl">
                    <svg class="w-8 h-8 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Overdue Books</p>
                    <h3 class="text-2xl font-bold text-slate-800 dark:text-white">{{ $stats['overdue_books'] }}</h3>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Analytics Chart -->
            <div class="lg:col-span-2 card-premium p-8">
                <div class="flex items-center justify-between mb-8">
                    <h3 class="text-xl font-bold font-outfit text-slate-800 dark:text-white">Borrowing Trends</h3>
                    <select class="bg-slate-50 dark:bg-slate-800 border-none rounded-lg text-sm font-medium focus:ring-2 focus:ring-indigo-500">
                        <option>Last 7 Days</option>
                        <option>Last 30 Days</option>
                    </select>
                </div>
                <canvas id="borrowingChart" height="280"></canvas>
            </div>

            <!-- Recent Activity -->
            <div class="card-premium p-8 overflow-hidden">
                <h3 class="text-xl font-bold font-outfit text-slate-800 dark:text-white mb-6">Recent Activity</h3>
                <div class="space-y-6">
                    @foreach(\App\Models\Borrow::with(['user', 'book'])->latest()->take(5)->get() as $activity)
                        <div class="flex items-start space-x-4">
                            <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center shrink-0">
                                @if($activity->status === 'returned')
                                    <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                @elseif($activity->status === 'overdue')
                                    <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                @else
                                    <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-800 dark:text-slate-200 truncate">
                                    <span class="font-bold">{{ $activity->user->name }}</span> 
                                    @if($activity->status === 'returned') returned @else borrowed @endif
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $activity->book->title }}</span>
                                </p>
                                <p class="text-xs text-slate-500">{{ $activity->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button class="w-full mt-8 py-3 text-sm font-semibold text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-colors">
                    View All Activities
                </button>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('borrowingChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(99, 102, 241, 0.2)');
        gradient.addColorStop(1, 'rgba(99, 102, 241, 0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Books Borrowed',
                    data: [12, 19, 3, 5, 2, 3, 10],
                    borderColor: '#6366f1',
                    borderWidth: 3,
                    fill: true,
                    backgroundColor: gradient,
                    tension: 0.4,
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: { font: { family: 'Inter' } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Inter' } }
                    }
                }
            }
        });
    </script>
    @endpush
</x-app-layout>
