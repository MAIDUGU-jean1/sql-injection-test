<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\ProductService;
use App\Validators\Validator;

final class PublicController extends Controller
{
    public function home(): Response
    {
        $db = Database::marketplace();
        $products = new ProductService($db);

        $recommended = $products->searchCatalog(['sort' => 'rating'], 1, 4)['items'];

        return $this->view('marketplace/home', [
            'title' => 'MarketX — Multi-Vendor Marketplace & Cybersecurity Lab',
            'categories' => $products->activeCategories(),
            'featuredProducts' => $products->featuredProducts(4),
            'trendingProducts' => $products->trendingProducts(4),
            'recommendedProducts' => $recommended,
            'specialOffers' => $products->specialOffers(4),
            'popularSellers' => $products->popularSellers(4),
        ]);
    }

    public function about(): Response
    {
        return $this->view('marketplace/about', [
            'title' => 'About MarketX',
        ]);
    }

    public function contact(): Response
    {
        return $this->view('marketplace/contact', [
            'title' => 'Contact MarketX',
        ]);
    }

    public function submitContact(): Response
    {
        $data = $this->request->post();
        $validator = new Validator();
        if (!$validator->validate($data, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
            'subject' => 'required|min:3|max:180',
            'message' => 'required|min:10|max:3000',
        ])) {
            Session::flash('error', $validator->firstError() ?? 'Please complete all fields.');
            return $this->redirect('/contact');
        }

        $db = Database::marketplace();
        $db->prepare(
            'INSERT INTO contact_messages (name, email, subject, message, status, created_at)
             VALUES (:n, :e, :s, :m, "new", UTC_TIMESTAMP())'
        )->execute([
            ':n' => trim((string) $data['name']),
            ':e' => strtolower(trim((string) $data['email'])),
            ':s' => trim((string) $data['subject']),
            ':m' => trim((string) $data['message']),
        ]);

        Session::flash('success', 'Thank you for reaching out. Your inquiry has been recorded.');
        return $this->redirect('/contact');
    }

    public function privacy(): Response
    {
        return $this->view('marketplace/privacy', ['title' => 'Privacy Policy — MarketX']);
    }

    public function terms(): Response
    {
        return $this->view('marketplace/terms', ['title' => 'Terms & Conditions — MarketX']);
    }

    public function subscribeNewsletter(): Response
    {
        $email = strtolower(trim((string) $this->request->post('email', '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Please enter a valid email address.');
            return $this->redirect('/');
        }

        $db = Database::marketplace();
        $db->prepare('INSERT IGNORE INTO newsletter_subscribers (email, subscribed_at) VALUES (:email, UTC_TIMESTAMP())')
            ->execute([':email' => $email]);

        Session::flash('success', 'Subscribed to MarketX product drops and security lab updates!');
        return $this->redirect('/');
    }
}

