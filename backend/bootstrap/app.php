<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
 ->withRouting(api: [__DIR__.'/../routes/api.php',__DIR__.'/../routes/activation.php',__DIR__.'/../routes/exports.php'],commands: __DIR__.'/../routes/console.php',health:'/up')
 ->withMiddleware(function(Middleware $middleware){
    $middleware->alias(['role' => \App\Http\Middleware\Role::class]);

    if (env('RAILWAY_PUBLIC_DOMAIN')) {
        $middleware->trustProxies(at: '*', headers: Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO);
    }

     // Check the previous activity before Sanctum refreshes last_used_at.
     $middleware->prependToPriorityList(
         \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
         \App\Http\Middleware\TokenActivity::class
     );
 })
 ->withExceptions(function(Exceptions $exceptions){$exceptions->shouldRenderJsonWhen(fn($request,$e)=>$request->is('api/*')||$request->expectsJson());})
 ->create();
