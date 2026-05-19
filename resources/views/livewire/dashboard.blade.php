<div class="space-y-8 animate-fade-in pb-12">
    <!-- Storage & System Warnings -->
    @if($showStorageWarning)
        <div class="rounded-2xl {{ $storageWarning['type'] === 'critical' ? 'bg-rose-50/70 dark:bg-rose-950/20 border-rose-200/50 dark:border-rose-800/50' : 'bg-amber-50/70 dark:bg-amber-950/20 border-amber-200/50 dark:border-amber-800/50' }} border backdrop-blur-md p-4 transition-all duration-300 shadow-sm">
            <div class="flex items-center space-x-3">
                <div class="flex-shrink-0">
                    @if($storageWarning['type'] === 'critical')
                        <svg class="h-6 w-6 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    @else
                        <svg class="h-6 w-6 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    @endif
                </div>
                <div>
                    <p class="text-sm font-semibold {{ $storageWarning['type'] === 'critical' ? 'text-rose-800 dark:text-rose-300' : 'text-amber-800 dark:text-amber-300' }}">
                        {{ $storageWarning['message'] }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- Welcome & Greeting Section -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-gradient-to-r from-indigo-500/10 via-blue-500/5 to-transparent p-6 rounded-2xl border border-slate-200/50 dark:border-slate-800/50 backdrop-blur-sm">
        <div>
            <h1 class="text-3xl font-extrabold font-outfit text-slate-800 dark:text-white leading-tight">
                Welcome back, <span class="text-indigo-600 dark:text-indigo-400">{{ auth()->user()->name }}</span>!
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Here is what's happening at <span class="font-bold text-slate-700 dark:text-slate-300">PageTurner Library Enterprise</span> today.
            </p>
        </div>
        <div class="flex items-center gap-3 bg-white/80 dark:bg-slate-900/80 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span class="text-sm font-semibold text-slate-700 dark:text-slate-300 font-mono">
                {{ \Carbon\Carbon::now()->format('l, F d, Y') }}
            </span>
        </div>
    </div>

    <!-- Quick Action Cards Section -->
    <div class="space-y-3">
        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Quick Actions</h3>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
             @if(auth()->user()->isAdmin())
                <!-- Admin Quick Actions -->
                <a href="{{ route('books.index') }}" wire:navigate class="glass-panel p-4 rounded-xl flex items-center space-x-3 border border-slate-200/50 hover:border-indigo-500/30 dark:border-slate-800/50 dark:hover:border-indigo-500/30 shadow-sm hover:shadow-md transition-all duration-300 btn-hover-scale group">
                    <div class="p-2.5 bg-blue-100 dark:bg-blue-900/30 rounded-lg text-blue-600 group-hover:bg-blue-500 group-hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Inventory</p>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Add New Book</p>
                    </div>
                </a>

                <a href="{{ route('user-management') }}" wire:navigate class="glass-panel p-4 rounded-xl flex items-center space-x-3 border border-slate-200/50 hover:border-indigo-500/30 dark:border-slate-800/50 dark:hover:border-indigo-500/30 shadow-sm hover:shadow-md transition-all duration-300 btn-hover-scale group">
                    <div class="p-2.5 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg text-emerald-600 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Membership</p>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Register Member</p>
                    </div>
                </a>

                <a href="{{ route('borrows.index') }}" wire:navigate class="glass-panel p-4 rounded-xl flex items-center space-x-3 border border-slate-200/50 hover:border-indigo-500/30 dark:border-slate-800/50 dark:hover:border-indigo-500/30 shadow-sm hover:shadow-md transition-all duration-300 btn-hover-scale group">
                    <div class="p-2.5 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg text-indigo-600 group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Circulation</p>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Issue Book</p>
                    </div>
                </a>

                <a href="{{ route('reports.transaction-summary') }}" target="_blank" class="glass-panel p-4 rounded-xl flex items-center space-x-3 border border-slate-200/50 hover:border-indigo-500/30 dark:border-slate-800/50 dark:hover:border-indigo-500/30 shadow-sm hover:shadow-md transition-all duration-300 btn-hover-scale group">
                    <div class="p-2.5 bg-violet-100 dark:bg-violet-900/30 rounded-lg text-violet-600 group-hover:bg-violet-500 group-hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Analytics</p>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Generate Report</p>
                    </div>
                </a>
            @elseif(auth()->user()->isLibrarian())
                <!-- Librarian Quick Actions -->
                <a href="{{ route('books.index') }}" wire:navigate class="glass-panel col-span-2 p-4 rounded-xl flex items-center space-x-3 border border-slate-200/50 hover:border-indigo-500/30 dark:border-slate-800/50 dark:hover:border-indigo-500/30 shadow-sm hover:shadow-md transition-all duration-300 btn-hover-scale group">
                    <div class="p-2.5 bg-blue-100 dark:bg-blue-900/30 rounded-lg text-blue-600 group-hover:bg-blue-500 group-hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Inventory Management</p>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Manage Books & Catalog</p>
                    </div>
                </a>

                <a href="{{ route('borrows.index') }}" wire:navigate class="glass-panel col-span-2 p-4 rounded-xl flex items-center space-x-3 border border-slate-200/50 hover:border-indigo-500/30 dark:border-slate-800/50 dark:hover:border-indigo-500/30 shadow-sm hover:shadow-md transition-all duration-300 btn-hover-scale group">
                    <div class="p-2.5 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg text-indigo-600 group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Circulation</p>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Process Borrow & Return Requests</p>
                    </div>
                </a>
            @else
                <!-- Student Quick Actions -->
                <a href="{{ route('student.catalog') }}" wire:navigate class="glass-panel col-span-4 p-4 rounded-xl flex items-center space-x-3 border border-slate-200/50 hover:border-indigo-500/30 dark:border-slate-800/50 dark:hover:border-indigo-500/30 shadow-sm hover:shadow-md transition-all duration-300 btn-hover-scale group">
                    <div class="p-2.5 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg text-indigo-600 group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Explore Catalog</p>
                        <p class="text-xs text-slate-400">Search and borrow books directly</p>
                    </div>
                </a>
            @endif
        </div>
    </div>

    <!-- Date Range & Refresh Tools -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div class="flex items-center gap-3">
            <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Date Filters</label>
            <select wire:model.live="dateRange" class="bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-indigo-500 px-3 py-2">
                <option value="today">Today</option>
                <option value="7days">Last 7 Days</option>
                <option value="30days">Last 30 Days</option>
                <option value="90days">Last 90 Days</option>
                <option value="custom">Custom Range</option>
            </select>

            @if($dateRange === 'custom')
                <div class="flex items-center gap-2">
                    <input type="date" wire:model.live="customStartDate" class="bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs px-3 py-2 text-slate-700 dark:text-slate-200">
                    <span class="text-slate-500 text-xs font-bold">to</span>
                    <input type="date" wire:model.live="customEndDate" class="bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs px-3 py-2 text-slate-700 dark:text-slate-200">
                </div>
            @endif
        </div>

        <button wire:click="refresh" class="flex items-center gap-2 px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-300 transition-all duration-300 shadow-sm">
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Refresh Metrics
        </button>
    </div>

    <!-- Statistics Cards Layout -->
    @if(auth()->user()->isStudent())
        <!-- Overdue Alert Banner for Students -->
        @if(($stats['my_overdue_books'] ?? 0) > 0)
            <div class="rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200/50 dark:border-rose-800/50 backdrop-blur-md p-4 transition-all duration-300 shadow-sm animate-pulse">
                <div class="flex items-center space-x-3">
                    <div class="flex-shrink-0">
                        <svg class="h-6 w-6 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-rose-800 dark:text-rose-300">
                            Attention! You have {{ $stats['my_overdue_books'] }} overdue book(s). Please return them immediately to avoid additional penalties.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- 1. My Active Borrows -->
            <div class="card-premium p-6 flex flex-col justify-between bg-gradient-to-br from-blue-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">My Active Borrows</span>
                    <div class="p-2.5 bg-blue-100/80 dark:bg-blue-900/30 rounded-xl text-blue-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $stats['my_active_borrows'] }}</h3>
                    <p class="text-xs text-blue-500 font-semibold mt-1">Books currently in your hand</p>
                </div>
            </div>

            <!-- 2. My Overdue Books -->
            <div class="card-premium p-6 flex flex-col justify-between bg-gradient-to-br from-rose-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">My Overdue Books</span>
                    <div class="p-2.5 bg-rose-100/80 dark:bg-rose-900/30 rounded-xl text-rose-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight {{ $stats['my_overdue_books'] > 0 ? 'text-rose-600 dark:text-rose-400' : '' }}">{{ $stats['my_overdue_books'] }}</h3>
                    <p class="text-xs text-rose-500 font-semibold mt-1">Requires immediate return</p>
                </div>
            </div>

            <!-- 3. My Pending Requests -->
            <div class="card-premium p-6 flex flex-col justify-between bg-gradient-to-br from-amber-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">My Requests</span>
                    <div class="p-2.5 bg-amber-100/80 dark:bg-amber-900/30 rounded-xl text-amber-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $stats['my_pending_requests'] }}</h3>
                    <p class="text-xs text-amber-500 font-semibold mt-1">Pending librarian approval</p>
                </div>
            </div>

            <!-- 4. My Total Fines -->
            <div class="card-premium p-6 flex flex-col justify-between bg-gradient-to-br from-violet-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">My Fine Balance</span>
                    <div class="p-2.5 bg-violet-100/80 dark:bg-violet-900/30 rounded-xl text-violet-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M12 16v1"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight {{ $stats['my_fines'] > 0 ? 'text-rose-600 dark:text-rose-400' : '' }}">${{ number_format($stats['my_fines'], 2) }}</h3>
                    <p class="text-xs text-violet-500 font-semibold mt-1">Outstanding overdue penalties</p>
                </div>
            </div>
        </div>
    @else
        <!-- Global Admin/Librarian 6 Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-5">
            <!-- 1. Total Books -->
            <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-blue-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Books</span>
                    <div class="p-2 bg-blue-100/80 dark:bg-blue-900/30 rounded-xl text-blue-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $stats['total_books'] }}</h3>
                    <p class="text-xs text-blue-500 font-semibold mt-1">Unique titles available</p>
                </div>
            </div>

            <!-- 2. Borrowed Books -->
            <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-amber-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Borrowed</span>
                    <div class="p-2 bg-amber-100/80 dark:bg-amber-900/30 rounded-xl text-amber-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $stats['borrowed_books'] }}</h3>
                    <p class="text-xs text-amber-500 font-semibold mt-1">Currently checked out</p>
                </div>
            </div>

            <!-- 3. Available Books -->
            <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-emerald-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Available</span>
                    <div class="p-2 bg-emerald-100/80 dark:bg-emerald-900/30 rounded-xl text-emerald-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $stats['available_books'] }}</h3>
                    <p class="text-xs text-emerald-500 font-semibold mt-1">Copies in shelves</p>
                </div>
            </div>

            <!-- 4. Registered Members -->
            <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-indigo-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Members</span>
                    <div class="p-2 bg-indigo-100/80 dark:bg-indigo-900/30 rounded-xl text-indigo-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $stats['registered_members'] }}</h3>
                    <p class="text-xs text-indigo-500 font-semibold mt-1">Students registered</p>
                </div>
            </div>

            <!-- 5. Overdue Books -->
            <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-rose-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Overdue</span>
                    <div class="p-2 bg-rose-100/80 dark:bg-rose-900/30 rounded-xl text-rose-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight {{ $stats['overdue_books'] > 0 ? 'text-rose-600 dark:text-rose-400' : '' }}">{{ $stats['overdue_books'] }}</h3>
                    <p class="text-xs text-rose-500 font-semibold mt-1">Needs attention</p>
                </div>
            </div>

            <!-- 6. Monthly Transactions -->
            <div class="card-premium p-5 flex flex-col justify-between bg-gradient-to-br from-violet-500/5 to-transparent border-slate-200/60 dark:border-slate-800/60 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Monthly Trans.</span>
                    <div class="p-2 bg-violet-100/80 dark:bg-violet-900/30 rounded-xl text-violet-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </div>
                </div>
                <div class="mt-4">
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $stats['monthly_transactions'] }}</h3>
                    <p class="text-xs text-violet-500 font-semibold mt-1">Loans this month</p>
                </div>
            </div>
        </div>
    @endif

    <!-- Charts & Analytics Section -->
    @if(auth()->user()->isStudent())
        <!-- Student Catalog Discovery Panel -->
        <div class="card-premium p-6 border-slate-200/60 dark:border-slate-800/60 shadow-sm bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-lg font-bold font-outfit text-slate-800 dark:text-white">Popular Books in Catalog</h3>
                    <p class="text-xs text-slate-400">Discover what other students are reading right now</p>
                </div>
                <a href="{{ route('student.catalog') }}" wire:navigate class="px-4 py-2 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/30 text-xs font-bold text-indigo-600 dark:text-indigo-400 rounded-xl transition-all duration-300">
                    Explore Catalog
                </a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-6">
                @forelse($mostBorrowedBooks as $b)
                    <div class="glass-panel p-4 rounded-xl border border-slate-200/50 dark:border-slate-800/50 flex flex-col items-center text-center hover:shadow-md transition-all duration-300 btn-hover-scale">
                        <div class="w-24 h-36 bg-slate-100 dark:bg-slate-800 rounded-lg shadow-sm overflow-hidden flex items-center justify-center mb-3">
                            @if($b['image'])
                                <img src="{{ asset('storage/' . $b['image']) }}" class="w-full h-full object-cover">
                            @else
                                <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            @endif
                        </div>
                        <h4 class="font-bold text-xs text-slate-800 dark:text-white truncate w-full">{{ $b['title'] }}</h4>
                        <p class="text-[10px] text-slate-400 truncate w-full mt-0.5">{{ $b['author'] }}</p>
                        <span class="mt-2 text-[10px] font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/40 px-2 py-0.5 rounded-full shrink-0">{{ $b['borrows_count'] }} loans</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 italic col-span-full py-6">No popular books found</p>
                @endforelse
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Chart 1: Borrowing Trends -->
            <div class="lg:col-span-2 card-premium p-6 border-slate-200/60 dark:border-slate-800/60 shadow-sm bg-white dark:bg-slate-900">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="text-lg font-bold font-outfit text-slate-800 dark:text-white">Borrowing Trends</h3>
                        <p class="text-xs text-slate-400">Total volume of library checkout transactions</p>
                    </div>
                    <div class="flex items-center space-x-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Loans Volume</span>
                    </div>
                </div>
                <div class="relative h-72">
                    <canvas id="borrowingChart" height="280"></canvas>
                </div>
            </div>

            <!-- Sidebar Insights Panels -->
            <div class="space-y-6">
                <!-- Analytics Column 2: Most Borrowed Books -->
                <div class="card-premium p-6 border-slate-200/60 dark:border-slate-800/60 shadow-sm bg-white dark:bg-slate-900 flex flex-col justify-between">
                    <div>
                        <h3 class="text-lg font-bold font-outfit text-slate-800 dark:text-white mb-1">Most Borrowed Books</h3>
                        <p class="text-xs text-slate-400 mb-4">Top in-demand library titles</p>
                    </div>
                    <div class="space-y-4">
                        @forelse($mostBorrowedBooks as $b)
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-11 shrink-0 bg-slate-100 dark:bg-slate-800 rounded shadow-sm overflow-hidden flex items-center justify-center">
                                    @if($b['image'])
                                        <img src="{{ asset('storage/' . $b['image']) }}" class="w-full h-full object-cover">
                                    @else
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="font-bold text-slate-700 dark:text-slate-200 truncate pr-2">{{ $b['title'] }}</span>
                                        <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ $b['borrows_count'] }} loans</span>
                                    </div>
                                    <div class="w-full bg-slate-100 dark:bg-slate-800 h-1.5 rounded-full mt-1.5 overflow-hidden">
                                        <div class="h-full bg-indigo-500 rounded-full" style="width: {{ min(100, max(5, ($b['borrows_count'] / max(1, count($mostBorrowedBooks))) * 40)) }}%"></div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic text-center py-4">No borrowing transactions recorded yet</p>
                        @endforelse
                    </div>
                </div>

                <!-- Analytics Column 3: Monthly User Activity & Health -->
                <div class="card-premium p-6 border-slate-200/60 dark:border-slate-800/60 shadow-sm bg-white dark:bg-slate-900">
                    <h3 class="text-lg font-bold font-outfit text-slate-800 dark:text-white mb-1">Monthly User Activity</h3>
                    <p class="text-xs text-slate-400 mb-4">Unique active administrators & students checking-in</p>
                    <div class="flex items-center space-x-4">
                        <div class="relative flex items-center justify-center">
                            <!-- Simulated Circular Gauge Progress -->
                            <svg class="w-20 h-20 transform -rotate-90">
                                <circle cx="40" cy="40" r="32" stroke="currentColor" class="text-slate-100 dark:text-slate-800" stroke-width="6" fill="transparent" />
                                <circle cx="40" cy="40" r="32" stroke="currentColor" class="text-indigo-500" stroke-width="6" fill="transparent"
                                    stroke-dasharray="201"
                                    stroke-dashoffset="{{ max(0, 201 - (min(100, max(1, $monthlyUserActivity)) / 100) * 201) }}" />
                            </svg>
                            <div class="absolute text-sm font-extrabold text-slate-700 dark:text-slate-200 font-mono">{{ $monthlyUserActivity }}</div>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-700 dark:text-white">Active Users This Month</p>
                            <p class="text-xs text-slate-500 mt-0.5">Calculated from dynamic compliance log audit trails.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Recent Transactions High-Density Table -->
    <div class="card-premium p-6 border-slate-200/60 dark:border-slate-800/60 shadow-sm bg-white dark:bg-slate-900">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <div>
                <h3 class="text-lg font-bold font-outfit text-slate-800 dark:text-white">
                    {{ auth()->user()->isStudent() ? 'My Borrowing History' : 'Recent Transactions' }}
                </h3>
                <p class="text-xs text-slate-400">
                    {{ auth()->user()->isStudent() ? 'Your most recently recorded book borrows and requests' : 'The most recently recorded book borrows and check-out logs' }}
                </p>
            </div>
            @if(auth()->user()->isStudent())
                <a href="{{ route('student.my-borrows') }}" wire:navigate class="px-4 py-2 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/30 text-xs font-bold text-indigo-600 dark:text-indigo-400 rounded-xl transition-all duration-300">
                    View My History
                </a>
            @else
                <a href="{{ route('borrows.index') }}" wire:navigate class="px-4 py-2 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/30 text-xs font-bold text-indigo-600 dark:text-indigo-400 rounded-xl transition-all duration-300">
                    View All Loans
                </a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800">
                <thead>
                    <tr class="text-slate-400 text-xs font-bold uppercase text-left">
                        <th class="pb-3 font-semibold">Student Member</th>
                        <th class="pb-3 font-semibold">Borrowed Book</th>
                        <th class="pb-3 font-semibold">Check-out Date</th>
                        <th class="pb-3 font-semibold">Due Date</th>
                        <th class="pb-3 font-semibold text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200 text-sm">
                    @php
                        $query = \App\Models\Borrow::with(['user', 'book'])->latest();
                        if (auth()->user()->isStudent()) {
                            $query->where('user_id', auth()->id());
                        }
                        $activities = $query->take(6)->get();
                    @endphp
                    @forelse($activities as $activity)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                            <!-- 1. Member Avatars & Profiles -->
                            <td class="py-3.5 pr-4 whitespace-nowrap">
                                <div class="flex items-center space-x-3">
                                    @if($activity->user && $activity->user->avatar)
                                        <img class="h-9 w-9 rounded-xl object-cover shadow-sm" src="{{ asset('storage/' . $activity->user->avatar) }}">
                                    @else
                                        <div class="h-9 w-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 font-bold flex items-center justify-center text-xs">
                                            {{ substr($activity->user?->name ?? 'U', 0, 1) }}
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-bold text-slate-850 dark:text-white leading-tight">{{ $activity->user?->name ?? 'Deleted User' }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">{{ $activity->user?->email ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- 2. Book Covers & Details -->
                            <td class="py-3.5 pr-4 whitespace-nowrap">
                                <div class="flex items-center space-x-3">
                                    @if($activity->book && $activity->book->image)
                                        <img class="h-9 w-6 object-cover rounded shadow-sm" src="{{ asset('storage/' . $activity->book->image) }}">
                                    @else
                                        <div class="h-9 w-6 bg-slate-100 dark:bg-slate-800 rounded flex items-center justify-center shadow-sm">
                                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-bold text-slate-800 dark:text-white truncate max-w-xs leading-tight">{{ $activity->book?->title ?? 'Deleted Book' }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">ISBN: {{ $activity->book?->isbn ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- 3. Borrow Date -->
                            <td class="py-3.5 pr-4 whitespace-nowrap text-xs font-mono font-semibold text-slate-500 dark:text-slate-400">
                                {{ \Carbon\Carbon::parse($activity->borrowed_at)->format('M d, Y') }}
                            </td>

                            <!-- 4. Due Date -->
                            <td class="py-3.5 pr-4 whitespace-nowrap text-xs font-mono font-semibold">
                                <span class="{{ \Carbon\Carbon::parse($activity->due_at)->isPast() && $activity->status !== 'returned' ? 'text-rose-600 font-bold' : 'text-slate-500 dark:text-slate-400' }}">
                                    {{ \Carbon\Carbon::parse($activity->due_at)->format('M d, Y') }}
                                </span>
                            </td>

                            <!-- 5. Styled Status Pills -->
                            <td class="py-3.5 text-center whitespace-nowrap">
                                @if($activity->status === 'returned')
                                    <span class="badge-premium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/20 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/30">Returned</span>
                                @elseif($activity->status === 'pending')
                                    <span class="badge-premium bg-amber-50 text-amber-700 dark:bg-amber-950/20 dark:text-amber-400 border border-amber-100 dark:border-amber-900/30 animate-pulse">Pending Request</span>
                                @elseif(\Carbon\Carbon::parse($activity->due_at)->isPast())
                                    <span class="badge-premium bg-rose-50 text-rose-700 dark:bg-rose-950/20 dark:text-rose-400 border border-rose-100 dark:border-rose-900/30 animate-pulse">Overdue</span>
                                @else
                                    <span class="badge-premium bg-blue-50 text-blue-700 dark:bg-blue-950/20 dark:text-blue-400 border border-blue-100 dark:border-blue-900/30">Active</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 italic">No borrow logs found inside the selected date range</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('livewire:navigated', () => {
        initChart();
    });

    document.addEventListener('DOMContentLoaded', () => {
        initChart();
    });

    @this.on('updated', () => {
        setTimeout(initChart, 50);
    });

    let chartInstance = null;

    function initChart() {
        const canvas = document.getElementById('borrowingChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        if (chartInstance) {
            chartInstance.destroy();
        }

        const gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(99, 102, 241, 0.25)');
        gradient.addColorStop(1, 'rgba(99, 102, 241, 0)');

        chartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: @js($chartData['labels']),
                datasets: [{
                    label: 'Books Borrowed',
                    data: @js($chartData['data']),
                    borderColor: '#6366f1',
                    borderWidth: 3,
                    fill: true,
                    backgroundColor: gradient,
                    tension: 0.35,
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(99, 102, 241, 0.05)' },
                        ticks: { 
                            font: { family: 'Inter', weight: 'bold' },
                            color: '#94a3b8'
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { 
                            font: { family: 'Inter', weight: 'bold' },
                            color: '#94a3b8'
                        }
                    }
                }
            }
        });
    }
</script>
@endpush
