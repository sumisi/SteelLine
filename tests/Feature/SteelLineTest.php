<?php

use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('login', 'administrator')->first();
    $this->user = User::factory()->create(['login' => 'ivan']);
});

function makeRepair(User $user, array $attributes = []): Repair
{
    return $user->repairs()->create([
        'workshop' => Repair::WORKSHOPS[0],
        'equipment' => Repair::EQUIPMENT[0],
        'inventory' => '004512',
        'priority' => Repair::PRIORITIES[0],
        'date' => now()->addDay(),
        'description' => 'Течь в системе охлаждения',
        'status_id' => Status::where('title', Status::NEW)->value('id'),
        ...$attributes,
    ]);
}

test('статусы соответствуют ТЗ', function () {
    expect(Status::orderBy('id')->pluck('title')->all())
        ->toBe(Status::TITLES);
});

test('главная ведёт на вход, страницы входа и регистрации открываются', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/login')->assertOk()->assertSee('Вход в SteelLine');
    $this->get('/register')->assertOk()->assertSee('Регистрация в SteelLine');
});

test('регистрация: роль не подменить, сотрудник попадает в «Мои заявки»', function () {
    $response = $this->post('/register', [
        'lastname' => 'Иванов',
        'firstname' => 'Иван',
        'middlename' => 'Иванович',
        'tel' => '+7 900 123-45-67',
        'email' => 'ivanov@example.com',
        'login' => 'ivanov',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect('/dashboard');

    $registered = User::where('login', 'ivanov')->first();
    expect($registered)->not->toBeNull();
    expect($registered->role)->toBe('user');
    expect($registered->isAdmin())->toBeFalse();

    $this->get('/dashboard')->assertRedirect(route('repairs.index'));
    $this->get('/repairs')->assertOk()->assertSee('Мои заявки');
});

test('регистрация: повторные login и email отклоняются', function () {
    $response = $this->post('/register', [
        'lastname' => 'Петров',
        'firstname' => 'Пётр',
        'middlename' => null,
        'tel' => '+7 900 111-22-33',
        'email' => $this->user->email,
        'login' => $this->user->login,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors(['login', 'email']);
    $this->assertGuest();
});

test('вход: неверный пароль — сообщение на русском; administrator попадает в панель механика', function () {
    $this->post('/login', [
        'login' => 'administrator',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors([
        'login' => 'Неверный логин или пароль.',
    ]);

    $this->assertGuest();

    $this->post('/login', [
        'login' => 'administrator',
        'password' => 'administrator',
    ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($this->admin);
    $this->get('/dashboard')->assertRedirect(route('admin.repairs'));
    $this->get('/admin/repairs')->assertOk()->assertSee('Все заявки на ремонт');
});

test('разграничение доступа', function () {
    $this->get('/repairs')->assertRedirect('/login');
    $this->get('/admin/repairs')->assertRedirect('/login');
    $this->actingAs($this->user)->get('/admin/repairs')->assertForbidden();
    $this->actingAs($this->admin)->get('/repairs')->assertForbidden();
    $this->actingAs($this->admin)->get('/repairs/create')->assertForbidden();
});

test('создание заявки: проверка данных и статус «новая»', function () {
    Livewire::actingAs($this->user)
        ->test('pages::repairs.create')
        ->assertSet('priority', Repair::PRIORITIES[0])
        ->set('workshop', '')
        ->set('equipment', '')
        ->set('inventory', '12ab')
        ->set('date', now()->subDay()->toDateString())
        ->set('description', 'сломалось')
        ->call('save')
        ->assertHasErrors(['workshop', 'equipment', 'inventory', 'date', 'description']);

    expect(Repair::count())->toBe(0);

    Livewire::actingAs($this->user)
        ->test('pages::repairs.create')
        ->set('workshop', Repair::WORKSHOPS[2])
        ->set('equipment', Repair::EQUIPMENT[2])
        ->set('inventory', '004512')
        ->set('priority', 'аварийный')
        ->set('date', now()->addDays(2)->toDateString())
        ->set('description', 'Заклинило рабочий валок клети №3, стан остановлен')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('repairs.index'));

    $repair = Repair::with('status')->first();
    expect($repair)->not->toBeNull();
    expect($repair->user_id)->toBe($this->user->id);
    expect($repair->inventory)->toBe('004512');
    expect($repair->priority)->toBe('аварийный');
    expect($repair->status->title)->toBe(Status::NEW);
});

test('сотрудник видит только свои заявки', function () {
    $otherUser = User::factory()->create(['login' => 'petr']);

    makeRepair($this->user, [
        'inventory' => '004512',
        'description' => 'Своя неисправность оборудования',
    ]);
    makeRepair($otherUser, [
        'inventory' => '998877',
        'description' => 'Чужая неисправность оборудования',
    ]);

    $this->actingAs($this->user)
        ->get('/repairs')
        ->assertOk()
        ->assertSee('004512')
        ->assertSee('Своя неисправность оборудования')
        ->assertDontSee('998877')
        ->assertDontSee('Чужая неисправность оборудования');
});

test('администратор видит данные сотрудника и меняет статус', function () {
    $repair = makeRepair($this->user);
    $inWork = Status::where('title', 'в работе')->value('id');

    $this->actingAs($this->admin)
        ->get('/admin/repairs')
        ->assertOk()
        ->assertSee($this->user->fullName())
        ->assertSee($this->user->tel)
        ->assertSee($this->user->email);

    Livewire::actingAs($this->admin)
        ->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $inWork)
        ->set("comments.{$repair->id}", 'Бригада №2 выехала')
        ->call('save', $repair->id)
        ->assertHasNoErrors();

    $repair->refresh();
    expect($repair->status->title)->toBe('в работе');
    expect($repair->comment)->toBe('Бригада №2 выехала');
});

test('отклонить заявку можно только с причиной, сотрудник её видит', function () {
    $repair = makeRepair($this->user);
    $rejected = Status::where('title', Status::REJECTED)->value('id');

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $rejected)->call('save', $repair->id)
        ->assertHasErrors("comments.{$repair->id}");
    expect($repair->fresh()->status->title)->toBe('новая');

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $rejected)->set("comments.{$repair->id}", 'Оборудование списано')
        ->call('save', $repair->id)->assertHasNoErrors();
    expect($repair->fresh()->status->title)->toBe('отклонена');

    $this->actingAs($this->user)->get('/repairs')
        ->assertSee(['отклонена', 'Комментарий механика', 'Оборудование списано']);
});

test('сотрудник не может вызвать сохранение статуса', function () {
    $repair = makeRepair($this->user);
    $done = Status::where('title', 'выполнена')->value('id');

    Livewire::actingAs($this->user)
        ->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $done)
        ->call('save', $repair->id)
        ->assertForbidden();

    expect($repair->fresh()->status->title)->toBe(Status::NEW);
});

test('профиль открывается и сохраняет ФИО', function () {
    $this->actingAs($this->user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Настройки');

    Livewire::actingAs($this->user)
        ->test('pages::settings.profile')
        ->set('lastname', 'Смирнов')
        ->set('firstname', 'Алексей')
        ->set('middlename', 'Сергеевич')
        ->set('tel', '+7 900 555-44-33')
        ->set('email', 'smirnov@example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->fullName())->toBe('Смирнов Алексей Сергеевич');
    expect($this->user->initials())->toBe('СА');
    expect($this->user->tel)->toBe('+7 900 555-44-33');
    expect($this->user->email)->toBe('smirnov@example.com');
});
