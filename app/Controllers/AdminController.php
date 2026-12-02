<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\AdminService;
use App\Services\AnalyticsService;
use App\Services\ForensicsService;
use App\Services\NotificationService;
use App\Services\ProductService;
use App\Services\RbacService;

final class AdminController extends Controller
{
    public function overview(): Response
    {
        $db = Database::marketplace();
        $summary = (new AnalyticsService($db))->platformSummary();
        return $this->view('admin/overview', [
            'title' => 'Administrator Dashboard — MarketX',
            'breadcrumbs' => [['label' => 'Admin Overview']],
            'summary' => $summary,
        ], 'dashboard');
    }

    public function users(): Response
    {
        $role = (string) $this->request->query('role', '');
        $q = (string) $this->request->query('q', '');
        $users = $this->makeAdminService()->listUsers($role ?: null, $q ?: null);

        return $this->view('admin/users', [
            'title' => 'User Management — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Users']],
            'users' => $users,
            'roleFilter' => $role,
            'search' => $q,
        ], 'dashboard');
    }

    public function updateUserStatus(string $id): Response
    {
        $user = $this->currentUser();
        $status = (string) $this->request->post('status', 'active');
        $ok = $this->makeAdminService()->updateUserStatus((int) $id, $status, $user->id, $this->request->ip());
        Session::flash($ok ? 'success' : 'error', $ok ? 'User status updated.' : 'Cannot update user status.');
        return $this->redirect('/admin/users');
    }

    public function sellers(): Response
    {
        return $this->view('admin/sellers', [
            'title' => 'Seller Approvals — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Sellers']],
            'sellers' => $this->makeAdminService()->listSellers(),
        ], 'dashboard');
    }

    public function updateSellerApproval(string $id): Response
    {
        $user = $this->currentUser();
        $status = (string) $this->request->post('approval_status', 'approved');
        $ok = $this->makeAdminService()->updateSellerApproval((int) $id, $status, $user->id, $this->request->ip());
        Session::flash($ok ? 'success' : 'error', $ok ? 'Seller approval status updated.' : 'Unable to update seller.');
        return $this->redirect('/admin/sellers');
    }

    public function categories(): Response
    {
        $categories = (new ProductService(Database::marketplace()))->activeCategories();
        $all = Database::marketplace()->query('SELECT * FROM categories ORDER BY sort_order ASC, id ASC')->fetchAll();

        return $this->view('admin/categories', [
            'title' => 'Categories Management — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Categories']],
            'categories' => $all,
            'activeCount' => count($categories),
        ], 'dashboard');
    }

    public function createCategory(): Response
    {
        $user = $this->currentUser();
        $name = trim((string) $this->request->post('name', ''));
        $desc = trim((string) $this->request->post('description', ''));
        $icon = trim((string) $this->request->post('icon', 'tag')) ?: 'tag';

        if ($name === '') {
            Session::flash('error', 'Category name is required.');
            return $this->redirect('/admin/categories');
        }

        $slug = str_slug($name);
        $db = Database::marketplace();
        try {
            $db->prepare('INSERT INTO categories (name, slug, description, icon, is_active) VALUES (:n, :s, :d, :i, 1)')
                ->execute([':n' => $name, ':s' => $slug, ':d' => $desc ?: null, ':i' => $icon]);
            $this->makeAdminService()->logAdminAction($user->id, 'category.created', 'category', $slug, $name, $this->request->ip());
            Session::flash('success', "Category '{$name}' added.");
        } catch (\Throwable) {
            Session::flash('error', 'Category slug already exists.');
        }

        return $this->redirect('/admin/categories');
    }

    public function products(): Response
    {
        return $this->view('admin/products', [
            'title' => 'Product Moderation — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Products']],
            'products' => $this->makeAdminService()->listAllProducts(),
        ], 'dashboard');
    }

    public function moderateProduct(string $id): Response
    {
        $user = $this->currentUser();
        $status = (string) $this->request->post('status', 'active');
        $featured = (bool) $this->request->post('is_featured', false);
        $this->makeAdminService()->moderateProduct((int) $id, $status, $featured, $user->id, $this->request->ip());
        Session::flash('success', 'Product moderation saved.');
        return $this->redirect('/admin/products');
    }

    public function orders(): Response
    {
        return $this->view('admin/orders', [
            'title' => 'Marketplace Orders & Transactions — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Orders & Transactions']],
            'orders' => $this->makeAdminService()->listAllOrders(),
        ], 'dashboard');
    }

    public function reviews(): Response
    {
        return $this->view('admin/reviews', [
            'title' => 'Review Moderation — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Reviews']],
            'reviews' => $this->makeAdminService()->listReviews(),
        ], 'dashboard');
    }

    public function moderateReview(string $id): Response
    {
        $user = $this->currentUser();
        $status = (string) $this->request->post('moderation_status', 'approved');
        $this->makeAdminService()->moderateReview((int) $id, $status, $user->id, $this->request->ip());
        Session::flash('success', 'Review status updated.');
        return $this->redirect('/admin/reviews');
    }

    public function campaigns(): Response
    {
        $campaigns = Database::marketplace()->query('SELECT * FROM promotional_campaigns ORDER BY created_at DESC')->fetchAll();
        return $this->view('admin/campaigns', [
            'title' => 'Promotional Campaigns — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Campaigns']],
            'campaigns' => $campaigns,
        ], 'dashboard');
    }

    public function createCampaign(): Response
    {
        $user = $this->currentUser();
        $title = trim((string) $this->request->post('title', ''));
        $code = strtoupper(trim((string) $this->request->post('code', '')));
        $pct = (float) $this->request->post('discount_percent', 0);
        $desc = trim((string) $this->request->post('description', ''));

        if ($title === '' || $code === '' || $pct <= 0 || $pct > 75) {
            Session::flash('error', 'Provide a campaign title, code, and discount between 1% and 75%.');
            return $this->redirect('/admin/campaigns');
        }

        try {
            Database::marketplace()->prepare(
                'INSERT INTO promotional_campaigns (title, code, discount_percent, description, starts_at, ends_at, is_active, created_by)
                 VALUES (:t, :c, :p, :d, UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 DAY), 1, :uid)'
            )->execute([':t' => $title, ':c' => $code, ':p' => $pct, ':d' => $desc ?: null, ':uid' => $user->id]);
            Session::flash('success', "Campaign {$code} launched.");
        } catch (\Throwable) {
            Session::flash('error', 'Campaign code already exists.');
        }

        return $this->redirect('/admin/campaigns');
    }

    public function tickets(): Response
    {
        return $this->view('admin/tickets', [
            'title' => 'Support Tickets — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Support Tickets']],
            'tickets' => $this->makeAdminService()->listTickets(),
        ], 'dashboard');
    }

    public function updateTicket(string $id): Response
    {
        $user = $this->currentUser();
        $status = (string) $this->request->post('status', 'in_progress');
        $reply = (string) $this->request->post('reply', '');
        $this->makeAdminService()->updateTicket((int) $id, $status, $reply, $user->id, $this->request->ip());
        Session::flash('success', 'Support ticket updated.');
        return $this->redirect('/admin/tickets');
    }

    public function reports(): Response
    {
        $db = Database::marketplace();
        $summary = (new AnalyticsService($db))->platformSummary();
        $auditLogs = (new ForensicsService($db))->listAuditLogs(60);

        return $this->view('admin/reports', [
            'title' => 'Platform Reports & Audit Logs — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Reports']],
            'summary' => $summary,
            'auditLogs' => $auditLogs,
        ], 'dashboard');
    }

    private function makeAdminService(): AdminService
    {
        $db = Database::marketplace();
        return new AdminService($db, new ForensicsService($db), new NotificationService($db), new RbacService($db));
    }
}

