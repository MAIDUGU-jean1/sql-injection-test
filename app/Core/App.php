<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\AuditMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\SecurityHeadersMiddleware;

/**
 * Application bootstrapper configuring environment, DB, session, views, and routes.
 */
final class App
{
    private Router $router;

    /** @var array<string, mixed> */
    private array $appConfig = [];
    /** @var array<string, mixed> */
    private array $securityConfig = [];

    public function __construct(private readonly string $rootPath)
    {
        Env::load($this->rootPath . '/.env');

        $this->appConfig = require $this->rootPath . '/config/app.php';
        $mainDbConfig = require $this->rootPath . '/config/database.php';
        $labDbConfig = require $this->rootPath . '/config/lab_database.php';
        $this->securityConfig = require $this->rootPath . '/config/security.php';

        date_default_timezone_set((string) ($this->appConfig['timezone'] ?? 'UTC'));

        Database::configure($mainDbConfig, $labDbConfig);
        View::configure((string) $this->appConfig['views_path']);
        View::share('appName', (string) ($this->appConfig['name'] ?? 'MarketX'));
        View::share('appEnv', (string) ($this->securityConfig['app_env'] ?? 'development'));
        View::share('labEnabled', (bool) ($this->securityConfig['lab_enabled'] ?? false));
        View::share('currentUser', null);

        Session::start((array) ($this->securityConfig['session'] ?? []));

        $this->router = new Router();
        $this->router->addGlobalMiddleware(new SecurityHeadersMiddleware($this->securityConfig));
        $this->router->addGlobalMiddleware(new AuditMiddleware());
        $this->router->addGlobalMiddleware(new CsrfMiddleware());

        $this->loadRoutes();
    }

    public function getRouter(): Router
    {
        return $this->router;
    }

    public function run(?Request $request = null): Response
    {
        $req = $request ?? Request::capture();
        try {
            return $this->router->dispatch($req);
        } catch (\Throwable $e) {
            $this->logException($e, $req);
            $debug = (bool) ($this->appConfig['debug'] ?? false);
            return Response::view('errors/500', [
                'title' => 'Application Error',
                'debug' => $debug,
                'errorMessage' => $debug ? $e->getMessage() : 'An unexpected internal error occurred.',
                'errorTrace' => $debug ? $e->getTraceAsString() : '',
            ], 'public', 500);
        }
    }

    private function loadRoutes(): void
    {
        $router = $this->router;
        $routeFiles = ['web.php', 'dashboard.php', 'admin.php', 'forensics.php', 'lab.php'];
        foreach ($routeFiles as $file) {
            $path = $this->rootPath . '/routes/' . $file;
            if (is_file($path)) {
                require $path;
            }
        }
    }

    private function logException(\Throwable $e, Request $req): void
    {
        $logDir = $this->rootPath . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        $line = sprintf(
            "[%s] %s %s — %s in %s:%d\n",
            gmdate('Y-m-d H:i:s'),
            $req->method(),
            $req->path(),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        @file_put_contents($logDir . '/app_error.log', $line, FILE_APPEND | LOCK_EX);
    }
}
