<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RbacService;
use App\Support\SqlDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

/**
 * Base Laravel Controller for MarketX (using normal SQL services, no Eloquent ORM).
 */
abstract class Controller
{
    private ?User $cachedUser = null;
    private bool $userLoaded = false;

    protected function currentUser(Request $request): ?User
    {
        $attrUser = $request->attributes->get('marketx_user');
        if ($attrUser instanceof User) {
            return $attrUser;
        }

        if ($this->userLoaded) {
            return $this->cachedUser;
        }
        $this->userLoaded = true;

        $userId = Session::get('auth_user_id');
        if (!$userId) {
            return null;
        }

        try {
            $user = (new RbacService(SqlDatabase::marketplace()))->getUserWithRoles((int) $userId);
            if ($user === null || !$user->isActive()) {
                Session::forget('auth_user_id');
                return null;
            }
            $this->cachedUser = $user;
        } catch (\Throwable) {
            $this->cachedUser = null;
        }

        return $this->cachedUser;
    }

    protected function abortPage(Request $request, int $status, string $message = 'Access Denied'): Response
    {
        $template = $status === 403 ? 'errors.403' : 'errors.404';
        return response()->view($template, [
            'title' => $status === 403 ? 'Access Forbidden' : 'Not Found',
            'message' => $message,
            'path' => '/' . ltrim($request->path(), '/'),
            'currentUser' => $this->currentUser($request),
        ], $status);
    }
}

