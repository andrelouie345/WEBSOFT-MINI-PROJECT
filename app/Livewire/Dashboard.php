<?php

namespace App\Livewire;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\User;
use App\Services\WarningService;
use Livewire\Component;

class Dashboard extends Component
{
    public string $dateRange = '7days';
    public string $customStartDate = '';
    public string $customEndDate = '';
    public array $stats = [];
    public array $chartData = [];
    public array $storageWarning = [];
    public bool $showStorageWarning = false;
    public array $mostBorrowedBooks = [];
    public int $monthlyUserActivity = 0;

    public function mount()
    {
        $this->loadData();
    }

    public function updatedDateRange()
    {
        $this->loadData();
    }

    public function updatedCustomStartDate()
    {
        if ($this->dateRange === 'custom' && $this->customStartDate && $this->customEndDate) {
            $this->loadData();
        }
    }

    public function updatedCustomEndDate()
    {
        if ($this->dateRange === 'custom' && $this->customStartDate && $this->customEndDate) {
            $this->loadData();
        }
    }

    public function refresh()
    {
        $this->loadData();
        $this->dispatch('notify', message: 'Dashboard refreshed.');
    }

    private function getDateRange()
    {
        return match($this->dateRange) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            '7days' => [now()->subDays(7)->startOfDay(), now()->endOfDay()],
            '30days' => [now()->subDays(30)->startOfDay(), now()->endOfDay()],
            '90days' => [now()->subDays(90)->startOfDay(), now()->endOfDay()],
            'custom' => [
                $this->customStartDate ? \Carbon\Carbon::parse($this->customStartDate)->startOfDay() : now()->subDays(7)->startOfDay(),
                $this->customEndDate ? \Carbon\Carbon::parse($this->customEndDate)->endOfDay() : now()->endOfDay()
            ],
            default => [now()->subDays(7)->startOfDay(), now()->endOfDay()],
        };
    }

    private function loadData()
    {
        [$startDate, $endDate] = $this->getDateRange();
        $user = auth()->user();

        if ($user->isStudent()) {
            // Stats tailored for Student
            $this->stats = [
                'my_active_borrows' => Borrow::where('user_id', $user->id)->where('status', 'active')->count(),
                'my_overdue_books' => Borrow::where('user_id', $user->id)
                    ->where(fn($q) => $q->where('status', 'overdue')->orWhere(fn($sq) => $sq->where('status', 'active')->where('due_at', '<', now())))
                    ->count(),
                'my_pending_requests' => Borrow::where('user_id', $user->id)->where('status', 'pending')->count(),
                'my_fines' => Borrow::where('user_id', $user->id)->sum('penalty') ?? 0.00,
                'total_books' => Book::count(),
                'available_books' => Book::sum('available_copies') ?? 0,
            ];
        } else {
            // Stats for Admin / Librarian
            $this->stats = [
                'total_books' => Book::count(),
                'borrowed_books' => Borrow::whereIn('status', ['active', 'overdue'])->count(),
                'available_books' => Book::sum('available_copies'),
                'registered_members' => User::where('role', 'student')->count(),
                'overdue_books' => Borrow::where('status', 'overdue')
                    ->orWhere(fn($q) => $q->where('status', 'active')->where('due_at', '<', now()))
                    ->count(),
                'monthly_transactions' => Borrow::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
            ];
        }

        // Chart data
        $borrows = Borrow::whereBetween('borrowed_at', [$startDate, $endDate])
            ->selectRaw('DATE(borrowed_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $labels = [];
        $data = [];

        if ($this->dateRange === '7days' || $this->dateRange === 'today') {
            for ($i = 6; $i >= 0; $i--) {
                $date = now()->subDays($i)->format('Y-m-d');
                $labels[] = now()->subDays($i)->format('D');
                $data[] = $borrows->where('date', $date)->first()?->count ?? 0;
            }
        } else {
            foreach ($borrows as $borrow) {
                $labels[] = \Carbon\Carbon::parse($borrow->date)->format('M d');
                $data[] = $borrow->count;
            }
        }

        $this->chartData = [
            'labels' => $labels,
            'data' => $data,
        ];

        // Most borrowed books
        $this->mostBorrowedBooks = Book::withCount('borrows')
            ->orderBy('borrows_count', 'desc')
            ->take(5)
            ->get()
            ->map(fn($book) => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'image' => $book->image,
                'borrows_count' => $book->borrows_count,
            ])
            ->toArray();

        // Monthly user activity (unique active students this month)
        $this->monthlyUserActivity = \Spatie\Activitylog\Models\Activity::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->distinct('causer_id')
            ->count('causer_id');

        // Check storage warning
        $warningService = new WarningService();
        $this->storageWarning = $warningService->checkStorageCapacity();
        $this->showStorageWarning = $this->storageWarning['warning'] ?? false;
    }

    public function render()
    {
        return view('livewire.dashboard');
    }
}
