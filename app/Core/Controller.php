<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;
use App\Services\RbacService;

/**
 * Base Controller providing shared view, redirect, auth user, and error helpers.
 */
abstract class Controller
{
    private ?User $cachedUser = null;
    private bool $userLoaded = false;

    public function __construct(
        protected readonly Request $request
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $template, array $data = [], ?string $layout = 'public', int $status = 200): Response
    {
        $data['currentUser'] ??= $this->currentUser();
        $data['currentPath'] ??= $this->request->path();
        return Response::view($template, $data, $layout, $status);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function json(array $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $path, int $status = 302): Response
    {
        return Response::redirect($path, $status);
    }

    protected function back(string $fallback = '/'): Response
    {
        $referer = $this->request->header('referer');
        if ($referer !== null && str_starts_with($referer, '/')) {
            return $this->redirect($referer);
        }
        if ($referer !== null) {
            $parsed = parse_url($referer);
            $localPath = ($parsed['path'] ?? '') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
            if ($localPath !== '' && str_starts_with($localPath, '/')) {
                return $this->redirect($localPath);
            }
        }
        return $this->redirect($fallback);
    }

    protected function currentUser(): ?User
    {
        if ($this->userLoaded) {
            return $this->cachedUser;
        }
        $this->userLoaded = true;

        $userId = Session::get('auth_user_id');
        if (!$userId) {
            return null;
        }

        try {
            $rbac = new RbacService(Database::marketplace());
            $user = $rbac->getUserWithRoles((int) $userId);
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

    protected function abort(int $status, string $message = 'Access Denied'): Response
    {
        return Response::view('errors/' . ($status === 403 ? '403' : '404'), [
            'title' => $status === 403 ? 'Access Forbidden' : 'Not Found',
            'message' => $message,
            'path' => $this->request->path(),
            'currentUser' => $this->currentUser(),
        ], 'public', $status);
    }
}

