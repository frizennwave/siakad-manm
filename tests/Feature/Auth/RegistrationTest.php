<?php

test('new users can register', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response
        ->assertCreated()
        ->assertJsonStructure(['message', 'access_token', 'token_type', 'user']);

    expect(App\Models\User::where('email', 'test@example.com')->first()->hasRole('student'))->toBeTrue();
});
