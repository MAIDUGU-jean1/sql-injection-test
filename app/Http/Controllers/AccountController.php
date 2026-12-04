<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\MessagingService;
use App\Services\NotificationService;
use App\Services\RbacService;
use App\Support\SqlDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

final class AccountController extends Controller
{
    public function messages(Request $request): Response
    {
        $user = $this->currentUser($request);
        $db = SqlDatabase::marketplace();
        $messaging = new MessagingService($db, new NotificationService($db));
        $inbox = $messaging->getInbox($user->id);

        $activeId = (int) $request->query('c', $inbox[0]['id'] ?? 0);
        $activeThread = $activeId > 0 ? $messaging->getConversationThread($activeId, $user->id) : null;

        return response()->view('buyer.messages', [
            'title' => 'Messages — MarketX',
            'breadcrumbs' => [['label' => 'Messages']],
            'inbox' => $inbox,
            'activeThread' => $activeThread,
        ]);
    }

    public function startConversation(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $recipientId = (int) $request->input('recipient_id', 0);
        $productId = $request->input('product_id') ? (int) $request->input('product_id') : null;
        $subject = (string) $request->input('subject', 'Product Inquiry');
        $message = (string) $request->input('message', '');

        if ($recipientId <= 0 || $recipientId === $user->id || trim($message) === '') {
            Session::flash('error', 'Please enter a message for the recipient.');
            return redirect()->back(fallback: '/messages');
        }

        $db = SqlDatabase::marketplace();
        $messaging = new MessagingService($db, new NotificationService($db));
        $convId = $messaging->startOrGetConversation($user->id, $recipientId, $productId, $subject);
        $messaging->sendMessage($convId, $user->id, $message);

        Session::flash('success', 'Message sent.');
        return redirect('/messages?c=' . $convId);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $convId = (int) $request->input('conversation_id', 0);
        $body = (string) $request->input('body', '');

        $db = SqlDatabase::marketplace();
        $ok = (new MessagingService($db, new NotificationService($db)))->sendMessage($convId, $user->id, $body);
        if (!$ok) {
            Session::flash('error', 'Unable to send message.');
        }
        return redirect('/messages?c=' . $convId);
    }

    public function notifications(Request $request): Response
    {
        $user = $this->currentUser($request);
        $ns = new NotificationService(SqlDatabase::marketplace());
        return response()->view('buyer.notifications', [
            'title' => 'Notifications — MarketX',
            'breadcrumbs' => [['label' => 'Notifications']],
            'notifications' => $ns->listForUser($user->id),
        ]);
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        (new NotificationService(SqlDatabase::marketplace()))->markAllRead($user->id);
        Session::flash('success', 'All notifications marked as read.');
        return redirect('/notifications');
    }

    public function profile(Request $request): Response
    {
        $user = $this->currentUser($request);
        $db = SqlDatabase::marketplace();
        $sessStmt = $db->prepare('SELECT * FROM user_sessions WHERE user_id = :uid AND is_active = 1 ORDER BY last_activity_at DESC LIMIT 10');
        $sessStmt->execute([':uid' => $user->id]);

        return response()->view('buyer.profile', [
            'title' => 'Profile & Security — MarketX',
            'breadcrumbs' => [['label' => 'Profile & Security']],
            'sessions' => $sessStmt->fetchAll(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $name = trim((string) $request->input('name', ''));
        $phone = trim((string) $request->input('phone', ''));
        $bio = trim((string) $request->input('bio', ''));

        if (strlen($name) < 2) {
            Session::flash('error', 'Name must be at least 2 characters.');
            return redirect('/account/profile');
        }

        SqlDatabase::marketplace()->prepare('UPDATE users SET name = :n, phone = :p, bio = :b WHERE id = :id')
            ->execute([':n' => $name, ':p' => $phone ?: null, ':b' => $bio ?: null, ':id' => $user->id]);

        Session::flash('success', 'Profile updated successfully.');
        return redirect('/account/profile');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $db = SqlDatabase::marketplace();
        $ns = new NotificationService($db);
        $auth = new AuthService($db, new ForensicsService($db), new RbacService($db), new LoyaltyService($db, $ns), $ns);

        $current = (string) $request->input('current_password', '');
        $new = (string) $request->input('new_password', '');
        $confirm = (string) $request->input('new_password_confirm', '');

        if ($new !== $confirm) {
            Session::flash('error', 'New password confirmation does not match.');
            return redirect('/account/profile');
        }

        $res = $auth->changePassword($user->id, $current, $new, $request);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect('/account/profile');
    }

    public function tickets(Request $request): Response
    {
        $user = $this->currentUser($request);
        $stmt = SqlDatabase::marketplace()->prepare('SELECT * FROM support_tickets WHERE user_id = :uid ORDER BY created_at DESC');
        $stmt->execute([':uid' => $user->id]);

        return response()->view('buyer.tickets', [
            'title' => 'Support Tickets — MarketX',
            'breadcrumbs' => [['label' => 'Support Tickets']],
            'tickets' => $stmt->fetchAll(),
        ]);
    }

    public function createTicket(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $subject = trim((string) $request->input('subject', ''));
        $category = (string) $request->input('category', 'order_issue');
        $priority = (string) $request->input('priority', 'medium');
        $desc = trim((string) $request->input('description', ''));

        if ($subject === '' || $desc === '') {
            Session::flash('error', 'Subject and description are required.');
            return redirect('/account/tickets');
        }

        $code = 'TKT-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(2)));
        SqlDatabase::marketplace()->prepare(
            'INSERT INTO support_tickets (ticket_code, user_id, subject, category, priority, status, description, created_at)
             VALUES (:code, :uid, :subj, :cat, :pri, "open", :desc, UTC_TIMESTAMP())'
        )->execute([
            ':code' => $code,
            ':uid' => $user->id,
            ':subj' => $subject,
            ':cat' => in_array($category, ['order_issue', 'account', 'seller_support', 'abuse_report', 'technical'], true) ? $category : 'order_issue',
            ':pri' => in_array($priority, ['low', 'medium', 'high', 'urgent'], true) ? $priority : 'medium',
            ':desc' => $desc,
        ]);

        Session::flash('success', "Support ticket {$code} created.");
        return redirect('/account/tickets');
    }
}

