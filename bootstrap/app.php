<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
 * Self-heal modules_statuses.json. If it is missing, empty or not valid JSON (e.g. a deploy
 * or upload cut it short), nwidart/laravel-modules crashes every request with
 * "FileActivator::readJson(): Return value must be of type array, null returned".
 * Rebuild it with every module in Modules/ enabled, keeping any valid existing entries.
 */
(function (string $basePath): void {
    $file = $basePath.'/modules_statuses.json';
    $raw = is_file($file) ? @file_get_contents($file) : false;
    $current = is_string($raw) ? json_decode($raw, true) : null;

    if (is_array($current) && $current !== []) {
        return;
    }

    $statuses = [];
    foreach (glob($basePath.'/Modules/*/module.json') ?: [] as $manifest) {
        $statuses[basename(dirname($manifest))] = true;
    }

    if ($statuses !== []) {
        @file_put_contents($file, json_encode($statuses, JSON_PRETTY_PRINT), LOCK_EX);
    }
})(dirname(__DIR__));

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'emergency-access.unlocked' => \Modules\EmergencyAccess\Http\Middleware\EnsureVaultUnlocked::class,
        ]);

        // Beneficiary tokens: view the parent's account read-only (see the middleware's docblock).
        $middleware->appendToGroup('api', \Modules\Auth\Http\Middleware\ActAsBeneficiaryParent::class);

        // Admin console: log out after 2 minutes idle or when the last admin tab is closed.
        $middleware->appendToGroup('web', \Modules\Admin\Http\Middleware\AdminSessionTimeout::class);

        $middleware->redirectGuestsTo('/admin/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API errors (validation, auth, 404...) are always JSON, even without an Accept header,
        // instead of redirecting to the website's home page.
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());

        // Request body exceeded PHP's post_max_size: return a clear JSON error instead of an empty 413.
        $exceptions->render(fn (\Illuminate\Http\Exceptions\PostTooLargeException $e, $request) => response()->json([
            'success' => false,
            'message' => 'The uploaded file is too large. Maximum allowed size is '.ini_get('post_max_size').'.',
            'errors' => null,
        ], 413));
    })->create();
