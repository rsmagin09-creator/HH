<?php

// Фича A1 — вход и выход организатора

test('A1 страница login открывается', function () {
    $this->get('/login')->assertOk()->assertSee('Please sign in')->assertSee('Sign in');
});

test('A1 главная страница перенаправляет на login', function () {
    $this->get('/')->assertRedirect('/login');
});

test('A1a успешный вход: переход в Manage events, видны имя и Sign out', function () {
    $this->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'demopass1'])
        ->assertRedirect(route('events.index'));

    $this->assertAuthenticated();

    $this->get(route('events.index'))
        ->assertOk()
        ->assertSee('Organizerdemo1')
        ->assertSee('Sign out')
        ->assertSee('Manage Events');
});

test('A1a второй организатор тоже может войти', function () {
    $this->post('/login', ['email' => 'demo2@worldskills.org', 'password' => 'demopass2'])
        ->assertRedirect(route('events.index'));
    $this->assertAuthenticated();
});

test('A1b неверный пароль — остаёмся на login с сообщением', function () {
    $this->from('/login')
        ->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'wrong'])
        ->assertRedirect('/login')
        ->assertSessionHas('error', 'Email or password not correct');

    $this->assertGuest();
    $this->get('/login')->assertSee('Email or password not correct');
});

test('A1b неверный email', function () {
    $this->from('/login')
        ->post('/login', ['email' => 'nobody@worldskills.org', 'password' => 'demopass1'])
        ->assertRedirect('/login')
        ->assertSessionHas('error', 'Email or password not correct');
    $this->assertGuest();
});

test('A1b данные участника вместо организатора не подходят', function () {
    $this->from('/login')
        ->post('/login', ['email' => 'h@test.com', 'password' => '35DGZX'])
        ->assertRedirect('/login')
        ->assertSessionHas('error', 'Email or password not correct');
    $this->assertGuest();
});

test('A1b пустые поля', function () {
    $this->from('/login')->post('/login', ['email' => '', 'password' => ''])
        ->assertRedirect('/login')
        ->assertSessionHas('error');
    $this->assertGuest();
});

test('A1c выход: редирект на login, пользователь разлогинен', function () {
    $this->loginAs(1)->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('A1c после выхода админка недоступна (кнопка Назад)', function () {
    $this->loginAs(1)->post('/logout');

    $this->get(route('events.index'))->assertRedirect(route('login'));
    $this->get(route('events.show', 1))->assertRedirect(route('login'));
});

test('A1c страницы админки не кэшируются браузером', function () {
    $response = $this->loginAs(1)->get(route('events.index'));

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('гость не может открыть админку', function () {
    $this->get(route('events.index'))->assertRedirect(route('login'));
    $this->get(route('events.create'))->assertRedirect(route('login'));
});
