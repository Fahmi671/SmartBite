<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\IngredientStock;
use App\Support\WorkingDay;

class DashboardController extends Controller
{
    public function index()
    {
        $todaysPayments = Payment::where(WorkingDay::column('Payment'), WorkingDay::today()->toDateString())->get();
        $todaysSales = (float) $todaysPayments->sum('AmountPaid');
        $todaysTransactionCount = $todaysPayments->count();

        $levels = IngredientStock::currentLevels();
        $lowStockCount = Ingredient::get()->filter(function ($ingredient) use ($levels) {
            $stock = $levels->get($ingredient->Ingredient_ID);

            return $stock !== null && (float) $stock < (float) $ingredient->MinimumTrigger;
        })->count();

        $activeStaffCount = User::where('User_Status', 'Active')->count();
        $openOrdersCount = Order::where('OrderStatus', 'Open')->count();

        return view('Homepage.ManagerHomepage', compact(
            'todaysSales', 'todaysTransactionCount', 'lowStockCount', 'activeStaffCount', 'openOrdersCount'
        ));
    }
}
