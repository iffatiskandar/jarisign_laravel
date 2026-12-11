<?php

use App\Models\User;

it('protects admin routes by role', function () {
    $this->get('/admin/glosses')->assertRedirect('/login');

    $this->actingAs(viewer())->get('/admin/glosses')->assertForbidden();
    $this->actingAs(admin())->get('/admin/glosses')->assertOk();
});

it('rejects a disabled account at login', function () {
    User::factory()->create([
        'email' => 'disabled@example.com',
        'password' => 'password',
        'is_enabled' => false,
    ]);

    $this->post('/login', [
        'email' => 'disabled@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs out a user disabled mid-session', function () {
    $user = viewer();
    $user->update(['is_enabled' => false]);

    $this->actingAs($user)
        ->get('/history')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('does not expose public registration', function () {
    $this->get('/register')->assertNotFound();
});
