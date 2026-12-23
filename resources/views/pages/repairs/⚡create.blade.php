<?php

use App\Models\Repair;
use App\Models\Status;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Заявка на ремонт')] class extends Component {
    public string $workshop = '';
    public string $equipment = '';
    public string $inventory = '';
    public string $priority = Repair::PRIORITIES[0];
    public string $date = '';
    public string $description = '';

    protected function rules(): array
    {
        return [
            'workshop' => ['required', Rule::in(Repair::WORKSHOPS)],
            'equipment' => ['required', Rule::in(Repair::EQUIPMENT)],
            'inventory' => ['required', 'regex:/^\d{6}$/'],
            'priority' => ['required', Rule::in(Repair::PRIORITIES)],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function save(): void
    {
        $validated = $this->validate();

        $statusId = Status::where('title', Status::NEW)->firstOrFail()->id;

        auth()->user()->repairs()->create([
            ...$validated,
            'status_id' => $statusId,
        ]);

        session()->flash('success', 'Заявка подана. Статус заявки — «новая».');

        $this->redirectRoute('repairs.index', navigate: true);
    }
}; ?>

<div class="mx-auto max-w-2xl">
    <flux:heading size="xl" level="1">Заявка на ремонт</flux:heading>
    <flux:subheading class="mt-1">Опишите неисправность — главный механик примет заявку в работу.</flux:subheading>

    <form wire:submit="save" class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
        <flux:select wire:model="workshop" label="Цех" placeholder="Выберите цех" required>
            @foreach (\App\Models\Repair::WORKSHOPS as $item)
                <flux:select.option :value="$item">{{ $item }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model="equipment" label="Оборудование" placeholder="Выберите оборудование" required>
            @foreach (\App\Models\Repair::EQUIPMENT as $item)
                <flux:select.option :value="$item">{{ $item }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model="inventory" label="Инвентарный номер"
            description="6 цифр с таблички на оборудовании"
            inputmode="numeric" pattern="\d{6}" maxlength="6"
            placeholder="004512" required />

        <flux:input wire:model="date" label="Желаемая дата ремонта"
            type="date" :min="now()->toDateString()" required />

        <div class="sm:col-span-2">
            <flux:radio.group wire:model="priority" label="Приоритет">
                @foreach (\App\Models\Repair::PRIORITIES as $item)
                    <flux:radio :value="$item" :label="$item" />
                @endforeach
            </flux:radio.group>
        </div>

        <div class="sm:col-span-2">
            <flux:textarea wire:model="description" label="Описание неисправности"
                rows="4" placeholder="Опишите неисправность оборудования" required />
        </div>

        <div class="sm:col-span-2 flex flex-col gap-3 sm:flex-row-reverse sm:justify-start">
            <flux:button type="submit" variant="primary" class="w-full sm:w-auto">
                Подать заявку
            </flux:button>
            <flux:button variant="filled" :href="route('repairs.index')" wire:navigate class="w-full sm:w-auto">
                Отмена
            </flux:button>
        </div>
    </form>
</div>
