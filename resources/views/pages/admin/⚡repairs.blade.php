<?php

use App\Models\Repair;
use App\Models\Status;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Все заявки')] class extends Component {
    /** @var array<int, int> выбранный статус по id заявки */
    public array $statusIds = [];

    /** @var array<int, string> комментарий механика по id заявки */
    public array $comments = [];

    public function mount(): void
    {
        foreach (Repair::all() as $repair) {
            $this->statusIds[$repair->id] = $repair->status_id;
            $this->comments[$repair->id] = (string) $repair->comment;
        }
    }

    public function with(): array
    {
        return [
            'repairs' => Repair::with(['user', 'status'])->latest()->get(),
            'statuses' => Status::orderBy('id')->get(),
        ];
    }

    public function save(int $repairId): void
    {
        // Запросы Livewire идут на /livewire/update, поэтому права проверяем и здесь
        abort_unless(auth()->user()?->isAdmin(), 403);

        $repair = Repair::findOrFail($repairId);
        $status = Status::findOrFail($this->statusIds[$repairId] ?? 0);

        $rejected = $status->title === Status::REJECTED;

        $this->validate(
            ["comments.$repairId" => [$rejected ? 'required' : 'nullable', 'string', 'max:500']],
            ["comments.$repairId.required" => 'Укажите причину отклонения заявки.'],
        );

        $repair->update([
            'status_id' => $status->id,
            'comment' => trim($this->comments[$repairId] ?? '') ?: null,
        ]);

        \Flux\Flux::toast(variant: 'success', text: 'Заявка №'.$repair->id.' сохранена');
    }
}; ?>

<div class="mx-auto max-w-4xl space-y-6">
    <flux:heading size="xl" level="1">Все заявки на ремонт</flux:heading>

    @if ($repairs->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
            <flux:text>Заявок на ремонт пока нет.</flux:text>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($repairs as $repair)
                <x-repair-card :repair="$repair" wire:key="repair-{{ $repair->id }}">
                    <dt class="text-zinc-500">Сотрудник</dt>
                    <dd class="break-words">{{ $repair->user->fullName() }}</dd>

                    <dt class="text-zinc-500">Телефон</dt>
                    <dd>
                        <flux:link href="tel:{{ $repair->user->tel }}">{{ $repair->user->tel }}</flux:link>
                    </dd>

                    <dt class="text-zinc-500">Email</dt>
                    <dd class="break-all">
                        <flux:link href="mailto:{{ $repair->user->email }}">{{ $repair->user->email }}</flux:link>
                    </dd>

                    <x-slot:actions>
                        <form wire:submit="save({{ $repair->id }})" class="mt-4 grid gap-3 border-t border-zinc-200 pt-4 sm:grid-cols-[12rem_1fr_auto] sm:items-start dark:border-zinc-700">
                            <flux:select wire:model="statusIds.{{ $repair->id }}" size="sm" aria-label="Статус заявки №{{ $repair->id }}">
                                @foreach ($statuses as $status)
                                    <flux:select.option :value="$status->id">{{ $status->title }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:input wire:model="comments.{{ $repair->id }}" size="sm" aria-label="Комментарий к заявке №{{ $repair->id }}"
                                placeholder="Комментарий (обязателен при отклонении)" />
                            <flux:button type="submit" size="sm" variant="primary">Сохранить</flux:button>
                            <flux:error name="comments.{{ $repair->id }}" class="sm:col-span-3" />
                        </form>
                    </x-slot:actions>
                </x-repair-card>
            @endforeach
        </div>
    @endif
</div>
