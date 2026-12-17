<?php

use App\Http\Middleware\RoleCheck;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Unit test otorisasi: middleware RoleCheck (tanpa database)
|--------------------------------------------------------------------------
| Membuktikan pemetaan nama role -> role_id dan keputusan akses dihitung
| dengan benar, tanpa perlu menyentuh database.
*/

test('tamu yang belum login selalu diarahkan ke halaman login', function () {
    Auth::shouldReceive('check')->once()->andReturn(false);

    $response = (new RoleCheck)->handle(
        Request::create('/admin/users'),
        fn () => response('lolos'),
        'admin'
    );

    expect($response->getTargetUrl())->toEndWith('/login');
});

test('user dengan role yang diminta boleh melanjutkan request', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn(new User(['role_id' => 1]));

    $response = (new RoleCheck)->handle(
        Request::create('/admin/users'),
        fn () => response('lolos'),
        'admin'
    );

    expect($response->getContent())->toBe('lolos');
});

test('user dengan role berbeda ditolak dan dilempar ke dashboard', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn(new User(['role_id' => 3]));

    $response = (new RoleCheck)->handle(
        Request::create('/admin/users'),
        fn () => response('lolos'),
        'admin'
    );

    expect($response->getTargetUrl())->toEndWith('/dashboard');
});

test('middleware menerima lebih dari satu role sekaligus', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn(new User(['role_id' => 2]));

    $response = (new RoleCheck)->handle(
        Request::create('/verifikasi'),
        fn () => response('lolos'),
        'admin',
        'expert'
    );

    expect($response->getContent())->toBe('lolos');
});

test('nama role yang tidak dikenal tidak pernah membuka akses', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn(new User(['role_id' => 1]));

    $response = (new RoleCheck)->handle(
        Request::create('/rahasia'),
        fn () => response('lolos'),
        'superadmin'
    );

    expect($response->getTargetUrl())->toEndWith('/dashboard');
});
