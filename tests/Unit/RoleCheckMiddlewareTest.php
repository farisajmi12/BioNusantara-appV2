<?php

use App\Http\Middleware\RoleCheck;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

uses(Tests\TestCase::class);

test('TC-15a: RoleCheck redirects guest to login', function () {
    Auth::shouldReceive('check')->once()->andReturn(false);

    $middleware = new RoleCheck();
    $request = Request::create('/expert/verifikasi', 'GET');

    $response = $middleware->handle($request, fn () => new Response('OK', 200), 'expert');

    expect($response->getStatusCode())->toBe(302)
        ->and($response->headers->get('Location'))->toContain('/login');
});

test('TC-15b: RoleCheck redirects mismatched role to dashboard with error flash', function () {
    $user = new User(['role_id' => 3]);

    Auth::shouldReceive('check')->once()->andReturn(true);
    Auth::shouldReceive('user')->once()->andReturn($user);

    $middleware = new RoleCheck();
    $request = Request::create('/expert/verifikasi', 'GET');

    $response = $middleware->handle($request, fn () => new Response('OK', 200), 'expert');

    expect($response->getStatusCode())->toBe(302)
        ->and($response->headers->get('Location'))->toContain('/dashboard')
        ->and(session('error'))->toBe('Akses Ditolak! Anda tidak memiliki otoritas.');
});

test('TC-15c: RoleCheck allows matching role_id through to next handler', function () {
    $expert = new User(['role_id' => 2]);

    Auth::shouldReceive('check')->once()->andReturn(true);
    Auth::shouldReceive('user')->once()->andReturn($expert);

    $middleware = new RoleCheck();
    $request = Request::create('/expert/verifikasi', 'GET');

    $response = $middleware->handle($request, fn () => new Response('Allowed', 200), 'expert');

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->toBe('Allowed');
});
