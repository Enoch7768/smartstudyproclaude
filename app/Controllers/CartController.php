<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\CartService;
use RuntimeException;

final class CartController extends Controller
{
    public function show(Request $r): Response
    {
        $cart = new CartService();
        $lines = $cart->lines();
        page_title('Your cart');
        \App\Core\View::set('noindex', true);
        return $this->view('public/cart', ['lines' => $lines, 'totals' => $cart->totals($lines)]);
    }

    public function add(Request $r): Response
    {
        $type = (string) $r->post('item_type');
        $id = (int) $r->post('item_id');
        $access = $r->post('access_type') ? (string) $r->post('access_type') : null;
        $back = safe_next((string) $r->post('back', '/cart'));
        if (!in_array($type, ['course', 'product'], true) || $id < 1) {
            flash('error', 'That item could not be added.');
            return $this->redirect($back);
        }
        try {
            (new CartService())->add($type, $id, $access, (int) $r->post('quantity', 1));
            flash('success', 'Added to your cart.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect($back);
        }
        return $this->redirect('/cart');
    }

    public function update(Request $r): Response
    {
        try {
            (new CartService())->update((int) $r->post('item_id'), (int) $r->post('quantity', 1));
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/cart');
    }

    public function remove(Request $r): Response
    {
        (new CartService())->remove((int) $r->post('item_id'));
        flash('success', 'Item removed.');
        return $this->redirect('/cart');
    }
}
