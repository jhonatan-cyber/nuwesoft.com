<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_404_page_renders_with_brutalist_branding(): void
    {
        $response = $this->get('/esta-ruta-no-existe');

        $response->assertStatus(404);
        $response->assertSee(__('errors.404.title'));
        $response->assertSee(__('errors.404.message'));
        $response->assertSee(__('errors.home'));
        $response->assertSee(__('errors.contact'));
    }

    public function test_429_page_renders_when_the_throttle_limit_is_exceeded(): void
    {
        Route::middleware('throttle:2,1')->get('/error-test-throttled', fn () => 'ok');

        $this->get('/error-test-throttled');
        $this->get('/error-test-throttled');

        $response = $this->get('/error-test-throttled');

        $response->assertStatus(429);
        $response->assertSee(__('errors.429.title'));
        $response->assertSee(__('errors.429.message'));
    }

    public function test_500_page_renders_for_unhandled_exceptions(): void
    {
        config(['app.debug' => false]);

        Route::get('/error-test-boom', fn () => throw new \RuntimeException('boom'));

        $response = $this->get('/error-test-boom');

        $response->assertStatus(500);
        $response->assertSee(__('errors.500.title'));
        $response->assertSee(__('errors.500.message'));
    }
}
