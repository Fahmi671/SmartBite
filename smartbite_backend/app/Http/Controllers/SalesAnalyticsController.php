<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Waiter;
use App\Models\WasteLog;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SalesAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $waiters = Waiter::with('user')->get();
        $waiterId = $request->query('waiter_id') ?: null;

        $salesStart = $request->query('sales_start') ?: now()->subDays(6)->toDateString();
        $salesEnd = $request->query('sales_end') ?: now()->toDateString();
        $wasteFilters = $request->validate([
            'waste_date' => 'nullable|date_format:Y-m-d',
            'waste_period' => 'nullable|in:daily,weekly,monthly',
        ]);
        $wasteDate = $wasteFilters['waste_date'] ?? today()->toDateString();
        $wastePeriod = $wasteFilters['waste_period'] ?? 'daily';
        $anchor = Carbon::parse($wasteDate)->toImmutable();
        [$wasteStart, $wasteEnd] = match ($wastePeriod) {
            'weekly' => [$anchor->startOfWeek(Carbon::MONDAY), $anchor->endOfWeek(Carbon::SUNDAY)],
            'monthly' => [$anchor->startOfMonth(), $anchor->endOfMonth()],
            default => [$anchor, $anchor],
        };
        $trendStart = $request->query('trend_start') ?: now()->subDays(6)->toDateString();
        $trendEnd = $request->query('trend_end') ?: now()->toDateString();
        $historyStart = $request->query('history_start') ?: now()->toDateString();
        $historyEnd = $request->query('history_end') ?: now()->toDateString();

        [$summaryLabels, $summaryTotals, $grossSales] = $this->salesSummary($salesStart, $salesEnd, $waiterId);
        [$topItems, $itemChartLabels, $itemChartDatasets] = $this->salesByItem($salesStart, $salesEnd, $waiterId);
        $paymentBreakdown = $this->salesByPayment($salesStart, $salesEnd, $waiterId);
        $wasteLogs = WasteLog::with('ingredient')
            ->whereBetween('LogDate', [$wasteStart->toDateString(), $wasteEnd->toDateString()])
            ->orderByDesc('LogDate')->orderBy('WasteLog_ID')->get();
        $wasteGroups = $wasteLogs->groupBy('Ingredient_ID')->sortBy(fn ($logs) => $logs->first()->ingredient?->IngredientName);
        [$dineInCount, $takeawayCount] = $this->orderTrends($trendStart, $trendEnd);
        $orderHistory = $this->orderHistory($historyStart, $historyEnd, $waiterId);

        return view('Analytics.AnalyticsDashboard', compact(
            'waiters', 'waiterId', 'salesStart', 'salesEnd', 'wasteDate', 'trendStart', 'trendEnd',
            'wastePeriod', 'wasteStart', 'wasteEnd', 'wasteGroups',
            'historyStart', 'historyEnd', 'summaryLabels', 'summaryTotals', 'grossSales',
            'topItems', 'itemChartLabels', 'itemChartDatasets', 'paymentBreakdown', 'wasteLogs',
            'dineInCount', 'takeawayCount', 'orderHistory'
        ));
    }

    private function salesSummary(string $start, string $end, ?string $waiterId): array
    {
        // One query for the whole range, grouped by date in PHP.
        $query = Payment::whereBetween('PaymentDate', [$start, $end]);
        if ($waiterId) {
            $query->whereHas('order', fn ($q) => $q->where('Waiter_User_ID', $waiterId));
        }
        $totalsByDate = $query->get()
            ->groupBy(fn ($p) => Carbon::parse($p->PaymentDate)->toDateString())
            ->map(fn ($payments) => round((float) $payments->sum('AmountPaid'), 2));

        $labels = [];
        $totals = [];
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $labels[] = $date->format('M d');
            $totals[] = $totalsByDate->get($date->toDateString(), 0.0);
        }

        return [$labels, $totals, round(array_sum($totals), 2)];
    }

    private function salesByItem(string $start, string $end, ?string $waiterId): array
    {
        $colors = ['#166534', '#84cc16', '#22c55e', '#a3e635', '#15803d'];

        $baseQuery = fn () => OrderItem::whereHas('order', function ($q) use ($start, $end, $waiterId) {
            $q->whereBetween('OrderDate', [$start, $end]);
            if ($waiterId) {
                $q->where('Waiter_User_ID', $waiterId);
            }
        });

        $topItems = $baseQuery()->with('menuItem')->get()
            ->groupBy('MenuItem_ID')
            ->map(fn ($items) => [
                'MenuItem_ID' => $items->first()->MenuItem_ID,
                'name' => $items->first()->menuItem->ItemName ?? 'Unknown',
                'total' => round((float) $items->sum('Subtotal'), 2),
            ])
            ->sortByDesc('total')
            ->take(5)
            ->values();

        $chartLabels = [];
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $chartLabels[] = $date->format('M d');
        }

        // One query for all top items across the range, grouped in PHP.
        $topItemIds = $topItems->pluck('MenuItem_ID');
        $totalsByItemAndDate = $baseQuery()
            ->whereIn('MenuItem_ID', $topItemIds)
            ->with('order:Order_ID,OrderDate')
            ->get()
            ->groupBy('MenuItem_ID')
            ->map(fn ($items) => $items->groupBy(fn ($i) => Carbon::parse($i->order->OrderDate)->toDateString())
                ->map(fn ($dayItems) => round((float) $dayItems->sum('Subtotal'), 2)));

        $chartDatasets = $topItems->values()->map(function ($item, $index) use ($start, $end, $colors, $totalsByItemAndDate) {
            $totalsByDate = $totalsByItemAndDate->get($item['MenuItem_ID'], collect());
            $data = [];
            foreach (CarbonPeriod::create($start, $end) as $date) {
                $data[] = $totalsByDate->get($date->toDateString(), 0.0);
            }

            return [
                'label' => $item['name'],
                'data' => $data,
                'backgroundColor' => $colors[$index % count($colors)],
            ];
        })->values();

        return [$topItems, $chartLabels, $chartDatasets];
    }

    private function salesByPayment(string $start, string $end, ?string $waiterId): \Illuminate\Support\Collection
    {
        $query = Payment::whereBetween('PaymentDate', [$start, $end]);
        if ($waiterId) {
            $query->whereHas('order', fn ($q) => $q->where('Waiter_User_ID', $waiterId));
        }

        return $query->get()->groupBy('PaymentMethod')->map(fn ($payments, $method) => [
            'method' => $method,
            'count' => $payments->count(),
            'amount' => round((float) $payments->sum('AmountPaid'), 2),
        ])->values();
    }

    private function orderTrends(string $start, string $end): array
    {
        $dineIn = Order::whereBetween('OrderDate', [$start, $end])->where('OrderType', 'Dine-in')->count();
        $takeaway = Order::whereBetween('OrderDate', [$start, $end])->where('OrderType', 'Takeaway')->count();

        return [$dineIn, $takeaway];
    }

    // Builds the order history list with payment and item details.
    private function orderHistory(string $start, string $end, ?string $waiterId): \Illuminate\Support\Collection
    {
        $query = Order::with(['waiter.user', 'orderItems.menuItem', 'payments'])
            ->whereBetween('OrderDate', [$start, $end]);
        if ($waiterId) {
            $query->where('Waiter_User_ID', $waiterId);
        }

        return $query->orderByDesc('OrderDate')->orderByDesc('OrderTime')->get()->map(function ($order) {
            $itemsSummary = $order->orderItems->map(fn ($i) => $i->Quantity.'x '.($i->menuItem->ItemName ?? 'Unknown'))->implode(', ');

            $payments = $order->payments->map(function ($payment) use ($order) {
                return [
                    'method' => $payment->PaymentMethod,
                    'amount' => (float) $payment->AmountPaid,
                    'dateTime' => Carbon::parse($payment->PaymentDate)->format('M d').', '.$payment->PaymentTime,
                    'items' => $order->orderItems->map(fn ($i) => [
                        'name' => $i->menuItem->ItemName ?? 'Unknown',
                        'qty' => $i->Quantity,
                        'price' => $i->Quantity > 0 ? round((float) $i->Subtotal / $i->Quantity, 2) : 0,
                    ]),
                ];
            });

            return [
                'Order_ID' => $order->Order_ID,
                'dateTime' => Carbon::parse($order->OrderDate)->format('M d').', '.$order->OrderTime,
                'waiterName' => $order->waiter->user->User_FullName ?? 'Unknown',
                'itemsSummary' => $itemsSummary,
                'total' => (float) $order->TotalAmount,
                'status' => $order->OrderStatus,
                'payments' => $payments,
            ];
        });
    }
}
