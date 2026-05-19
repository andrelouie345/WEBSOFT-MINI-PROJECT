<?php

use App\Models\Book;
use App\Models\Category;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\BooksExport;
use App\Imports\BooksImport;

new class extends Component
{
    use WithPagination, WithFileUploads;

    public string $search = '';
    public string $sortField = 'title';
    public string $sortDirection = 'asc';
    public $categoryFilter = '';

    public bool $isModalOpen = false;
    public bool $isImportModalOpen = false;
    public ?Book $editingBook = null;
    
    // Form fields
    public string $title = '';
    public string $author = '';
    public string $isbn = '';
    public string $description = '';
    public $category_id;
    public int $total_copies = 1;
    public $image; // For upload
    public ?string $currentImage = null;
    
    // Import
    public $importFile;
    public array $importErrors = [];
    public array $importPreview = [];
    public bool $showImportPreview = false;

    // Bulk actions
    public array $selectedBooks = [];
    public bool $selectAll = false;

    // Column visibility
    public array $visibleColumns = [
        'image' => true,
        'title' => true,
        'author' => true,
        'isbn' => true,
        'category' => true,
        'copies' => true,
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter()
    {
        $this->resetPage();
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedBooks = $this->getBooksQuery()->pluck('id')->map(fn($id) => (string) $id)->toArray();
        } else {
            $this->selectedBooks = [];
        }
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

    public function openModal(?Book $book = null)
    {
        $this->resetValidation();
        $this->image = null;
        
        if ($book && $book->exists) {
            $this->editingBook = $book;
            $this->title = $book->title;
            $this->author = $book->author;
            $this->isbn = $book->isbn;
            $this->description = $book->description ?? '';
            $this->category_id = $book->category_id;
            $this->total_copies = $book->total_copies;
            $this->currentImage = $book->image;
        } else {
            $this->editingBook = null;
            $this->title = '';
            $this->author = '';
            $this->isbn = '';
            $this->description = '';
            $this->category_id = null;
            $this->currentImage = null;
            $this->total_copies = 1;
        }
        
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->editingBook = null;
    }

    public function save()
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'string', 'max:13', Rule::unique('books', 'isbn')->ignore($this->editingBook?->id)],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'total_copies' => ['required', 'integer', 'min:1'],
            'image' => ['nullable', 'image', 'max:2048'], // 2MB Max
        ];

        $validated = $this->validate($rules);

        if ($this->image) {
            $path = $this->image->store('books', 'public');
            $validated['image'] = $path;
            
            // Delete old image if exists
            if ($this->editingBook && $this->editingBook->image) {
                Storage::disk('public')->delete($this->editingBook->image);
            }
        }

        if ($this->editingBook) {
            // Adjust available copies based on total copies change
            $diff = $validated['total_copies'] - $this->editingBook->total_copies;
            $validated['available_copies'] = $this->editingBook->available_copies + $diff;
            
            // Prevent reducing total below borrowed
            if ($validated['available_copies'] < 0) {
                $this->addError('total_copies', 'Cannot reduce total copies below currently borrowed copies.');
                return;
            }

            $this->editingBook->update($validated);
            activity()->performedOn($this->editingBook)->causedBy(auth()->user())->log('updated book');
            $this->dispatch('notify', message: 'Book updated successfully.');
        } else {
            $validated['available_copies'] = $validated['total_copies'];
            $book = Book::create($validated);
            activity()->performedOn($book)->causedBy(auth()->user())->log('created book');
            $this->dispatch('notify', message: 'Book created successfully.');
        }

        $this->closeModal();
    }

    public function delete(Book $book)
    {
        if ($book->borrows()->where('status', '!=', 'returned')->count() > 0) {
            $this->dispatch('notify', message: 'Cannot delete book. There are active borrows.', type: 'error');
            return;
        }

        if ($book->image) {
            Storage::disk('public')->delete($book->image);
        }

        activity()->performedOn($book)->causedBy(auth()->user())->log('deleted book');
        $book->delete();
        $this->dispatch('notify', message: 'Book deleted successfully.');
    }

    public function restore(Book $book)
    {
        $book->restore();
        activity()->performedOn($book)->causedBy(auth()->user())->log('restored book');
        $this->dispatch('notify', message: 'Book restored successfully.');
    }

    public function forceDelete(Book $book)
    {
        if ($book->image) {
            Storage::disk('public')->delete($book->image);
        }

        activity()->performedOn($book)->causedBy(auth()->user())->log('permanently deleted book');
        $book->forceDelete();
        $this->dispatch('notify', message: 'Book permanently deleted.');
    }

    public function bulkDelete()
    {
        if (empty($this->selectedBooks)) return;

        $books = Book::whereIn('id', $this->selectedBooks)->get();
        $deletedCount = 0;

        foreach ($books as $book) {
            if ($book->borrows()->where('status', '!=', 'returned')->count() === 0) {
                if ($book->image) Storage::disk('public')->delete($book->image);
                activity()->performedOn($book)->causedBy(auth()->user())->log('bulk deleted book');
                $book->delete();
                $deletedCount++;
            }
        }

        $this->selectedBooks = [];
        $this->selectAll = false;
        
        $this->dispatch('notify', message: "Bulk deleted $deletedCount books.");
    }

    public function exportBooks()
    {
        activity()->causedBy(auth()->user())->log('exported books to excel');
        return Excel::download(new BooksExport, 'books_'.now()->format('Ymd_His').'.xlsx');
    }

    public function openImportModal()
    {
        $this->importFile = null;
        $this->isImportModalOpen = true;
    }

    public function closeImportModal()
    {
        $this->isImportModalOpen = false;
    }

    public function import()
    {
        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,xls,csv'
        ]);

        try {
            $import = new BooksImport();
            Excel::import($import, $this->importFile->getRealPath());
            
            $successCount = $import->getSuccessCount();
            $failureCount = $import->getFailureCount();
            $errors = $import->getErrors();
            
            if ($failureCount > 0) {
                $this->importErrors = $errors;
                $this->dispatch('notify', message: "Import completed: {$successCount} successful, {$failureCount} failed.", type: 'warning');
            } else {
                $this->dispatch('notify', message: "Books imported successfully. {$successCount} books added.");
            }
            
            $this->importFile = null;
        } catch (\Exception $e) {
            $this->dispatch('notify', message: 'Import failed: ' . $e->getMessage(), type: 'error');
        }
    }

    public function previewImport()
    {
        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,xls,csv'
        ]);

        try {
            $import = new BooksImport(true);
            Excel::import($import, $this->importFile->getRealPath());
            
            $this->importPreview = $import->getPreview();
            $this->showImportPreview = true;
        } catch (\Exception $e) {
            $this->dispatch('notify', message: 'Preview failed: ' . $e->getMessage(), type: 'error');
        }
    }

    public function cancelImportPreview()
    {
        $this->showImportPreview = false;
        $this->importPreview = [];
        $this->importFile = null;
    }

    public function downloadErrorReport()
    {
        if (empty($this->importErrors)) {
            $this->dispatch('notify', message: 'No errors to report.', type: 'error');
            return;
        }

        $csv = \League\Csv\Writer::createFromString('');
        $csv->insertOne(['Title', 'Author', 'ISBN', 'Category', 'Error']);
        
        foreach ($this->importErrors as $error) {
            $csv->insertOne([
                $error['row']['title'] ?? '',
                $error['row']['author'] ?? '',
                $error['row']['isbn'] ?? '',
                $error['row']['category'] ?? '',
                $error['error'],
            ]);
        }

        return response()->streamDownload(function () use ($csv) {
            echo $csv->toString();
        }, 'import-errors.csv');
    }

    public function toggleColumn($column)
    {
        $this->visibleColumns[$column] = !$this->visibleColumns[$column];
    }

    private function getBooksQuery()
    {
        return Book::query()
            ->with('category')
            ->when($this->search, function ($query) {
                $query->where(function($q) {
                    $q->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('author', 'like', '%' . $this->search . '%')
                      ->orWhere('isbn', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->categoryFilter, function ($query) {
                $query->where('category_id', $this->categoryFilter);
            })
            ->orderBy($this->sortField, $this->sortDirection);
    }

    public function with(): array
    {
        return [
            'books' => $this->getBooksQuery()->paginate(10),
            'categories' => Category::orderBy('name')->get()
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold font-outfit text-slate-800 dark:text-white">Books Management</h2>
        <div class="flex items-center space-x-3">
            <button wire:click="exportBooks" class="px-4 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 rounded-lg text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export
            </button>
            <button wire:click="openImportModal" class="px-4 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 rounded-lg text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Import
            </button>
            <button wire:click="openModal" class="btn-primary flex items-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                <span>Add Book</span>
            </button>
        </div>
    </div>

    <!-- Controls -->
    <div class="card-premium p-4 flex flex-col sm:flex-row justify-between items-center gap-4">
        <div class="flex flex-col sm:flex-row gap-4 w-full sm:w-auto">
            <div class="relative w-full sm:w-80">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-10 pr-3 py-2 border border-slate-200 dark:border-slate-700 rounded-lg leading-5 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition duration-150 ease-in-out" placeholder="Search by title, author, ISBN...">
            </div>
            
            <select wire:model.live="categoryFilter" class="block w-full sm:w-48 pl-3 pr-10 py-2 text-base border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-4 w-full sm:w-auto justify-between sm:justify-end">
            @if(count($selectedBooks) > 0)
                <button wire:click="bulkDelete" wire:confirm="Are you sure you want to delete {{ count($selectedBooks) }} books?" class="px-4 py-2 bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400 rounded-lg text-sm font-semibold hover:bg-rose-200 dark:hover:bg-rose-900/50 transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Delete Selected
                </button>
            @endif

            <!-- Column Visibility Dropdown -->
            <div x-data="{ open: false }" class="relative inline-block text-left">
                <button @click="open = !open" type="button" class="inline-flex justify-center w-full rounded-md border border-slate-300 dark:border-slate-600 shadow-sm px-4 py-2 bg-white dark:bg-slate-700 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none">
                    Columns
                    <svg class="-mr-1 ml-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div x-show="open" @click.away="open = false" style="display: none;" class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg bg-white dark:bg-slate-800 ring-1 ring-black ring-opacity-5 z-10 p-2">
                    @foreach($visibleColumns as $col => $isVisible)
                        <label class="flex items-center px-2 py-2 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700 rounded">
                            <input type="checkbox" wire:click="toggleColumn('{{ $col }}')" {{ $isVisible ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="ml-2 text-sm text-slate-700 dark:text-slate-300 capitalize">{{ $col }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="card-premium overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider w-12">
                            <input type="checkbox" wire:model.live="selectAll" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        </th>
                        
                        @if($visibleColumns['image'])
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            Cover
                        </th>
                        @endif

                        @if($visibleColumns['title'])
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-700" wire:click="sortBy('title')">
                            <div class="flex items-center space-x-1">
                                <span>Title</span>
                                @if ($sortField === 'title')
                                    <svg class="w-4 h-4 {{ $sortDirection === 'asc' ? 'transform rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                @endif
                            </div>
                        </th>
                        @endif

                        @if($visibleColumns['author'])
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-700" wire:click="sortBy('author')">
                            Author
                        </th>
                        @endif

                        @if($visibleColumns['isbn'])
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            ISBN
                        </th>
                        @endif

                        @if($visibleColumns['category'])
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            Category
                        </th>
                        @endif

                        @if($visibleColumns['copies'])
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            Availability
                        </th>
                        @endif

                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse ($books as $book)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors {{ in_array($book->id, $selectedBooks) ? 'bg-indigo-50 dark:bg-indigo-900/20' : '' }}">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <input type="checkbox" value="{{ $book->id }}" wire:model.live="selectedBooks" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            </td>

                            @if($visibleColumns['image'])
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($book->image)
                                    <img src="{{ asset('storage/' . $book->image) }}" class="h-12 w-9 object-cover rounded shadow-sm" alt="Cover">
                                @else
                                    <div class="h-12 w-9 bg-slate-200 dark:bg-slate-700 rounded flex items-center justify-center shadow-sm">
                                        <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    </div>
                                @endif
                            </td>
                            @endif

                            @if($visibleColumns['title'])
                            <td class="px-6 py-4 text-sm font-medium text-slate-900 dark:text-white">
                                <div class="font-bold">{{ $book->title }}</div>
                            </td>
                            @endif

                            @if($visibleColumns['author'])
                            <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                                {{ $book->author }}
                            </td>
                            @endif

                            @if($visibleColumns['isbn'])
                            <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400 font-mono">
                                {{ $book->isbn }}
                            </td>
                            @endif

                            @if($visibleColumns['category'])
                            <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                                <span class="px-2 py-1 text-xs rounded-md bg-slate-100 dark:bg-slate-700">{{ $book->category->name }}</span>
                            </td>
                            @endif

                            @if($visibleColumns['copies'])
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex flex-col items-center">
                                    <span class="text-sm font-bold {{ $book->available_copies > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $book->available_copies }} / {{ $book->total_copies }}
                                    </span>
                                    <div class="w-16 h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full mt-1 overflow-hidden">
                                        <div class="h-full {{ $book->available_copies > 0 ? 'bg-emerald-500' : 'bg-rose-500' }}" style="width: {{ ($book->available_copies / max(1, $book->total_copies)) * 100 }}%"></div>
                                    </div>
                                </div>
                            </td>
                            @endif

                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <button wire:click="openModal({{ $book->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Edit</button>
                                <button wire:click="delete({{ $book->id }})" wire:confirm="Are you sure you want to delete this book?" class="text-rose-600 dark:text-rose-400 hover:text-rose-900 dark:hover:text-rose-300">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                                <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                                <h3 class="mt-2 text-sm font-medium text-slate-900 dark:text-white">No books found</h3>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700">
            {{ $books->links() }}
        </div>
    </div>

    <!-- Modal -->
    @if ($isModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" wire:click="closeModal"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200 dark:border-slate-700">
                <form wire:submit="save">
                    <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <h3 class="text-lg leading-6 font-medium font-outfit text-slate-900 dark:text-white mb-4" id="modal-title">
                            {{ $editingBook ? 'Edit Book' : 'Add Book' }}
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Left Col -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Cover Image</label>
                                    <div class="mt-1 flex items-center space-x-4">
                                        @if ($image)
                                            <img src="{{ $image->temporaryUrl() }}" class="h-24 w-16 object-cover rounded border">
                                        @elseif ($currentImage)
                                            <img src="{{ asset('storage/' . $currentImage) }}" class="h-24 w-16 object-cover rounded border">
                                        @endif
                                        <input type="file" wire:model="image" class="text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    </div>
                                    @error('image') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                    <div wire:loading wire:target="image" class="text-xs text-indigo-600 mt-1">Uploading...</div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Title <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="title" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                                    @error('title') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Author <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="author" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                                    @error('author') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <!-- Right Col -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">ISBN <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="isbn" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                                    @error('isbn') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Category <span class="text-rose-500">*</span></label>
                                    <select wire:model="category_id" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                                        <option value="">Select a category</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('category_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Total Copies <span class="text-rose-500">*</span></label>
                                    <input type="number" wire:model="total_copies" min="1" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                                    @error('total_copies') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="col-span-1 md:col-span-2">
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Description</label>
                                <textarea wire:model="description" rows="3" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
                                @error('description') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-50 dark:bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200 dark:border-slate-700">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                            Save Book
                        </button>
                        <button type="button" wire:click="closeModal" class="mt-3 w-full inline-flex justify-center rounded-lg border border-slate-300 dark:border-slate-600 shadow-sm px-4 py-2 bg-white dark:bg-slate-700 text-base font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Import Modal -->
    @if ($isImportModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" wire:click="closeImportModal"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200 dark:border-slate-700">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium font-outfit text-slate-900 dark:text-white mb-4" id="modal-title">
                        Import Books
                    </h3>
                    
                    @if($showImportPreview)
                        <!-- Preview Section -->
                        <div class="mb-4">
                            <h4 class="text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Preview (first 10 rows)</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                                    <thead class="bg-slate-50 dark:bg-slate-700">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Title</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Author</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">ISBN</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Category</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Copies</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                                        @foreach(array_slice($importPreview, 0, 10) as $row)
                                            <tr>
                                                <td class="px-3 py-2 text-sm text-slate-900 dark:text-slate-200">{{ $row['title'] ?? '' }}</td>
                                                <td class="px-3 py-2 text-sm text-slate-900 dark:text-slate-200">{{ $row['author'] ?? '' }}</td>
                                                <td class="px-3 py-2 text-sm text-slate-900 dark:text-slate-200">{{ $row['isbn'] ?? '' }}</td>
                                                <td class="px-3 py-2 text-sm text-slate-900 dark:text-slate-200">{{ $row['category'] ?? '' }}</td>
                                                <td class="px-3 py-2 text-sm text-slate-900 dark:text-slate-200">{{ $row['total_copies'] ?? '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <p class="text-xs text-slate-500 mt-2">Showing {{ min(10, count($importPreview)) }} of {{ count($importPreview) }} rows</p>
                        </div>
                    @endif

                    @if(!empty($importErrors))
                        <!-- Error Report Section -->
                        <div class="mb-4 p-4 bg-rose-50 dark:bg-rose-900/20 rounded-lg border border-rose-200 dark:border-rose-800">
                            <div class="flex justify-between items-center mb-2">
                                <h4 class="text-sm font-medium text-rose-800 dark:text-rose-300">Import Errors ({{ count($importErrors) }})</h4>
                                <button wire:click="downloadErrorReport" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">
                                    Download Error Report
                                </button>
                            </div>
                            <div class="max-h-32 overflow-y-auto text-xs">
                                @foreach(array_slice($importErrors, 0, 5) as $error)
                                    <p class="text-rose-700 dark:text-rose-400">{{ $error['error'] }}: {{ $error['row']['title'] ?? 'Unknown' }}</p>
                                @endforeach
                                @if(count($importErrors) > 5)
                                    <p class="text-rose-600 dark:text-rose-400">... and {{ count($importErrors) - 5 }} more</p>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="space-y-4">
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            Please upload an Excel (.xlsx, .xls) or CSV file. The file should have headings: title, author, isbn, category, total_copies.
                        </p>
                        <div>
                            <input type="file" wire:model="importFile" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            @error('importFile') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            <div wire:loading wire:target="importFile" class="text-xs text-indigo-600 mt-1">Uploading...</div>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200 dark:border-slate-700">
                    @if($showImportPreview)
                        <button type="button" wire:click="import" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                            Confirm Import
                        </button>
                        <button type="button" wire:click="cancelImportPreview" class="mt-3 w-full inline-flex justify-center rounded-lg border border-slate-300 dark:border-slate-600 shadow-sm px-4 py-2 bg-white dark:bg-slate-700 text-base font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                            Cancel
                        </button>
                    @else
                        <button type="button" wire:click="previewImport" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-emerald-600 text-base font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                            Preview
                        </button>
                        <button type="button" wire:click="import" class="mt-3 w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                            Import Directly
                        </button>
                        <button type="button" wire:click="closeImportModal" class="mt-3 w-full inline-flex justify-center rounded-lg border border-slate-300 dark:border-slate-600 shadow-sm px-4 py-2 bg-white dark:bg-slate-700 text-base font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                            Cancel
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
