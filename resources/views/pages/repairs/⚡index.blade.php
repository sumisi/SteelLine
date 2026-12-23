<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Мои заявки')] class extends Component {
    public function with(): array
    {
        return [
            'repairs' => auth()->user()
                ->repairs()
                ->with('status')
                ->latest()
                ->get(),
        ];
    }
}; ?>

<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Мои заявки</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('repairs.create')" wire:navigate>
            Подать заявку
        </flux:button>
    </div>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle" :heading="session('success')" />
    @endif

    @if ($repairs->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
            <flux:text>У вас пока нет заявок на ремонт. Нажмите «Подать заявку», чтобы создать первую.</flux:text>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($repairs as $repair)
                <x-repair-card :repair="$repair" />
            @endforeach
        </div>
    @endif
</div>
