<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AdminService;
use App\Services\AnalyticsService;
use App\Services\BackupService;
use App\Services\ForensicsService;
use App\Services\NotificationService;
use App\Services\RbacService;
use App\Support\SqlDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SuperAdminController extends Controller
{
    public function overview(): Response
    {
        $db = SqlDatabase::marketplace();
        $summary = (new AnalyticsService($db))->platformSummary();
        $forensics = (new ForensicsService($db))->dashboardStats();

        return response()->view('super-admin.overview', [
            'title' => 'Super Admin Owner Console — MarketX',
            'breadcrumbs' => [['label' => 'Super Admin Console']],
            'summary' => $summary,
            'forensics' => $forensics,
        ]);
    }

    public function admins(): Response
    {
        $admins = $this->makeAdminService()->listUsers('admin');
        $superAdmins = $this->makeAdminService()->listUsers('super_admin');

        return response()->view('super-admin.admins', [
            'title' => 'Administrator Accounts — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Administrators']],
            'admins' => array_merge($superAdmins, $admins),
        ]);
    }

    public function createAdmin(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $res = $this->makeAdminService()->createAdminAccount(
            (string) $request->input('name', ''),
            (string) $request->input('email', ''),
            (string) $request->input('password', ''),
            $user->id,
            (string) $request->ip()
        );
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect('/super-admin/admins');
    }

    public function toggleAdminStatus(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $status = (string) $request->input('status', 'active');
        $ok = $this->makeAdminService()->updateUserStatus((int) $id, $status, $user->id, (string) $request->ip());
        Session::flash($ok ? 'success' : 'error', $ok ? 'Administrator status updated.' : 'Cannot alter own super-admin status.');
        return redirect('/super-admin/admins');
    }

    public function roles(): Response
    {
        $rbac = new RbacService(SqlDatabase::marketplace());
        return response()->view('super-admin.roles', [
            'title' => 'Roles & Permissions — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Roles & Permissions']],
            'roles' => $rbac->allRolesWithPermissions(),
            'allPermissions' => $rbac->allPermissions(),
        ]);
    }

    public function syncRolePermissions(Request $request, string $id): RedirectResponse
    {
        $roleId = (int) $id;
        if ($roleId === 1) {
            Session::flash('error', 'Super Administrator retains unrestricted permissions.');
            return redirect('/super-admin/roles');
        }
        $permIds = (array) $request->input('permission_ids', []);
        (new RbacService(SqlDatabase::marketplace()))->syncRolePermissions($roleId, array_map('intval', $permIds));
        Session::flash('success', 'Role permissions updated.');
        return redirect('/super-admin/roles');
    }

    public function settings(): Response
    {
        $settings = $this->makeAdminService()->getPlatformSettings();
        return response()->view('super-admin.settings', [
            'title' => 'Platform Settings — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Platform Settings']],
            'settings' => $settings,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $keys = ['site_name', 'site_tagline', 'default_commission_rate', 'tax_rate_percent', 'points_per_dollar', 'referral_bonus_points', 'max_login_attempts'];
        $payload = [];
        foreach ($keys as $k) {
            if ($request->input($k) !== null) {
                $payload[$k] = (string) $request->input($k);
            }
        }
        $this->makeAdminService()->updatePlatformSettings($payload, $user->id, (string) $request->ip());
        Session::flash('success', 'Platform configuration saved.');
        return redirect('/super-admin/settings');
    }

    public function securityConfig(): Response
    {
        $secConfig = (array) config('security', []);
        return response()->view('super-admin.security-config', [
            'title' => 'Security Configuration — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Security Configuration']],
            'secConfig' => $secConfig,
            'appEnv' => (string) config('app.env', 'development'),
            'labFlag' => filter_var(env('LAB_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function backups(): Response
    {
        $db = SqlDatabase::marketplace();
        $service = new BackupService($db, new ForensicsService($db));

        return response()->view('super-admin.backups', [
            'title' => 'Database Backups — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Backups']],
            'backups' => $service->listBackups(storage_path()),
        ]);
    }

    public function createBackup(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $db = SqlDatabase::marketplace();
        $service = new BackupService($db, new ForensicsService($db));
        $res = $service->createBackup(storage_path(), $user->id, (string) $request->ip());
        Session::flash('success', "Backup {$res['file_name']} created ({$res['tables']} tables, SHA-256: " . substr($res['sha256'], 0, 16) . '...)');
        return redirect('/super-admin/backups');
    }

    public function downloadBackup(Request $request, string $filename): Response|StreamedResponse
    {
        $safe = basename($filename);
        $path = storage_path('backups/' . $safe);
        if (!str_ends_with($safe, '.sql') || !is_file($path)) {
            return $this->abortPage($request, 404, 'Backup file not found.');
        }
        return response()->streamDownload(static function () use ($path): void {
            readfile($path);
        }, $safe, ['Content-Type' => 'application/sql']);
    }

    public function exportSystemReport(): StreamedResponse
    {
        $summary = (new AnalyticsService(SqlDatabase::marketplace()))->platformSummary();
        $report = [
            'generated_at_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'platform' => 'MarketX',
            'summary' => $summary,
        ];
        $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
        $fileName = 'marketx_system_report_' . gmdate('Ymd_His') . '.json';

        return response()->streamDownload(static function () use ($json): void {
            echo $json;
        }, $fileName, ['Content-Type' => 'application/json']);
    }

    private function makeAdminService(): AdminService
    {
        $db = SqlDatabase::marketplace();
        return new AdminService($db, new ForensicsService($db), new NotificationService($db), new RbacService($db));
    }
}

