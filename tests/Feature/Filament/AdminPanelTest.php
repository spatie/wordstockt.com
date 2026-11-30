<?php

use App\Domain\Support\Models\Dictionary;
use App\Domain\User\Models\User;
use App\Filament\Resources\Dictionaries\Pages\ListDictionaries;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('renders admin pages for administrators', function (string $path): void {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get($path)
        ->assertOk();
})->with(['/admin', '/admin/users', '/admin/users/create', '/admin/games', '/admin/dictionaries']);

it('redirects guests to the admin login', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk();
});

it('rejects non-administrators from admin pages', function (string $path): void {
    $this->actingAs(User::factory()->create(['is_admin' => false]))
        ->get($path)
        ->assertForbidden();
})->with(['/admin', '/admin/users', '/admin/dictionaries']);

it('searches the users table through Livewire', function (): void {
    $admin = User::factory()->create(['is_admin' => true, 'username' => 'administrator']);
    $user = User::factory()->create(['username' => 'wordplayer']);

    $this->actingAs($admin);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$admin, $user])
        ->searchTable('wordplayer')
        ->assertCanSeeTableRecords([$user])
        ->assertCanNotSeeTableRecords([$admin]);
});

it('validates and saves the user form through Livewire', function (): void {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create();

    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $user->ulid])
        ->fillForm(['username' => '', 'email' => 'invalid'])
        ->call('save')
        ->assertHasFormErrors(['username' => 'required', 'email' => 'email'])
        ->fillForm(['username' => 'updatedplayer', 'email' => 'updated@example.com'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh())
        ->username->toBe('updatedplayer')
        ->email->toBe('updated@example.com');
});

it('confirms dictionary moderation actions through Livewire', function (): void {
    $dictionary = Dictionary::create([
        'word' => 'WORD',
        'language' => 'en',
        'is_valid' => true,
        'requested_to_mark_as_invalid_at' => now(),
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]));

    Livewire::test(ListDictionaries::class)
        ->mountAction(TestAction::make('dismiss')->table($dictionary))
        ->assertActionMounted(TestAction::make('dismiss')->table($dictionary))
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($dictionary->fresh())
        ->is_valid->toBeTrue()
        ->requested_to_mark_as_invalid_at->toBeNull();

    Livewire::test(ListDictionaries::class)
        ->mountAction(TestAction::make('invalidate')->table($dictionary))
        ->assertActionMounted(TestAction::make('invalidate')->table($dictionary))
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($dictionary->fresh()->is_valid)->toBeFalse();
});
