<?php

test('api docs page returns successful response with key sections', function () {
    $response = $this->get(route('api.docs'));

    $response
        ->assertOk()
        ->assertSee('API Documentation (v1)')
        ->assertSee('Quick Start')
        ->assertSee('/api/v1/states')
        ->assertSee('/api/v1/holidays')
        ->assertSee('/api/v1/holidays/check')
        ->assertSee('/api/v1/school-holidays')
        ->assertSee('/api/v1/school-holidays/check')
        ->assertSee('Supported regions')
        ->assertSee('Group A')
        ->assertSee('Group B')
        ->assertSee('Rate Limiting')
        ->assertSee('300 requests per minute')
        ->assertSee('VALIDATION_ERROR')
        ->assertSee('TOO_MANY_REQUESTS')
        ->assertSee('include_source')
        ->assertSee('Pesta Kaamatan')
        ->assertSee('No API key')
        ->assertSee('https://forms.gle/WnNu5rCFkHi9JiNbA')
        ->assertSee('The form is optional.')
        ->assertDontSee('X-API-Key')
        ->assertDontSee(route('login'));
});

test('api playground preselects valid endpoint from query string', function () {
    $this->get(route('api.playground', ['endpoint' => 'school-holidays']))
        ->assertOk()
        ->assertSee('/api/v1/school-holidays?year=2026')
        ->assertDontSee(route('login'));
});

test('home page links to the API user form', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('https://forms.gle/WnNu5rCFkHi9JiNbA')
        ->assertSee('Using the API? Tell us');
});
