<?php

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertSee('brand-theme app-shell')
        ->assertSee('Free Malaysia Public Holiday API')
        ->assertSee('A free, high-integrity public holiday API for Malaysia')
        ->assertDontSee(route('login'));
});

test('public pages do not show a login button but login route is accessible', function () {
    foreach ([route('home'), route('api.docs'), route('api.playground'), route('holidays.calendar')] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertDontSee(route('login'));
    }

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('brand-theme min-h-screen')
        ->assertSee('from-brand-navy via-brand-navy to-brand-red/80');
});
