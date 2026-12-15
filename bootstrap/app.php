<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->alias([
            'manajemen' => \App\Http\Middleware\ManajemenOnly::class,
            'bukan-manajemen' => \App\Http\Middleware\BukanManajemen::class,
        ]);

        $middleware->trustProxies(
            '*',
            headers: Illuminate\Http\Request::HEADER_X_FORWARDED_FOR
                | Illuminate\Http\Request::HEADER_X_FORWARDED_HOST
                | Illuminate\Http\Request::HEADER_X_FORWARDED_PORT
                | Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
                | Illuminate\Http\Request::HEADER_X_FORWARDED_AWS_ELB
        );
        
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
