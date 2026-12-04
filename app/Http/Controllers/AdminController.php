<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AdminService;
use App\Services\AnalyticsService;
use App\Services\ForensicsService;
use App\Services\NotificationService;
use App\Services\ProductService;
use App\Services\RbacService;
use App\Support\SqlDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

final class AdminController extends Controller
{
    public function overview(): Response
    {
        $summary = (new AnalyticsService(SqlDatabase::marketplace()))->platformSummary();
        return response()->view('admin.overview', [
            'title' => 'Administrator Dashboard — MarketX',
            'breadcrumbs' => [['label' => 'Admin Overview']],
            'summary' => $summary,
        ]);
    }

    public function users(Request $request): Response
    {
        $role = (string) $request->query('role', '');
        $q = (string) $request->query('q', '');
        $users = $this->makeAdminService()->listUsers($role ?: null, $q ?: null);

        return response()->view('admin.users', [
            'title' => 'User Management — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Users']],
            'users' => $users,
            'roleFilter' => $role,
            'search' => $q,
        ]);
    }

    public function updateUserStatus(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $status = (string) $request->input('status', 'active');
        $ok = $this->makeAdminService()->updateUserStatus((int) $id, $status, $user->id, (string) $request->ip());
        Session::flash($ok ? 'success' : 'error', $ok ? 'User status updated.' : 'Cannot update user status.');
        return redirect('/admin/users');
    }

    public function sellers(): Response
    {
        return response()->view('admin.sellers', [
            'title' => 'Seller Approvals — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Sellers']],
            'sellers' => $this->makeAdminService()->listSellers(),
        ]);
    }

    public function updateSellerApproval(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $status = (string) $request->input('approval_status', 'approved');
        $ok = $this->makeAdminService()->updateSellerApproval((int) $id, $status, $user->id, (string) $request->ip());
        Session::flash($ok ? 'success' : 'error', $ok ? 'Seller approval status updated.' : 'Unable to update seller.');
        return redirect('/admin/sellers');
    }

    public function categories(): Response
    {
        $db = SqlDatabase::marketplace();
        $categories = (new ProductService($db))->activeCategories();
        $all = $db->query('SELECT * FROM categories ORDER BY sort_order ASC, id ASC')->fetchAll();

        return response()->view('admin.categories', [
            'title' => 'Categories Management — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Categories']],
            'categories' => $all,
            'activeCount' => count($categories),
        ]);
    }

    public function createCategory(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $name = trim((string) $request->input('name', ''));
        $desc = trim((string) $request->input('description', ''));
        $icon = trim((string) $request->input('icon', 'tag')) ?: 'tag';

        if ($name === '') {
            Session::flash('error', 'Category name is required.');
            return redirect('/admin/categories');
        }

        $slug = str_slug($name);
        try {
            SqlDatabase::marketplace()->prepare('INSERT INTO categories (name, slug, description, icon, is_active) VALUES (:n, :s, :d, :i, 1)')
                ->execute([':n' => $name, ':s' => $slug, ':d' => $desc ?: null, ':i' => $icon]);
            $this->makeAdminService()->logAdminAction($user->id, 'category.created', 'category', $slug, $name, (string) $request->ip());
            Session::flash('success', "Category '{$name}' added.");
        } catch (\Throwable) {
            Session::flash('error', 'Category slug already exists.');
        }

        return redirect('/admin/categories');
    }

    public function products(): Response
    {
        return response()->view('admin.products', [
            'title' => 'Product Moderation — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Products']],
            'products' => $this->makeAdminService()->listAllProducts(),
        ]);
    }

    public function moderateProduct(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $status = (string) $request->input('status', 'active');
        $featured = (bool) $request->input('is_featured', false);
        $this->makeAdminService()->moderateProduct((int) $id, $status, $featured, $user->id, (string) $request->ip());
        Session::flash('success', 'Product moderation saved.');
        return redirect('/admin/products');
    }

    public function orders(): Response
    {
        return response()->view('admin.orders', [
            'title' => 'Marketplace Orders & Transactions — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Orders & Transactions']],
            'orders' => $this->makeAdminService()->listAllOrders(),
        ]);
    }

    public function reviews(): Response
    {
        return response()->view('admin.reviews', [
            'title' => 'Review Moderation — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Reviews']],
            'reviews' => $this->makeAdminService()->listReviews(),
        ]);
    }

    public function moderateReview(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $status = (string) $request->input('moderation_status', 'approved');
        $this->makeAdminService()->moderateReview((int) $id, $status, $user->id, (string) $request->ip());
        Session::flash('success', 'Review status updated.');
        return redirect('/admin/reviews');
    }

    public function campaigns(): Response
    {
        $campaigns = SqlDatabase::marketplace()->query('SELECT * FROM promotional_campaigns ORDER BY created_at DESC')->fetchAll();
        return response()->view('admin.campaigns', [
            'title' => 'Promotional Campaigns — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Campaigns']],
            'campaigns' => $campaigns,
        ]);
    }

    public function createCampaign(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $title = trim((string) $request->input('title', ''));
        $code = strtoupper(trim((string) $request->input('code', '')));
        $pct = (float) $request->input('discount_percent', 0);
        $desc = trim((string) $request->input('description', ''));

        if ($title === '' || $code === '' || $pct <= 0 || $pct > 75) {
            Session::flash('error', 'Provide a campaign title, code, and discount between 1% and 75%.');
            return redirect('/admin/campaigns');
        }

        try {
            SqlDatabase::marketplace()->prepare(
                'INSERT INTO promotional_campaigns (title, code, discount_percent, description, starts_at, ends_at, is_active, created_by)
                 VALUES (:t, :c, :p, :d, UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 DAY), 1, :uid)'
            )->execute([':t' => $title, ':c' => $code, ':p' => $pct, ':d' => $desc ?: null, ':uid' => $user->id]);
            Session::flash('success', "Campaign {$code} launched.");
        } catch (\Throwable) {
            Session::flash('error', 'Campaign code already exists.');
        }

        return redirect('/admin/campaigns');
    }

    public function tickets(): Response
    {
        return response()->view('admin.tickets', [
            'title' => 'Support Tickets — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Support Tickets']],
            'tickets' => $this->makeAdminService()->listTickets(),
        ]);
    }

    public function updateTicket(Request $request, string $id): RedirectResponse
    {
        $user = $this->currentUser($request);
        $status = (string) $request->input('status', 'in_progress');
        $reply = (string) $request->input('reply', '');
        $this->makeAdminService()->updateTicket((int) $id, $status, $reply, $user->id, (string) $request->ip());
        Session::flash('success', 'Support ticket updated.');
        return redirect('/admin/tickets');
    }

    public function reports(): Response
    {
        $db = SqlDatabase::marketplace();
        $summary = (new AnalyticsService($db))->platformSummary();
        $auditLogs = (new ForensicsService($db))->listAuditLogs(60);

        return response()->view('admin.reports', [
            'title' => 'Platform Reports & Audit Logs — Admin',
            'breadcrumbs' => [['label' => 'Admin', 'url' => '/admin'], ['label' => 'Reports']],
            'summary' => $summary,
            'auditLogs' => $auditLogs,
        ]);
    }

    private function makeAdminService(): AdminService
    {
        $db = SqlDatabase::marketplace();
        return new AdminService($db, new ForensicsService($db), new NotificationService($db), new RbacService($db));
    }
}

