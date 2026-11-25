<?php
return Illuminate\Foundation\Application::configure(basePath: dirname(__DIR__))->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php')->withMiddleware(function(Illuminate\Foundation\Configuration\Middleware $middleware) {})->withExceptions(function(Illuminate\Foundation\Configuration\Exceptions $exceptions) {})->create();
