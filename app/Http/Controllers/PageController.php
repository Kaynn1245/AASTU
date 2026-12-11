<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function about()
    {
        return $this->page('ABOUT US', [
            config('app.name') . ' is a Vietnamese streetwear label focused on heavyweight fabrics, relaxed fits and minimal design.',
            'Every piece is designed in Vietnam and made in small batches.',
        ]);
    }

    public function contact()
    {
        return $this->page('CONTACT', [
            'Email: ilussion132@gmail.com',
            'Phone: +84 096 698 2945',
            'Address: Ho Chi Minh City, Vietnam',
            'Open Monday to Saturday, 9:00 to 18:00.',
        ]);
    }

    public function policy()
    {
        return $this->page('POLICY', [
            'Shipping: orders are processed within 1-2 business days. Delivery takes 2-5 days inside Vietnam.',
            'Exchanges: unworn items with tags can be exchanged within 7 days of delivery.',
            'Sold out items are not restocked unless announced.',
        ]);
    }

    public function payment()
    {
        return $this->page('PAYMENT METHOD', [
            'Cash on Delivery: pay in cash when your order arrives.',
            'Bank Transfer: transfer details are shown after you place your order.',
            'Online card payments are not available yet.',
        ]);
    }

    private function page(string $title, array $lines)
    {
        return view('pages.text', compact('title', 'lines'));
    }
}