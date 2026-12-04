<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ProductService;
use App\Support\SqlDatabase;
use App\Validators\Validator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

final class PublicController extends Controller
{
    public function home(): Response
    {
        $products = new ProductService(SqlDatabase::marketplace());
        $recommended = $products->searchCatalog(['sort' => 'rating'], 1, 4)['items'];

        return response()->view('marketplace.home', [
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
        return response()->view('marketplace.about', [
            'title' => 'About MarketX',
        ]);
    }

    public function contact(): Response
    {
        return response()->view('marketplace.contact', [
            'title' => 'Contact MarketX',
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->all();
        $validator = new Validator();
        if (!$validator->validate($data, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
            'subject' => 'required|min:3|max:180',
            'message' => 'required|min:10|max:3000',
        ])) {
            Session::flash('error', $validator->firstError() ?? 'Please complete all fields.');
            return redirect('/contact');
        }

        $pdo = SqlDatabase::marketplace();
        $pdo->prepare(
            'INSERT INTO contact_messages (name, email, subject, message, status, created_at)
             VALUES (:n, :e, :s, :m, "new", UTC_TIMESTAMP())'
        )->execute([
            ':n' => trim((string) $data['name']),
            ':e' => strtolower(trim((string) $data['email'])),
            ':s' => trim((string) $data['subject']),
            ':m' => trim((string) $data['message']),
        ]);

        Session::flash('success', 'Thank you for reaching out. Your inquiry has been recorded.');
        return redirect('/contact');
    }

    public function privacy(): Response
    {
        return response()->view('marketplace.privacy', ['title' => 'Privacy Policy — MarketX']);
    }

    public function terms(): Response
    {
        return response()->view('marketplace.terms', ['title' => 'Terms & Conditions — MarketX']);
    }

    public function subscribeNewsletter(Request $request): RedirectResponse
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Please enter a valid email address.');
            return redirect('/');
        }

        SqlDatabase::marketplace()
            ->prepare('INSERT IGNORE INTO newsletter_subscribers (email, subscribed_at) VALUES (:email, UTC_TIMESTAMP())')
            ->execute([':email' => $email]);

        Session::flash('success', 'Subscribed to MarketX product drops and security lab updates!');
        return redirect('/');
    }
}

