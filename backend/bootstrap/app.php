<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
 ->withRouting(api: [__DIR__.'/../routes/api.php',__DIR__.'/../routes/activation.php',__DIR__.'/../routes/exports.php'],commands: __DIR__.'/../routes/console.php',health:'/up')
 ->withMiddleware(function(Middleware $middleware){})
 ->withExceptions(function(Exceptions $exceptions){$exceptions->shouldRenderJsonWhen(fn($request,$e)=>$request->is('api/*')||$request->expectsJson());})
 ->create();
