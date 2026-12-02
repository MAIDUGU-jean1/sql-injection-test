<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Env;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminService;
use App\Services\AnalyticsService;
use App\Services\BackupService;
use App\Services\ForensicsService;
use App\Services\NotificationService;
use App\Services\RbacService;

final class SuperAdminController extends Controller
{
    public function overview(): Response
    {
        $db = Database::marketplace();
        $summary = (new AnalyticsService($db))->platformSummary();
        $forensics = (new ForensicsService($db))->dashboardStats();

        return $this->view('super-admin/overview', [
            'title' => 'Super Admin Owner Console — MarketX',
            'breadcrumbs' => [['label' => 'Super Admin Console']],
            'summary' => $summary,
            'forensics' => $forensics,
        ], 'dashboard');
    }

    public function admins(): Response
    {
        $admins = $this->makeAdminService()->listUsers('admin');
        $superAdmins = $this->makeAdminService()->listUsers('super_admin');

        return $this->view('super-admin/admins', [
            'title' => 'Administrator Accounts — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Administrators']],
            'admins' => array_merge($superAdmins, $admins),
        ], 'dashboard');
    }

    public function createAdmin(): Response
    {
        $user = $this->currentUser();
        $res = $this->makeAdminService()->createAdminAccount(
            (string) $this->request->post('name', ''),
            (string) $this->request->post('email', ''),
            (string) $this->request->post('password', ''),
            $user->id,
            $this->request->ip()
        );
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->redirect('/super-admin/admins');
    }

    public function toggleAdminStatus(string $id): Response
    {
        $user = $this->currentUser();
        $status = (string) $this->request->post('status', 'active');
        $ok = $this->makeAdminService()->updateUserStatus((int) $id, $status, $user->id, $this->request->ip());
        Session::flash($ok ? 'success' : 'error', $ok ? 'Administrator status updated.' : 'Cannot alter own super-admin status.');
        return $this->redirect('/super-admin/admins');
    }

    public function roles(): Response
    {
        $rbac = new RbacService(Database::marketplace());
        return $this->view('super-admin/roles', [
            'title' => 'Roles & Permissions — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Roles & Permissions']],
            'roles' => $rbac->allRolesWithPermissions(),
            'allPermissions' => $rbac->allPermissions(),
        ], 'dashboard');
    }

    public function syncRolePermissions(string $id): Response
    {
        $roleId = (int) $id;
        if ($roleId === 1) {
            Session::flash('error', 'Super Administrator retains unrestricted permissions.');
            return $this->redirect('/super-admin/roles');
        }
        $permIds = (array) $this->request->post('permission_ids', []);
        (new RbacService(Database::marketplace()))->syncRolePermissions($roleId, array_map('intval', $permIds));
        Session::flash('success', 'Role permissions updated.');
        return $this->redirect('/super-admin/roles');
    }

    public function settings(): Response
    {
        $settings = $this->makeAdminService()->getPlatformSettings();
        return $this->view('super-admin/settings', [
            'title' => 'Platform Settings — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Platform Settings']],
            'settings' => $settings,
        ], 'dashboard');
    }

    public function updateSettings(): Response
    {
        $user = $this->currentUser();
        $keys = ['site_name', 'site_tagline', 'default_commission_rate', 'tax_rate_percent', 'points_per_dollar', 'referral_bonus_points', 'max_login_attempts'];
        $payload = [];
        foreach ($keys as $k) {
            if ($this->request->post($k) !== null) {
                $payload[$k] = (string) $this->request->post($k);
            }
        }
        $this->makeAdminService()->updatePlatformSettings($payload, $user->id, $this->request->ip());
        Session::flash('success', 'Platform configuration saved.');
        return $this->redirect('/super-admin/settings');
    }

    public function securityConfig(): Response
    {
        $secConfig = require dirname(__DIR__, 2) . '/config/security.php';
        return $this->view('super-admin/security-config', [
            'title' => 'Security Configuration — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Security Configuration']],
            'secConfig' => $secConfig,
            'appEnv' => Env::get('APP_ENV', 'development'),
            'labFlag' => Env::bool('LAB_ENABLED', false),
        ], 'dashboard');
    }

    public function backups(): Response
    {
        $db = Database::marketplace();
        $service = new BackupService($db, new ForensicsService($db));
        $storage = dirname(__DIR__, 2) . '/storage';

        return $this->view('super-admin/backups', [
            'title' => 'Database Backups — Super Admin',
            'breadcrumbs' => [['label' => 'Super Admin', 'url' => '/super-admin'], ['label' => 'Backups']],
            'backups' => $service->listBackups($storage),
        ], 'dashboard');
    }

    public function createBackup(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $service = new BackupService($db, new ForensicsService($db));
        $res = $service->createBackup(dirname(__DIR__, 2) . '/storage', $user->id, $this->request->ip());
        Session::flash('success', "Backup {$res['file_name']} created ({$res['tables']} tables, SHA-256: " . substr($res['sha256'], 0, 16) . '...)');
        return $this->redirect('/super-admin/backups');
    }

    public function downloadBackup(string $filename): Response
    {
        $safe = basename($filename);
        $path = dirname(__DIR__, 2) . '/storage/backups/' . $safe;
        if (!str_ends_with($safe, '.sql') || !is_file($path)) {
            return $this->abort(404, 'Backup file not found.');
        }
        return Response::download((string) file_get_contents($path), $safe, 'application/sql');
    }

    public function exportSystemReport(): Response
    {
        $db = Database::marketplace();
        $summary = (new AnalyticsService($db))->platformSummary();
        $report = [
            'generated_at_utc' => gmdate('Y-m-d\TH:i:s\Z'),
            'platform' => 'MarketX',
            'summary' => $summary,
        ];
        $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
        return Response::download($json, 'marketx_system_report_' . gmdate('Ymd_His') . '.json', 'application/json');
    }

    private function makeAdminService(): AdminService
    {
        $db = Database::marketplace();
        return new AdminService($db, new ForensicsService($db), new NotificationService($db), new RbacService($db));
    }
}

