<?php

use Livewire\Volt\Component;

new class extends Component
{
    public array $notifications = [];

    protected $listeners = ['notify' => 'addNotification'];

    public function addNotification($message, $type = 'success')
    {
        $id = uniqid();
        $this->notifications[] = [
            'id' => $id,
            'message' => $message,
            'type' => $type,
        ];

        // Auto-remove after 3 seconds by dispatching a browser event or handling it in Alpine
        // But since this is Volt, Alpine is better for the timeout.
    }

    public function removeNotification($id)
    {
        $this->notifications = array_filter($this->notifications, fn($n) => $n['id'] !== $id);
    }
}; ?>

<div class="fixed bottom-4 right-4 z-50 flex flex-col space-y-2 pointer-events-none">
    @foreach($notifications as $notification)
        <div 
            x-data="{ show: true }"
            x-init="setTimeout(() => { show = false; setTimeout(() => $wire.removeNotification('{{ $notification['id'] }}'), 300) }, 3000)"
            x-show="show"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="pointer-events-auto flex items-center justify-between w-full max-w-sm p-4 rounded-lg shadow-lg border {{ $notification['type'] === 'error' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800' }}"
        >
            <div class="flex items-center space-x-3">
                @if($notification['type'] === 'error')
                    <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                @else
                    <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                @endif
                <p class="text-sm font-medium">{{ $notification['message'] }}</p>
            </div>
            <button @click="show = false" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endforeach
</div>
