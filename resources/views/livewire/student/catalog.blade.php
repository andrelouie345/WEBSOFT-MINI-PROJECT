<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\Borrow;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $categoryId = '';
    
    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryId()
    {
        $this->resetPage();
    }

    public function requestBorrow($bookId)
    {
        $user = auth()->user();
        
        // Enforce penalty/overdue limit
        $overdueCount = Borrow::where('user_id', $user->id)
            ->where(fn($q) => $q->where('status', 'overdue')->orWhere(fn($sq) => $sq->where('status', 'active')->where('due_at', '<', now())))
            ->count();

        if ($overdueCount > 0) {
            $this->dispatch('notify', message: 'Request Denied: You have outstanding overdue books. Please return them first.', type: 'error');
            return;
        }

        $book = Book::findOrFail($bookId);

        if ($book->available_copies <= 0) {
            $this->dispatch('notify', message: 'Request Denied: This book is currently out of stock.', type: 'error');
            return;
        }

        // Check duplicates
        $existing = Borrow::where('user_id', $user->id)
            ->where('book_id', $bookId)
            ->whereIn('status', ['pending', 'active', 'overdue'])
            ->exists();

        if ($existing) {
            $this->dispatch('notify', message: 'You already have an active request or loan for this book.', type: 'error');
            return;
        }

        // Create pending borrow request
        $borrow = Borrow::create([
            'user_id' => $user->id,
            'book_id' => $bookId,
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7), // Standard 7 days duration
            'status' => 'pending',
            'penalty' => 0.00,
        ]);

        activity()
            ->performedOn($borrow)
            ->causedBy($user)
            ->log('requested borrow for book: ' . $book->title);

        // Notify all librarians
        $librarians = \App\Models\User::where('role', 'librarian')->get();
        foreach ($librarians as $librarian) {
            \App\Models\Notification::create([
                'user_id' => $librarian->id,
                'type' => 'info',
                'title' => 'New Borrow Request',
                'message' => "{$user->name} has requested to borrow '{$book->title}'.",
                'link' => route('borrows.index'),
            ]);
        }
        
        $this->dispatch('notification-received');
        $this->dispatch('notify', message: 'Borrow request for "' . $book->title . '" submitted! Awaiting librarian approval.');
    }

    public function with(): array
    {
        // Fetch books requested or active for this user
        $myActiveBookIds = Borrow::where('user_id', auth()->id())
            ->whereIn('status', ['active', 'overdue'])
            ->pluck('book_id')
            ->toArray();

        $myPendingBookIds = Borrow::where('user_id', auth()->id())
            ->where('status', 'pending')
            ->pluck('book_id')
            ->toArray();

        return [
            'books' => Book::query()
                ->with('category')
                ->when($this->search, function ($query) {
                    $query->where('title', 'like', '%' . $this->search . '%')
                          ->orWhere('author', 'like', '%' . $this->search . '%')
                          ->orWhere('isbn', 'like', '%' . $this->search . '%');
                })
                ->when($this->categoryId, function ($query) {
                    $query->where('category_id', $this->categoryId);
                })
                ->orderBy('title')
                ->paginate(12),
            'categories' => Category::orderBy('name')->get(),
            'myActiveBookIds' => $myActiveBookIds,
            'myPendingBookIds' => $myPendingBookIds,
        ];
    }
}; ?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-bold font-outfit text-slate-800 dark:text-white">Explore Book Catalog</h2>
            <p class="text-xs text-slate-400">Search and request books to borrow instantly from the centralized central inventory</p>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="card-premium p-4 flex flex-col sm:flex-row justify-between items-center gap-4">
        <!-- Live Search Input -->
        <div class="relative w-full sm:w-96">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-10 pr-3 py-2 border border-slate-200 dark:border-slate-700 rounded-lg leading-5 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition duration-150 ease-in-out" placeholder="Search by Title, Author, or ISBN...">
        </div>
        
        <!-- Live Category Filter Dropdown -->
        <select wire:model.live="categoryId" class="block w-full sm:w-60 pl-3 pr-10 py-2 text-base border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100">
            <option value="">All Categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }} ({{ $category->books_count ?? $category->books()->count() }})</option>
            @endforeach
        </select>
    </div>

    <!-- Books Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        @forelse ($books as $book)
            <div class="card-premium overflow-hidden flex flex-col justify-between hover:shadow-md transition-all duration-300 btn-hover-scale bg-white dark:bg-slate-900 border-slate-200/60 dark:border-slate-800/60">
                <!-- Book Cover & Info -->
                <div>
                    <!-- Visual Cover Holder -->
                    <div class="relative h-48 bg-gradient-to-br from-indigo-500/10 to-violet-500/5 dark:from-slate-800/80 dark:to-slate-950 flex items-center justify-center border-b border-slate-100 dark:border-slate-800/50">
                        @if($book->image)
                            <img src="{{ asset('storage/' . $book->image) }}" class="absolute inset-0 w-full h-full object-cover transition-opacity duration-300">
                        @else
                            <div class="flex flex-col items-center justify-center text-slate-400">
                                <svg class="w-12 h-12 text-slate-350" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                <span class="text-[10px] font-semibold font-mono tracking-wider uppercase mt-2">NO COVER IMAGE</span>
                            </div>
                        @endif

                        <!-- Category Floating Pill -->
                        <span class="absolute top-3 left-3 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/90 dark:bg-slate-850/90 text-slate-700 dark:text-slate-300 shadow-sm border border-slate-100 dark:border-slate-800">
                            {{ $book->category->name }}
                        </span>

                        <!-- Availability Indicator -->
                        <div class="absolute top-3 right-3">
                            @if(in_array($book->id, $myActiveBookIds))
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500 text-white shadow-sm">Borrowed</span>
                            @elseif(in_array($book->id, $myPendingBookIds))
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-sm animate-pulse">Pending Request</span>
                            @elseif($book->available_copies > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500 text-white shadow-sm">Available</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white shadow-sm">Out of Stock</span>
                            @endif
                        </div>
                    </div>

                    <!-- Book Info Metadata -->
                    <div class="p-5 space-y-2">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-white line-clamp-1 leading-snug" title="{{ $book->title }}">{{ $book->title }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-1">by <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $book->author }}</span></p>
                        
                        @if($book->description)
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 line-clamp-2 leading-relaxed mt-2">{{ $book->description }}</p>
                        @else
                            <p class="text-[11px] text-slate-350 dark:text-slate-650 italic mt-2">No description available for this book.</p>
                        @endif

                        <div class="pt-2 flex justify-between items-center text-[10px] text-slate-400 dark:text-slate-500 border-t border-slate-100 dark:border-slate-800/60 mt-3 font-mono">
                            <span>ISBN: {{ $book->isbn }}</span>
                            <span class="font-semibold text-slate-500 dark:text-slate-400">
                                {{ $book->available_copies }} / {{ $book->total_copies }} copies free
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Book Footer / Request Button -->
                <div class="px-5 pb-5 pt-2">
                    @if(in_array($book->id, $myActiveBookIds))
                        <button disabled class="w-full text-center py-2 px-4 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-450 dark:text-slate-550 border border-slate-200 dark:border-slate-700/50 cursor-not-allowed">
                            Currently Borrowed
                        </button>
                    @elseif(in_array($book->id, $myPendingBookIds))
                        <button disabled class="w-full text-center py-2 px-4 rounded-xl text-xs font-bold bg-amber-50 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/30 cursor-not-allowed flex items-center justify-center space-x-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                            <span>Awaiting Librarian Approval</span>
                        </button>
                    @elseif($book->available_copies > 0)
                        <button wire:click="requestBorrow({{ $book->id }})" wire:loading.attr="disabled" class="w-full text-center py-2 px-4 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm hover:shadow transition-all duration-300 flex items-center justify-center space-x-2">
                            <span>Request to Borrow</span>
                        </button>
                    @else
                        <button disabled class="w-full text-center py-2 px-4 rounded-xl text-xs font-bold bg-rose-50 dark:bg-rose-950/25 text-rose-500 dark:text-rose-450 border border-rose-100 dark:border-rose-900/30 cursor-not-allowed">
                            Out of Stock
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full card-premium py-12 text-center text-slate-500 dark:text-slate-450">
                <svg class="mx-auto h-12 w-12 text-slate-350" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <h3 class="mt-4 text-sm font-bold text-slate-800 dark:text-white">No books matching your query</h3>
                <p class="text-xs text-slate-400 mt-1">Try refining your search terms or selecting a different category.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="pt-4">
        {{ $books->links() }}
    </div>
</div>
