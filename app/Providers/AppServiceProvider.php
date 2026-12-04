<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\RbacService;
use App\Support\SqlDatabase;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view): void {
            $data = $view->getData();

            if (!array_key_exists('appName', $data)) {
                $view->with('appName', (string) config('app.name', 'MarketX'));
            }
            if (!array_key_exists('appEnv', $data)) {
                $view->with('appEnv', (string) config('app.env', 'development'));
            }
            if (!array_key_exists('labEnabled', $data)) {
                $view->with('labEnabled', (bool) config('security.lab_enabled', false));
            }
            if (!array_key_exists('currentPath', $data)) {
                $req = request();
                $path = '/' . ltrim($req->path(), '/');
                if ($path !== '/') {
                    $path = rtrim($path, '/');
                }
                $view->with('currentPath', $path);
            }
            if (!array_key_exists('currentUser', $data)) {
                $currentUser = null;
                $userId = Session::get('auth_user_id');
                if ($userId) {
                    try {
                        $user = (new RbacService(SqlDatabase::marketplace()))->getUserWithRoles((int) $userId);
                        if ($user !== null && $user->isActive()) {
                            $currentUser = $user;
                        }
                    } catch (\Throwable) {
                    }
                }
                $view->with('currentUser', $currentUser);
            }
        });
    }
}
