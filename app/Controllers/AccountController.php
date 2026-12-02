<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\MessagingService;
use App\Services\NotificationService;
use App\Services\RbacService;

final class AccountController extends Controller
{
    public function messages(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $messaging = new MessagingService($db, new NotificationService($db));
        $inbox = $messaging->getInbox($user->id);

        $activeId = (int) $this->request->query('c', $inbox[0]['id'] ?? 0);
        $activeThread = $activeId > 0 ? $messaging->getConversationThread($activeId, $user->id) : null;

        return $this->view('buyer/messages', [
            'title' => 'Messages — MarketX',
            'breadcrumbs' => [['label' => 'Messages']],
            'inbox' => $inbox,
            'activeThread' => $activeThread,
        ], 'dashboard');
    }

    public function startConversation(): Response
    {
        $user = $this->currentUser();
        $recipientId = (int) $this->request->post('recipient_id', 0);
        $productId = $this->request->post('product_id') ? (int) $this->request->post('product_id') : null;
        $subject = (string) $this->request->post('subject', 'Product Inquiry');
        $message = (string) $this->request->post('message', '');

        if ($recipientId <= 0 || $recipientId === $user->id || trim($message) === '') {
            Session::flash('error', 'Please enter a message for the recipient.');
            return $this->back('/messages');
        }

        $db = Database::marketplace();
        $messaging = new MessagingService($db, new NotificationService($db));
        $convId = $messaging->startOrGetConversation($user->id, $recipientId, $productId, $subject);
        $messaging->sendMessage($convId, $user->id, $message);

        Session::flash('success', 'Message sent.');
        return $this->redirect('/messages?c=' . $convId);
    }

    public function sendMessage(): Response
    {
        $user = $this->currentUser();
        $convId = (int) $this->request->post('conversation_id', 0);
        $body = (string) $this->request->post('body', '');

        $db = Database::marketplace();
        $ok = (new MessagingService($db, new NotificationService($db)))->sendMessage($convId, $user->id, $body);
        if (!$ok) {
            Session::flash('error', 'Unable to send message.');
        }
        return $this->redirect('/messages?c=' . $convId);
    }

    public function notifications(): Response
    {
        $user = $this->currentUser();
        $ns = new NotificationService(Database::marketplace());
        return $this->view('buyer/notifications', [
            'title' => 'Notifications — MarketX',
            'breadcrumbs' => [['label' => 'Notifications']],
            'notifications' => $ns->listForUser($user->id),
        ], 'dashboard');
    }

    public function markAllNotificationsRead(): Response
    {
        $user = $this->currentUser();
        (new NotificationService(Database::marketplace()))->markAllRead($user->id);
        Session::flash('success', 'All notifications marked as read.');
        return $this->redirect('/notifications');
    }

    public function profile(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $sessStmt = $db->prepare('SELECT * FROM user_sessions WHERE user_id = :uid AND is_active = 1 ORDER BY last_activity_at DESC LIMIT 10');
        $sessStmt->execute([':uid' => $user->id]);

        return $this->view('buyer/profile', [
            'title' => 'Profile & Security — MarketX',
            'breadcrumbs' => [['label' => 'Profile & Security']],
            'sessions' => $sessStmt->fetchAll(),
        ], 'dashboard');
    }

    public function updateProfile(): Response
    {
        $user = $this->currentUser();
        $name = trim((string) $this->request->post('name', ''));
        $phone = trim((string) $this->request->post('phone', ''));
        $bio = trim((string) $this->request->post('bio', ''));

        if (strlen($name) < 2) {
            Session::flash('error', 'Name must be at least 2 characters.');
            return $this->redirect('/account/profile');
        }

        Database::marketplace()->prepare('UPDATE users SET name = :n, phone = :p, bio = :b WHERE id = :id')
            ->execute([':n' => $name, ':p' => $phone ?: null, ':b' => $bio ?: null, ':id' => $user->id]);

        Session::flash('success', 'Profile updated successfully.');
        return $this->redirect('/account/profile');
    }

    public function changePassword(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $ns = new NotificationService($db);
        $auth = new AuthService($db, new ForensicsService($db), new RbacService($db), new LoyaltyService($db, $ns), $ns);

        $current = (string) $this->request->post('current_password', '');
        $new = (string) $this->request->post('new_password', '');
        $confirm = (string) $this->request->post('new_password_confirm', '');

        if ($new !== $confirm) {
            Session::flash('error', 'New password confirmation does not match.');
            return $this->redirect('/account/profile');
        }

        $res = $auth->changePassword($user->id, $current, $new, $this->request);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->redirect('/account/profile');
    }

    public function tickets(): Response
    {
        $user = $this->currentUser();
        $db = Database::marketplace();
        $stmt = $db->prepare('SELECT * FROM support_tickets WHERE user_id = :uid ORDER BY created_at DESC');
        $stmt->execute([':uid' => $user->id]);

        return $this->view('buyer/tickets', [
            'title' => 'Support Tickets — MarketX',
            'breadcrumbs' => [['label' => 'Support Tickets']],
            'tickets' => $stmt->fetchAll(),
        ], 'dashboard');
    }

    public function createTicket(): Response
    {
        $user = $this->currentUser();
        $subject = trim((string) $this->request->post('subject', ''));
        $category = (string) $this->request->post('category', 'order_issue');
        $priority = (string) $this->request->post('priority', 'medium');
        $desc = trim((string) $this->request->post('description', ''));

        if ($subject === '' || $desc === '') {
            Session::flash('error', 'Subject and description are required.');
            return $this->redirect('/account/tickets');
        }

        $code = 'TKT-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $db = Database::marketplace();
        $db->prepare(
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
        return $this->redirect('/account/tickets');
    }
}

