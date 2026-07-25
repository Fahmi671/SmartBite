<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;

// Scopes order lookups to the logged-in Waiter's own orders.
trait OwnsOrder
{
    private function ownedOrder(string $id): Order
    {
        return Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->firstOrFail();
    }
}
