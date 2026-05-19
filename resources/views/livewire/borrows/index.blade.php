<?php

use App\Models\Borrow;
use App\Models\Book;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    public bool $isReturnModalOpen = false;
    public ?Borrow $returningBorrow = null;
    public float $calculatedPenalty = 0.0;
    public float $penaltyRate = 10.0; // $10 per day overdue

    // For creating a new borrow record manually
    public bool $isCreateModalOpen = false;
    public $selectedUserId = '';
    public $selectedBookId = '';
    public int $borrowDays = 7;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortDirection = 'asc';
        }
        $this->sortField = $field;
    }

    public function openCreateModal()
    {
        $this->resetValidation();
        $this->selectedUserId = '';
        $this->selectedBookId = '';
        $this->borrowDays = 7;
        $this->isCreateModalOpen = true;
    }

    public function closeCreateModal()
    {
        $this->isCreateModalOpen = false;
    }

    public function createBorrow()
    {
        $validated = $this->validate([
            'selectedUserId' => 'required|exists:users,id',
            'selectedBookId' => 'required|exists:books,id',
            'borrowDays' => 'required|integer|min:1|max:30',
        ]);

        $book = Book::find($this->selectedBookId);

        if ($book->available_copies <= 0) {
            $this->addError('selectedBookId', 'This book is currently out of stock.');
            return;
        }

        // Create the borrow record
        $borrow = Borrow::create([
            'user_id' => $this->selectedUserId,
            'book_id' => $this->selectedBookId,
            'borrowed_at' => now(),
            'due_at' => now()->addDays($this->borrowDays),
            'status' => 'active',
        ]);

        // Decrement available copies
        $book->decrement('available_copies');

        activity()
           ->performedOn($borrow)
           ->causedBy(auth()->user())
           ->log('created borrow record');

        $this->closeCreateModal();
        $this->dispatch('notify', message: 'Borrow record created successfully.');
    }

    public function openReturnModal(Borrow $borrow)
    {
        $this->returningBorrow = $borrow;
        
        // Calculate penalty if overdue
        $now = now();
        if ($now->greaterThan($borrow->due_at) && $borrow->status !== 'returned') {
            $daysOverdue = $now->diffInDays($borrow->due_at);
            $this->calculatedPenalty = $daysOverdue * $this->penaltyRate;
        } else {
            $this->calculatedPenalty = 0.0;
        }

        $this->isReturnModalOpen = true;
    }

    public function closeReturnModal()
    {
        $this->isReturnModalOpen = false;
        $this->returningBorrow = null;
    }

    public function processReturn()
    {
        if (!$this->returningBorrow) return;

        $this->returningBorrow->update([
            'status' => 'returned',
            'returned_at' => now(),
            'penalty' => $this->calculatedPenalty > 0 ? $this->calculatedPenalty : 0.00,
        ]);

        // Increment available copies
        $this->returningBorrow->book->increment('available_copies');

        activity()
           ->performedOn($this->returningBorrow)
           ->causedBy(auth()->user())
           ->log('processed book return');

        $this->closeReturnModal();
        $this->dispatch('notify', message: 'Book returned successfully.');
    }

    public function markLost(Borrow $borrow)
    {
        $borrow->update([
            'status' => 'returned', // or a specific 'lost' status if you prefer
            'returned_at' => now(),
            'penalty' => 100.00, // Fixed penalty for lost book
        ]);
        
        // Note: We don't increment available copies because it's lost. 
        // We actually need to decrement total copies.
        $borrow->book->decrement('total_copies');

        activity()
           ->performedOn($borrow)
           ->causedBy(auth()->user())
           ->log('marked book as lost');

        $this->dispatch('notify', message: 'Book marked as lost. Penalty applied and inventory updated.', type: 'error');
    }

    public function restore(Borrow $borrow)
    {
        $borrow->restore();
        activity()->performedOn($borrow)->causedBy(auth()->user())->log('restored borrow record');
        $this->dispatch('notify', message: 'Borrow record restored successfully.');
    }

    public function approveRequest(Borrow $borrow)
    {
        if ($borrow->status !== 'pending') {
            $this->dispatch('notify', message: 'This request has already been processed.', type: 'error');
            return;
        }

        if ($borrow->book->available_copies <= 0) {
            $this->dispatch('notify', message: 'Cannot Approve: This book is currently out of stock.', type: 'error');
            return;
        }

        // Transition to active, restart the 7 days borrow period
        $borrow->update([
            'status' => 'active',
            'borrowed_at' => now(),
            'due_at' => now()->addDays(7),
        ]);

        // Decrement book inventory
        $borrow->book->decrement('available_copies');

        activity()
            ->performedOn($borrow)
            ->causedBy(auth()->user())
            ->log('approved borrow request for book: ' . $borrow->book->title);

        $this->dispatch('notify', message: 'Borrow request approved! Book is now checked out.');
    }

    public function rejectRequest(Borrow $borrow)
    {
        if ($borrow->status !== 'pending') {
            $this->dispatch('notify', message: 'This request has already been processed.', type: 'error');
            return;
        }

        activity()
            ->performedOn($borrow)
            ->causedBy(auth()->user())
            ->log('rejected borrow request for book: ' . $borrow->book->title);

        // Delete the request
        $borrow->delete();

        $this->dispatch('notify', message: 'Borrow request has been rejected.', type: 'error');
    }

    public function with(): array
    {
        return [
            'borrows' => Borrow::query()
                ->with(['user', 'book'])
                ->when($this->search, function ($query) {
                    $query->whereHas('user', function($q) {
                        $q->where('name', 'like', '%' . $this->search . '%')
                          ->orWhere('email', 'like', '%' . $this->search . '%');
                    })->orWhereHas('book', function($q) {
                        $q->where('title', 'like', '%' . $this->search . '%')
                          ->orWhere('isbn', 'like', '%' . $this->search . '%');
                    });
                })
                ->when($this->statusFilter, function ($query) {
                    $query->where('status', $this->statusFilter);
                })
                ->orderBy($this->sortField, $this->sortDirection)
                ->paginate(10),
            'users' => User::orderBy('name')->get(),
            'books' => Book::where('available_copies', '>', 0)->orderBy('title')->get(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold font-outfit text-slate-800 dark:text-white">Borrowing Management</h2>
        <button wire:click="openCreateModal" class="btn-primary flex items-center space-x-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
            <span>New Borrow</span>
        </button>
    </div>

    <!-- Controls -->
    <div class="card-premium p-4 flex flex-col sm:flex-row justify-between items-center gap-4">
        <div class="relative w-full sm:w-96">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-10 pr-3 py-2 border border-slate-200 dark:border-slate-700 rounded-lg leading-5 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition duration-150 ease-in-out" placeholder="Search user or book...">
        </div>
        
        <select wire:model.live="statusFilter" class="block w-full sm:w-48 pl-3 pr-10 py-2 text-base border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100">
            <option value="">All Statuses</option>
            <option value="pending">Pending Requests</option>
            <option value="active">Active</option>
            <option value="overdue">Overdue</option>
            <option value="returned">Returned</option>
        </select>
    </div>

    <!-- Table -->
    <div class="card-premium overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            User
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            Book
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-700" wire:click="sortBy('borrowed_at')">
                            Borrowed At
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-700" wire:click="sortBy('due_at')">
                            Due At
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            Status
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse ($borrows as $borrow)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        @if($borrow->user && $borrow->user->avatar)
                                            <img class="h-10 w-10 rounded-full object-cover" src="{{ asset('storage/' . $borrow->user->avatar) }}" alt="">
                                        @else
                                            <div class="h-10 w-10 rounded-full bg-indigo-100 dark:bg-indigo-900 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold">
                                                {{ substr($borrow->user?->name ?? 'U', 0, 1) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-slate-900 dark:text-white">{{ $borrow->user?->name ?? 'Deleted User' }}</div>
                                        <div class="text-sm text-slate-500 dark:text-slate-400">{{ $borrow->user?->email ?? 'N/A' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-slate-900 dark:text-white font-bold">{{ $borrow->book?->title ?? 'Deleted Book' }}</div>
                                <div class="text-sm text-slate-500 dark:text-slate-400 text-xs mt-1">ISBN: {{ $borrow->book?->isbn ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                @if($borrow->status === 'pending')
                                    <span class="italic text-slate-400">Requested today</span>
                                @else
                                    {{ \Carbon\Carbon::parse($borrow->borrowed_at)->format('M d, Y') }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                @if($borrow->status === 'pending')
                                    <span class="italic text-slate-400">7 Days (Est.)</span>
                                @else
                                    <span class="{{ \Carbon\Carbon::parse($borrow->due_at)->isPast() && $borrow->status !== 'returned' ? 'text-rose-600 font-bold' : '' }}">
                                        {{ \Carbon\Carbon::parse($borrow->due_at)->format('M d, Y') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($borrow->status === 'pending')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400 animate-pulse">Pending Request</span>
                                @elseif($borrow->status === 'active')
                                    @if(\Carbon\Carbon::parse($borrow->due_at)->isPast())
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-400">Overdue</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">Active</span>
                                    @endif
                                @elseif($borrow->status === 'overdue')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-400">Overdue</span>
                                @elseif($borrow->status === 'returned')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400">Returned</span>
                                @endif
                                
                                @if($borrow->penalty)
                                    <div class="text-xs text-rose-500 font-bold mt-1">Penalty: ${{ number_format($borrow->penalty, 2) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                @if($borrow->status === 'pending')
                                    <button wire:click="approveRequest({{ $borrow->id }})" class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 dark:bg-emerald-950/20 dark:hover:bg-emerald-900/30 text-xs font-bold rounded-lg border border-emerald-150 dark:border-emerald-900/30 transition-all duration-300 inline-block">
                                        Approve
                                    </button>
                                    <button wire:click="rejectRequest({{ $borrow->id }})" wire:confirm="Are you sure you want to reject this borrow request?" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-750 dark:bg-rose-950/20 dark:hover:bg-rose-900/30 text-xs font-bold rounded-lg border border-rose-150 dark:border-rose-900/30 transition-all duration-300 inline-block">
                                        Reject
                                    </button>
                                @else
                                    <a href="{{ route('reports.receipt', $borrow->id) }}" target="_blank" class="text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200" title="Download Receipt">
                                        <svg class="w-5 h-5 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </a>
                                    @if($borrow->status !== 'returned')
                                        <button wire:click="openReturnModal({{ $borrow->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Process Return</button>
                                        <button wire:click="markLost({{ $borrow->id }})" wire:confirm="Marking this book as lost will apply a fixed penalty and deduct it from the total inventory. Proceed?" class="text-rose-600 dark:text-rose-400 hover:text-rose-900 dark:hover:text-rose-300">Mark Lost</button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                                <h3 class="mt-2 text-sm font-medium text-slate-900 dark:text-white">No records found</h3>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700">
            {{ $borrows->links() }}
        </div>
    </div>

    <!-- Create Borrow Modal -->
    @if ($isCreateModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" wire:click="closeCreateModal"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200 dark:border-slate-700">
                <form wire:submit="createBorrow">
                    <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <h3 class="text-lg leading-6 font-medium font-outfit text-slate-900 dark:text-white mb-4" id="modal-title">New Borrow Record</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">User <span class="text-rose-500">*</span></label>
                                <select wire:model="selectedUserId" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                                    <option value="">Select User</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                                    @endforeach
                                </select>
                                @error('selectedUserId') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Book <span class="text-rose-500">*</span></label>
                                <select wire:model="selectedBookId" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                                    <option value="">Select Book (Available only)</option>
                                    @foreach($books as $book)
                                        <option value="{{ $book->id }}">{{ $book->title }} ({{ $book->available_copies }} available)</option>
                                    @endforeach
                                </select>
                                @error('selectedBookId') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Borrow Duration (Days) <span class="text-rose-500">*</span></label>
                                <input type="number" wire:model="borrowDays" min="1" max="30" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                                @error('borrowDays') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-50 dark:bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200 dark:border-slate-700">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Create Record</button>
                        <button type="button" wire:click="closeCreateModal" class="mt-3 w-full inline-flex justify-center rounded-lg border border-slate-300 dark:border-slate-600 shadow-sm px-4 py-2 bg-white dark:bg-slate-700 text-base font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Process Return Modal -->
    @if ($isReturnModalOpen && $returningBorrow)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" wire:click="closeReturnModal"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200 dark:border-slate-700">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium font-outfit text-slate-900 dark:text-white mb-4" id="modal-title">Process Return</h3>
                    
                    <div class="bg-slate-50 dark:bg-slate-700/50 rounded-lg p-4 mb-4">
                        <p class="text-sm text-slate-600 dark:text-slate-300"><span class="font-bold">Book:</span> {{ $returningBorrow->book->title }}</p>
                        <p class="text-sm text-slate-600 dark:text-slate-300 mt-1"><span class="font-bold">User:</span> {{ $returningBorrow->user->name }}</p>
                        <p class="text-sm text-slate-600 dark:text-slate-300 mt-1"><span class="font-bold">Due Date:</span> {{ \Carbon\Carbon::parse($returningBorrow->due_at)->format('M d, Y') }}</p>
                    </div>

                    @if($calculatedPenalty > 0)
                        <div class="bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 rounded-lg p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-rose-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-rose-800 dark:text-rose-300">Overdue Penalty Applicable</h3>
                                    <div class="mt-2 text-sm text-rose-700 dark:text-rose-400">
                                        <p>This book is overdue. A penalty of <strong>${{ number_format($calculatedPenalty, 2) }}</strong> will be recorded.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-lg p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-emerald-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-emerald-800 dark:text-emerald-300">Book is being returned on time. No penalties.</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200 dark:border-slate-700">
                    <button type="button" wire:click="processReturn" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Confirm Return</button>
                    <button type="button" wire:click="closeReturnModal" class="mt-3 w-full inline-flex justify-center rounded-lg border border-slate-300 dark:border-slate-600 shadow-sm px-4 py-2 bg-white dark:bg-slate-700 text-base font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
