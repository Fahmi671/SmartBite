<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Waiter;
use App\Models\WasteLog;
use App\Support\WorkingDay;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// The manager's Analytics page: sales, waste, order trends and order history.
class SalesAnalyticsController extends Controller
{
    // Reads the chosen dates and waiter, then collects the data for every part of the page.
    public function index(Request $request)
    {
        $waiters = Waiter::with('user')->get();
        $waiterId = $request->query('waiter_id') ?: null;

        // A wrong or missing date in the address falls back to the default.
        $date = fn (string $key, Carbon $default) => validator($request->query(), [$key => 'required|date_format:Y-m-d'])->passes()
            ? $request->query($key) : $default->toDateString();
        $today = WorkingDay::today();
        // The start and end date of one report. Sorting puts them right if they were chosen the wrong way round.
        $period = function (string $report, Carbon $defaultStart) use ($date, $today) {
            $dates = [$date("{$report}_start", $defaultStart), $date("{$report}_end", $today)];
            sort($dates);

            return $dates;
        };

        [$salesStart, $salesEnd] = $period('sales', $today->copy()->subDays(6));
        $wasteDate = $date('waste_date', $today);
        $wastePeriod = in_array($request->query('waste_period'), ['weekly', 'monthly'], true) ? $request->query('waste_period') : 'daily';
        $anchor = Carbon::parse($wasteDate)->toImmutable();
        [$wasteStart, $wasteEnd] = match ($wastePeriod) {
            'weekly' => [$anchor->startOfWeek(Carbon::MONDAY), $anchor->endOfWeek(Carbon::SUNDAY)],
            'monthly' => [$anchor->startOfMonth(), $anchor->endOfMonth()],
            default => [$anchor, $anchor],
        };
        [$trendStart, $trendEnd] = $period('trend', $today->copy()->subDays(6));
        [$historyStart, $historyEnd] = $period('history', $today);

        $payments = $this->paymentsByDay($salesStart, $salesEnd, $waiterId);
        [$summaryLabels, $summaryTotals, $grossSales] = $this->salesSummary($payments, $salesStart, $salesEnd);
        [$topItems, $itemChartLabels, $itemChartDatasets] = $this->salesByItem($salesStart, $salesEnd, $waiterId);
        $paymentBreakdown = $this->salesByPayment($payments);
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

    // Payments added up by the database for each working day and payment method.
    private function paymentsByDay(string $start, string $end, ?string $waiterId): Collection
    {
        $day = WorkingDay::column('Payment');

        return DB::table('Payment')->whereBetween($day, [$start, $end])
            ->when($waiterId, fn ($q) => $q->whereIn('Order_ID', Order::where('Waiter_User_ID', $waiterId)->select('Order_ID')))
            ->selectRaw($day->getValue(DB::getQueryGrammar()).' AS day, "PaymentMethod" AS method, COUNT(*) AS count, SUM("AmountPaid") AS amount')
            ->groupBy($day, 'PaymentMethod')->orderBy('PaymentMethod')->get();
    }

    // Total sales for each day, and for the whole period.
    private function salesSummary(Collection $payments, string $start, string $end): array
    {
        $totalsByDate = $payments->groupBy('day')->map(fn ($rows) => round((float) $rows->sum('amount'), 2));

        $labels = [];
        $totals = [];
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $labels[] = $date->format('M d');
            $totals[] = $totalsByDate->get($date->toDateString(), 0.0);
        }

        return [$labels, $totals, round(array_sum($totals), 2)];
    }

    // The 5 menu items with the highest sales, and their sales for each day.
    private function salesByItem(string $start, string $end, ?string $waiterId): array
    {
        $colors = ['#166534', '#84cc16', '#22c55e', '#a3e635', '#15803d'];
        $day = WorkingDay::column('Order');

        // The database adds up the sales of each item for each working day.
        $salesByItem = DB::table('OrderItem')
            ->join('Order', 'Order.Order_ID', '=', 'OrderItem.Order_ID')
            ->join('MenuItem', 'MenuItem.MenuItem_ID', '=', 'OrderItem.MenuItem_ID')
            ->whereBetween($day, [$start, $end])
            ->when($waiterId, fn ($q) => $q->where('Order.Waiter_User_ID', $waiterId))
            ->selectRaw('"MenuItem"."MenuItem_ID" AS id, "MenuItem"."ItemName" AS name, '.$day->getValue(DB::getQueryGrammar()).' AS day, SUM("Subtotal") AS total')
            ->groupBy('MenuItem.MenuItem_ID', 'MenuItem.ItemName', $day)->orderBy('MenuItem.MenuItem_ID')
            ->get()->groupBy('id');

        $topItems = $salesByItem->map(fn ($days, $id) => [
            'MenuItem_ID' => $id,
            'name' => $days->first()->name,
            'total' => round((float) $days->sum('total'), 2),
        ])->sortByDesc('total')->take(5)->values();

        $chartLabels = [];
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $chartLabels[] = $date->format('M d');
        }

        $chartDatasets = $topItems->map(function ($item, $index) use ($start, $end, $colors, $salesByItem) {
            $totalsByDate = $salesByItem[$item['MenuItem_ID']]->pluck('total', 'day');
            $data = [];
            foreach (CarbonPeriod::create($start, $end) as $date) {
                $data[] = round((float) $totalsByDate->get($date->toDateString(), 0), 2);
            }

            return [
                'label' => $item['name'],
                'data' => $data,
                'backgroundColor' => $colors[$index],
            ];
        });

        return [$topItems, $chartLabels, $chartDatasets];
    }

    // Number of payments and total amount for each payment method.
    private function salesByPayment(Collection $payments): Collection
    {
        return $payments->groupBy('method')->map(fn ($rows, $method) => [
            'method' => $method,
            'count' => $rows->sum('count'),
            'amount' => round((float) $rows->sum('amount'), 2),
        ])->values();
    }

    // Number of dine-in and takeaway orders, without cancelled orders.
    private function orderTrends(string $start, string $end): array
    {
        $dineIn = Order::whereBetween(WorkingDay::column('Order'), [$start, $end])->where('OrderType', 'Dine-in')->where('OrderStatus', '!=', 'Cancelled')->count();
        $takeaway = Order::whereBetween(WorkingDay::column('Order'), [$start, $end])->where('OrderType', 'Takeaway')->where('OrderStatus', '!=', 'Cancelled')->count();

        return [$dineIn, $takeaway];
    }

    // Builds the order history list with payment and item details, 50 orders on each page.
    private function orderHistory(string $start, string $end, ?string $waiterId): LengthAwarePaginator
    {
        $query = Order::with(['waiter.user', 'orderItems.menuItem', 'payments.itemAllocations'])
            ->whereBetween(WorkingDay::column('Order'), [$start, $end]);
        if ($waiterId) {
            $query->where('Waiter_User_ID', $waiterId);
        }

        $orders = $query->orderByDesc('OrderDate')->orderByDesc('OrderTime')->orderByDesc('Order_ID')
            ->paginate(50, pageName: 'history_page')->withQueryString()->appends('category', 'history');

        return $orders->through(function ($order) {
            $itemsSummary = $order->orderItems->map(fn ($i) => $i->Quantity.'x '.($i->menuItem->ItemName ?? 'Unknown'))->implode(', ');

            $payments = $order->payments->map(function ($payment) use ($order) {
                // Older payments have no item breakdown, so those list the whole order.
                $paid = $payment->itemAllocations->pluck('QuantityPaid', 'OrderItem_ID');
                $items = $paid->isEmpty() ? $order->orderItems : $order->orderItems->whereIn('OrderItem_ID', $paid->keys());

                return [
                    'method' => $payment->PaymentMethod,
                    'amount' => (float) $payment->AmountPaid,
                    'dateTime' => Carbon::parse($payment->PaymentDate)->format('M d').', '.$payment->PaymentTime,
                    'itemized' => $paid->isNotEmpty(),
                    'items' => $items->values()->map(fn ($i) => [
                        'name' => $i->menuItem->ItemName ?? 'Unknown',
                        'qty' => (int) ($paid[$i->OrderItem_ID] ?? $i->Quantity),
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
