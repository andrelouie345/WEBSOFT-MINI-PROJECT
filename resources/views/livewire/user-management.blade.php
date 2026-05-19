<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public ?string $search = '';
    public ?string $roleFilter = '';
    
    public $isModalOpen = false;
    public ?User $editingUser = null;
    public bool $showLoginHistory = false;
    public ?User $selectedUser = null;
    
    public ?string $name = '';
    public ?string $email = '';
    public ?string $role = 'student';
    public ?string $status = 'active';
    public ?string $password = '';

    public function updatingSearch() { $this->resetPage(); }
    public function updatingRoleFilter() { $this->resetPage(); }

    public function openModal(?User $user = null)
    {
        $this->resetValidation();
        
        if ($user && $user->exists) {
            $this->editingUser = $user;
            $this->name = $user->name;
            $this->email = $user->email;
            $this->role = $user->role;
            $this->status = $user->status;
        } else {
            $this->editingUser = null;
            $this->name = '';
            $this->email = '';
            $this->role = 'student';
            $this->status = 'active';
            $this->password = '';
        }
        
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->editingUser = null;
    }

    public function save()
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . ($this->editingUser?->id ?? 'NULL'),
            'role' => 'required|in:admin,librarian,student',
            'status' => 'required|in:active,inactive,suspended',
        ];

        if (!$this->editingUser) {
            $rules['password'] = 'required|string|min:8';
        }

        $validated = $this->validate($rules);

        if ($this->password) {
            $validated['password'] = Hash::make($this->password);
        } else {
            unset($validated['password']);
        }

        if ($this->editingUser) {
            // Prevent admin from changing their own role/status accidentally
            if ($this->editingUser->id === auth()->id() && ($this->role !== 'admin' || $this->status !== 'active')) {
                $this->addError('role', 'You cannot change your own role or status.');
                return;
            }
            $this->editingUser->update($validated);
            activity()->performedOn($this->editingUser)->causedBy(auth()->user())->log('updated user profile');
            $this->dispatch('notify', message: 'User updated successfully.');
        } else {
            $user = User::create($validated);
            activity()->performedOn($user)->causedBy(auth()->user())->log('created new user');
            $this->dispatch('notify', message: 'User created successfully.');
        }

        $this->closeModal();
    }

    public function deleteUser(User $user)
    {
        if ($user->id === auth()->id()) {
            $this->dispatch('notify', message: 'You cannot delete yourself.', type: 'error');
            return;
        }
        
        if ($user->borrows()->where('status', '!=', 'returned')->count() > 0) {
            $this->dispatch('notify', message: 'Cannot delete user with active borrows.', type: 'error');
            return;
        }

        activity()->performedOn($user)->causedBy(auth()->user())->log('deleted user');
        $user->delete();
        $this->dispatch('notify', message: 'User deleted successfully.');
    }

    public function restoreUser(User $user)
    {
        $user->restore();
        activity()->performedOn($user)->causedBy(auth()->user())->log('restored user');
        $this->dispatch('notify', message: 'User restored successfully.');
    }

    public function forceDeleteUser(User $user)
    {
        if ($user->id === auth()->id()) {
            $this->dispatch('notify', message: 'You cannot permanently delete yourself.', type: 'error');
            return;
        }

        activity()->performedOn($user)->causedBy(auth()->user())->log('permanently deleted user');
        $user->forceDelete();
        $this->dispatch('notify', message: 'User permanently deleted.');
    }

    public function impersonate(User $user)
    {
        if ($user->id === auth()->id()) return;
        if ($user->isAdmin()) {
            $this->dispatch('notify', message: 'Cannot impersonate another admin.', type: 'error');
            return;
        }

        activity()->performedOn($user)->causedBy(auth()->user())->log('impersonated user');
        
        session()->put('impersonator_id', auth()->id());
        Auth::login($user);
        $this->dispatch('notify', message: 'Now impersonating ' . $user->name);
        $this->redirect(route('dashboard'), navigate: true);
    }

    public function forceLogout(User $user)
    {
        if ($user->id === auth()->id()) {
            $this->dispatch('notify', message: 'You cannot force logout yourself.', type: 'error');
            return;
        }

        // Delete all sessions for this user
        \DB::table('sessions')
            ->where('user_id', $user->id)
            ->delete();

        activity()->performedOn($user)->causedBy(auth()->user())->log('forced logout user');
        
        $this->dispatch('notify', message: 'User logged out from all devices.');
    }

    public function viewLoginHistory(User $user)
    {
        $this->selectedUser = $user;
        $this->showLoginHistory = true;
    }

    public function closeLoginHistory()
    {
        $this->showLoginHistory = false;
        $this->selectedUser = null;
    }

    public function with(): array
    {
        return [
            'users' => User::query()
                ->when($this->search, function ($query) {
                    $query->where('name', 'like', '%' . $this->search . '%')
                          ->orWhere('email', 'like', '%' . $this->search . '%');
                })
                ->when($this->roleFilter, function ($query) {
                    $query->where('role', $this->roleFilter);
                })
                ->orderBy('name', 'asc')
                ->paginate(10)
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold font-outfit text-slate-800 dark:text-white">User Management</h2>
        <button wire:click="openModal" class="btn-primary flex items-center space-x-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
            <span>Add User</span>
        </button>
    </div>

    <!-- Controls -->
    <div class="card-premium p-4 flex flex-col sm:flex-row gap-4 items-center">
        <div class="relative w-full sm:w-80">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-10 pr-3 py-2 border border-slate-200 dark:border-slate-700 rounded-lg leading-5 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 sm:text-sm transition duration-150 ease-in-out" placeholder="Search users...">
        </div>
        
        <select wire:model.live="roleFilter" class="block w-full sm:w-48 pl-3 pr-10 py-2 text-base border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-indigo-500 sm:text-sm rounded-lg bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100">
            <option value="">All Roles</option>
            <option value="admin">Admin</option>
            <option value="librarian">Librarian</option>
            <option value="student">Student</option>
        </select>
    </div>

    <!-- Table -->
    <div class="card-premium overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">User</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Role</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Joined</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        @if($user->avatar)
                                            <img class="h-10 w-10 rounded-full object-cover" src="{{ asset('storage/' . $user->avatar) }}" alt="">
                                        @else
                                            <div class="h-10 w-10 rounded-full bg-indigo-100 dark:bg-indigo-900 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold">
                                                {{ substr($user->name, 0, 1) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-slate-900 dark:text-white">{{ $user->name }}</div>
                                        <div class="text-sm text-slate-500 dark:text-slate-400">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-slate-100 dark:bg-slate-700 text-slate-800 dark:text-slate-300 capitalize">
                                    {{ $user->role }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($user->status === 'active')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400">Active</span>
                                @elseif($user->status === 'inactive')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-400">Inactive</span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-400">Suspended</span>
                                @endif
                                
                                @if($user->locked_until && \Carbon\Carbon::parse($user->locked_until)->isFuture())
                                    <div class="text-xs text-rose-500 mt-1 flex items-center">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        Locked
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                {{ $user->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2 flex justify-end items-center">
                                @if($user->id !== auth()->id() && !$user->isAdmin())
                                    <button wire:click="impersonate({{ $user->id }})" class="text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200" title="Impersonate">
                                        <svg class="w-5 h-5 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                @endif
                                <button wire:click="viewLoginHistory({{ $user->id }})" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-900 dark:hover:text-emerald-300" title="Login History">
                                    <svg class="w-5 h-5 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </button>
                                @if($user->id !== auth()->id())
                                    <button wire:click="forceLogout({{ $user->id }})" wire:confirm="Force logout this user from all devices?" class="text-amber-600 dark:text-amber-400 hover:text-amber-900 dark:hover:text-amber-300" title="Force Logout">
                                        <svg class="w-5 h-5 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    </button>
                                @endif
                                <button wire:click="openModal({{ $user->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Edit</button>
                                @if($user->id !== auth()->id())
                                    <button wire:click="deleteUser({{ $user->id }})" wire:confirm="Delete this user?" class="text-rose-600 dark:text-rose-400 hover:text-rose-900 dark:hover:text-rose-300">Delete</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                                <h3 class="mt-2 text-sm font-medium text-slate-900 dark:text-white">No users found</h3>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700">
            {{ $users->links() }}
        </div>
    </div>

    <!-- Modal -->
    @if ($isModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" wire:click="closeModal"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200 dark:border-slate-700">
                <form wire:submit="save">
                    <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <h3 class="text-lg leading-6 font-medium font-outfit text-slate-900 dark:text-white mb-4" id="modal-title">{{ $editingUser ? 'Edit User' : 'Add User' }}</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Name <span class="text-rose-500">*</span></label>
                                <input type="text" wire:model="name" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 sm:text-sm">
                                @error('name') <span class="text-xs text-rose-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email <span class="text-rose-500">*</span></label>
                                <input type="email" wire:model="email" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 sm:text-sm">
                                @error('email') <span class="text-xs text-rose-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Role <span class="text-rose-500">*</span></label>
                                    <select wire:model="role" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 sm:text-sm">
                                        <option value="student">Student</option>
                                        <option value="librarian">Librarian</option>
                                        <option value="admin">Admin</option>
                                    </select>
                                    @error('role') <span class="text-xs text-rose-500 mt-1">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Status <span class="text-rose-500">*</span></label>
                                    <select wire:model="status" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 sm:text-sm">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="suspended">Suspended</option>
                                    </select>
                                    @error('status') <span class="text-xs text-rose-500 mt-1">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Password {{ $editingUser ? '(Leave blank to keep current)' : '*' }}</label>
                                <input type="password" wire:model="password" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 sm:text-sm">
                                @error('password') <span class="text-xs text-rose-500 mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-50 dark:bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200 dark:border-slate-700">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Save User</button>
                        <button type="button" wire:click="closeModal" class="mt-3 w-full inline-flex justify-center rounded-lg border border-slate-300 dark:border-slate-600 shadow-sm px-4 py-2 bg-white dark:bg-slate-700 text-base font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-600 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Login History Modal -->
    @if ($showLoginHistory && $selectedUser)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900 bg-opacity-75 transition-opacity" aria-hidden="true" wire:click="closeLoginHistory"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200 dark:border-slate-700">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium font-outfit text-slate-900 dark:text-white mb-4" id="modal-title">
                        Login History - {{ $selectedUser->name }}
                    </h3>
                    <div class="space-y-4">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                                <thead class="bg-slate-50 dark:bg-slate-800/50">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">IP Address</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">User Agent</th>
                                        <th class="px-3 py-2 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase">Last Activity</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                                    @php
                                        $sessions = \DB::table('sessions')
                                            ->where('user_id', $selectedUser->id)
                                            ->orderBy('last_activity', 'desc')
                                            ->limit(10)
                                            ->get();
                                    @endphp
                                    @forelse($sessions as $session)
                                        <tr>
                                            <td class="px-3 py-2 text-sm text-slate-900 dark:text-slate-200 font-mono">{{ $session->ip_address ?? 'Unknown' }}</td>
                                            <td class="px-3 py-2 text-sm text-slate-500 dark:text-slate-400 truncate max-w-xs">{{ $session->user_agent ?? 'Unknown' }}</td>
                                            <td class="px-3 py-2 text-sm text-slate-500 dark:text-slate-400">{{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-3 py-4 text-center text-sm text-slate-500 dark:text-slate-400">
                                                No active sessions found
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <p class="text-xs text-slate-500">Showing last 10 active sessions</p>
                    </div>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200 dark:border-slate-700">
                    <button type="button" wire:click="closeLoginHistory" class="w-full inline-flex justify-center rounded-lg border border-slate-300 dark:border-slate-600 shadow-sm px-4 py-2 bg-white dark:bg-slate-700 text-base font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
