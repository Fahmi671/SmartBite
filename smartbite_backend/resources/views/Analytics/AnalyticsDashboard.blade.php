@use('App\Support\IngredientStock')
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager — Analytics</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --green-900: #14532d;
            --green-800: #166534;
            --green-700: #15803d;
            --green-600: #16a34a;
            --lime-500: #84cc16;
            --lime-400: #a3e635;
            --cream: #f5f7f0;
            --card: #ffffff;
            --card-cream: #fbfcf7;
            --ink: #1a2e22;
            --muted: #5f6b62;
            --border: #e4e8df;
            --shadow-sm: 0 1px 3px rgba(20,50,30,.06);
            --shadow-md: 0 8px 24px rgba(20,50,30,.08);
            --nav-h: 64px;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter',sans-serif;
            background: var(--cream);
            color: var(--ink);
        }

        .topnav {
            position: sticky;
            top: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            gap: 20px;
            height: var(--nav-h);
            background: #fff;
            border-bottom: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            padding: 0 24px;
        }
        .topnav .brand {
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }
        .topnav .brand img {
            height: 34px;
            object-fit: contain;
        }
        .nav-pills {
            display: flex;
            align-items: center;
            gap: 6px;
            overflow-x: auto;
            flex: 1;
            scrollbar-width: none;
        }
        .nav-pills::-webkit-scrollbar {
            display: none;
        }
        .nav-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            text-decoration: none;
            color: var(--green-800);
            font-weight: 600;
            font-size: .9rem;
            padding: 8px 16px;
            border-radius: 999px;
            transition: .15s;
        }
        .nav-pill svg {
            width: 18px;
            height: 18px;
        }
        .nav-pill:hover {
            background: #eef3e8;
        }
        .nav-pill.active {
            background: var(--green-800);
            color: #fff;
        }
        .logout-btn {
            flex-shrink: 0;
            background: #fff;
            border: 1px solid var(--border);
            color: var(--green-800);
            padding: 8px 18px;
            border-radius: 999px;
            font-weight: 600;
            font-size: .9rem;
            cursor: pointer;
            transition: .15s;
        }
        .logout-btn:hover {
            background: #eef3e8;
        }

        .page {
            max-width: 1180px;
            margin: 0 auto;
            padding: 32px 24px;
        }
        .page-head {
            background: linear-gradient(135deg,#14532d 0%,#166534 55%,#15803d 100%);
            border-radius: 20px;
            color: #fff;
            padding: 26px 32px;
            margin-bottom: 26px;
            position: relative;
            overflow: hidden;
        }
        .page-head::after {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 90% 130%, rgba(163,230,53,.30), transparent 55%);
            pointer-events: none;
        }
        .page-head h1 {
            font-size: 1.5rem;
            font-weight: 700;
            position: relative;
        }
        .page-head p {
            color: rgba(255,255,255,.82);
            font-size: .92rem;
            margin-top: 4px;
            position: relative;
        }

        .card {
            background: var(--card);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            padding: 24px;
            border: 1px solid var(--border);
        }

        .filters-row {
            display: flex;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .filter-select {
            padding: 10px 16px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--card);
            font-family: 'Inter',sans-serif;
            font-size: .9rem;
            color: var(--ink);
            outline: none;
            cursor: pointer;
        }
        .filter-select:focus {
            border-color: var(--green-600);
        }
        .btn-choose {
            background: var(--green-800);
            padding: 10px 18px;
            border-radius: 10px;
            color: #fff;
            border: none;
            font-weight: 600;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
        }
        .btn-choose:hover {
            background: var(--green-900);
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 24px;
            color: var(--ink);
        }
        .category-section {
            display: none;
        }
        .category-section.active {
            display: block;
        }
        .view-section {
            display: none;
            animation: fadeIn .3s ease-in-out;
        }
        .view-section.active {
            display: block;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .sales-item-layout {
            display: flex;
            gap: 32px;
            flex-wrap: wrap;
        }
        .top-items-list {
            flex: 0 0 300px;
        }
        .top-items-list ul {
            list-style: none;
        }
        .top-items-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }
        .item-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: .9rem;
        }
        .color-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }
        .item-price {
            font-weight: 600;
            font-size: .9rem;
        }
        .chart-area {
            flex: 1;
            min-width: 280px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        .data-table th {
            text-align: left;
            padding: 16px;
            font-weight: 600;
            color: var(--muted);
            font-size: .85rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            border-bottom: 2px solid var(--border);
        }
        .data-table td {
            padding: 16px;
            font-size: .95rem;
            border-bottom: 1px solid var(--border);
        }
        .data-table tr:last-child td {
            border-bottom: none;
        }
        .empty-note {
            text-align: center;
            padding: 40px 20px;
            color: var(--muted);
            font-size: .95rem;
        }
    </style>
</head>
<body>

    <header class="topnav">
        <a href="/dashboard" class="brand" style="font-weight:800;font-size:1.15rem;color:var(--green-800);text-decoration:none;letter-spacing:-.01em;">SmartBite</a>
        <nav class="nav-pills">
            <a href="/dashboard" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>Home</a>
            <a href="/menu/items" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>Menu</a>
            <a href="/inventory" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>Inventory</a>
            <a href="/staff" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>Staff</a>
            <a href="/demand-prediction" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qr-payment" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        @include('Auth.LogoutButton')
    </header>

    <div class="page">
        <div class="page-head">
            <h1>Sales &amp; Waste Analytics</h1>
            <p>Review sales, top-selling items, kitchen waste and order history.</p>
        </div>

        <!-- Filters -->
        <div class="filters-row">
            <select class="filter-select" id="categorySelector">
                <option value="sales">Sales and Revenue</option>
                <option value="waste">Waste Analysis</option>
                <option value="trend">Order Trends</option>
                <option value="history">Order History Log</option>
            </select>

            <select class="filter-select" id="waiterSelector">
                <option value="">All Waiters</option>
                @foreach ($waiters as $waiter)
                    <option value="{{ $waiter->User_ID }}" @selected($waiterId === $waiter->User_ID)>{{ $waiter->user->User_FullName ?? $waiter->User_ID }}</option>
                @endforeach
            </select>

            <select class="filter-select" id="viewSelector">
                <option value="summary">Sales Summary</option>
                <option value="item">Sales by Item</option>
                <option value="payment">Sales by Payment Type</option>
            </select>

            <div id="dateRangeSelector" style="display:none; flex-wrap:wrap; align-items:center; gap:8px;">
                <select id="salesShortcut" class="filter-select" aria-label="Sales date shortcut">
                    <option value="">Custom dates</option>
                    <option data-start="{{ \App\Support\WorkingDay::today()->toDateString() }}" data-end="{{ \App\Support\WorkingDay::today()->toDateString() }}">Today</option>
                    <option data-start="{{ \App\Support\WorkingDay::today()->startOfWeek(1)->toDateString() }}" data-end="{{ \App\Support\WorkingDay::today()->endOfWeek(0)->toDateString() }}">This week</option>
                    <option data-start="{{ \App\Support\WorkingDay::today()->startOfMonth()->toDateString() }}" data-end="{{ \App\Support\WorkingDay::today()->endOfMonth()->toDateString() }}">This month</option>
                </select>
                <input type="date" class="filter-select" id="rangeStart" style="min-width:auto; padding:9px;">
                <span style="color:var(--muted); font-size:.9rem;">to</span>
                <input type="date" class="filter-select" id="rangeEnd" style="min-width:auto; padding:9px;">
                <button class="btn-choose" onclick="applyDateRange()">Choose</button>
            </div>

            <div id="wasteFilters" style="display:none; flex-wrap:wrap; align-items:center; gap:8px;">
                <select class="filter-select" id="wastePeriod" aria-label="Waste report period">
                    @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'] as $value => $label)
                        <option value="{{ $value }}" @selected($wastePeriod === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="date" class="filter-select" id="wasteDate" aria-label="Date within the waste reporting period" value="{{ $wasteDate }}">
                <button class="btn-choose" onclick="applyWasteFilters()">Choose</button>
            </div>
        </div>

        <!-- CATEGORY: Sales & Revenue -->
        <div id="category-sales" class="category-section active">
            <!-- VIEW 1: Sales Summary -->
            <div id="view-summary" class="view-section active">
                <div class="card">
                    <div style="margin-bottom:24px;">
                        <p style="color:var(--muted); font-size:.9rem;">Gross sales ({{ $salesStart }} to {{ $salesEnd }})</p>
                        <h2 style="font-size:1.5rem; font-weight:700;">RM{{ number_format($grossSales, 2) }}</h2>
                    </div>
                    @if ($grossSales > 0)
                        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid var(--green-700); width:120px; padding-bottom:8px; margin-bottom:24px;">
                            <span style="font-size:.85rem; font-weight:500;">Gross sales</span>
                        </div>
                        <div style="height:300px; width:100%;">
                            <canvas id="summaryChart"></canvas>
                        </div>
                    @else
                        <p class="empty-note">No data available</p>
                    @endif
                </div>
            </div>

            <!-- VIEW 2: Sales by Item -->
            <div id="view-item" class="view-section">
                <div class="card sales-item-layout">
                    @if ($topItems->isEmpty())
                        <p class="empty-note" style="width:100%;">No data available</p>
                    @else
                        <div class="top-items-list">
                            <div style="display:flex; justify-content:space-between; margin-bottom:16px; font-size:.85rem; font-weight:600; color:var(--muted);">
                                <span>Top {{ $topItems->count() }} items</span>
                                <span>Net sales</span>
                            </div>
                            <ul>
                                @foreach ($topItems as $index => $item)
                                    <li>
                                        <div class="item-info"><div class="color-dot" style="background:{{ ['#166534', '#84cc16', '#22c55e', '#a3e635', '#15803d'][$index % 5] }};"></div><span>{{ $item['name'] }}</span></div>
                                        <span class="item-price">RM{{ number_format($item['total'], 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="chart-area">
                            <div style="display:flex; justify-content:space-between; margin-bottom:16px;">
                                <span style="font-size:.85rem; font-weight:600; color:var(--muted);">Sales by item chart</span>
                            </div>
                            <div style="height:300px; width:100%;">
                                <canvas id="itemChart"></canvas>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- VIEW 3: Sales by Payment Type -->
            <div id="view-payment" class="view-section">
                <div class="card">
                    <div style="border:1px solid var(--border); border-radius:12px; overflow:hidden;">
                        @if ($paymentBreakdown->isEmpty())
                            <p class="empty-note">No data available</p>
                        @else
                            <table class="data-table" style="margin-top:0;">
                                <thead style="background:#f1f5ec;">
                                    <tr>
                                        <th>Payment type</th>
                                        <th>Payment transactions</th>
                                        <th>Payment amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($paymentBreakdown as $row)
                                        <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                            <td>{{ $row['method'] }}</td><td>{{ $row['count'] }}</td><td>RM{{ number_format($row['amount'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr style="font-weight:700;">
                                        <td>Total</td>
                                        <td>{{ $paymentBreakdown->sum('count') }}</td>
                                        <td>RM{{ number_format($paymentBreakdown->sum('amount'), 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- CATEGORY: Waste Analysis -->
        <div id="category-waste" class="category-section" style="display:none;">
            <div class="card">
                <h3 class="card-title">{{ ucfirst($wastePeriod) }} Waste Log · {{ $wasteStart->format('j M Y') }}@if ($wastePeriod !== 'daily') – {{ $wasteEnd->format('j M Y') }}@endif</h3>
                @if ($wastePeriod !== 'daily' && $wasteGroups->isNotEmpty())
                    <h4>Total waste by ingredient</h4>
                    <table class="data-table" style="margin-bottom:24px;">
                        <thead><tr><th>Ingredient</th><th>Total wasted</th><th>Entries</th></tr></thead>
                        <tbody>
                            @foreach ($wasteGroups as $ingredientId => $entries)
                                @php($ingredient = $entries->first()->ingredient)
                                <tr>
                                    <td>{{ $ingredient?->IngredientName ?? $ingredientId }}</td>
                                    <td>{{ IngredientStock::format($entries->sum('QuantityWaste'), $ingredient?->UnitOfMeasure) }} {{ $ingredient?->UnitOfMeasure }}</td>
                                    <td>{{ $entries->count() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <h4 style="margin-bottom:12px;">Kitchen waste entries</h4>
                @endif
                <div style="border:1px solid var(--border); border-radius:12px; overflow:hidden;">
                    @if ($wasteLogs->isEmpty())
                        <p class="empty-note">No kitchen waste was logged for this period.</p>
                    @else
                        <table class="data-table" style="margin-top:0;">
                            <thead style="background:#f1f5ec;">
                                <tr>@if ($wastePeriod !== 'daily')<th>Date</th>@endif<th>Ingredient</th><th>Amount Wasted</th><th>Reason</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($wasteLogs as $log)
                                    <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                        @if ($wastePeriod !== 'daily')<td>{{ $log->LogDate->format('j M Y') }}</td>@endif
                                        <td>{{ $log->ingredient->IngredientName ?? 'Unknown' }}</td>
                                        <td>{{ IngredientStock::format($log->QuantityWaste, $log->ingredient?->UnitOfMeasure) }} {{ $log->ingredient->UnitOfMeasure ?? '' }}</td>
                                        <td>{{ $log->Reason }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>

        <!-- CATEGORY: Order Trends -->
        <div id="category-trend" class="category-section" style="display:none;">
            <div class="card" style="max-width:500px; margin:0 auto;">
                <h3 class="card-title">Dine-In vs Takeaway ({{ $trendStart }} to {{ $trendEnd }})</h3>
                @if ($dineInCount + $takeawayCount > 0)
                    <div style="height:300px; width:100%;">
                        <canvas id="trendChart"></canvas>
                    </div>
                @else
                    <p class="empty-note">No data available</p>
                @endif
            </div>
        </div>

        <!-- CATEGORY: Order History -->
        <div id="category-history" class="category-section" style="display:none;">
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 class="card-title" style="margin-bottom:0;">Full Order Data ({{ $historyStart }} to {{ $historyEnd }})</h3>
                </div>
                <div style="border:1px solid var(--border); border-radius:12px; overflow:hidden;">
                    @if ($orderHistory->isEmpty())
                        <p class="empty-note">No data available</p>
                    @else
                        <table class="data-table" style="margin-top:0;">
                            <thead style="background:#f1f5ec;">
                                <tr>
                                    <th>Order ID</th><th>Date/Time</th><th>Waiter</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orderHistory as $order)
                                    <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                        <td style="font-weight:600;">{{ $order['Order_ID'] }}</td>
                                        <td>{{ $order['dateTime'] }}</td>
                                        <td>{{ $order['waiterName'] }}</td>
                                        <td>{{ $order['itemsSummary'] }}</td>
                                        <td>RM{{ number_format($order['total'], 2) }}</td>
                                        <td><span style="background:{{ ['Paid' => '#dcfce7', 'Cancelled' => '#fee2e2'][$order['status']] ?? '#fef9c3' }}; color:{{ ['Paid' => '#166534', 'Cancelled' => '#dc2626'][$order['status']] ?? '#854d0e' }}; padding:4px 8px; border-radius:999px; font-size:.75rem; font-weight:600;">{{ $order['status'] }}</span></td>
                                        <td>
                                            @if (count($order['payments']) === 0)
                                                <span style="color:var(--muted); font-size:.85rem;">No payment</span>
                                            @else
                                                <a href="#" onclick="showReceiptEntry(@js($order['Order_ID']), @js($order['waiterName']), @js($order['status']), @js($order['payments'])); return false;" style="color:var(--green-700); font-weight:600; text-decoration:none;">
                                                    {{ count($order['payments']) > 1 ? 'View Payments ('.count($order['payments']).')' : 'Receipt' }}
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if ($orderHistory->hasPages())
                            <div style="display:flex; align-items:center; justify-content:flex-end; gap:12px; margin-top:16px;">
                                <span>Page {{ $orderHistory->currentPage() }} of {{ $orderHistory->lastPage() }} ({{ number_format($orderHistory->total()) }} orders)</span>
                                @if (! $orderHistory->onFirstPage())
                                    <a class="btn-choose" style="text-decoration:none;" href="{{ $orderHistory->previousPageUrl() }}">Previous</a>
                                @endif
                                @if ($orderHistory->hasMorePages())
                                    <a class="btn-choose" style="text-decoration:none;" href="{{ $orderHistory->nextPageUrl() }}">Next</a>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div id="receiptModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:60; flex-direction:column; align-items:center; justify-content:center;">
        <div style="background:white; border-radius:16px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); width:100%; max-width:450px; overflow:hidden; position:relative;">
            <button onclick="closeReceipt()" style="position:absolute; top:16px; right:16px; color:#6b7280; background:none; border:none; cursor:pointer;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
            <div style="padding:32px 32px 16px; border-bottom:1px solid #e5e7eb; text-align:center;">
                <div style="font-weight:800; font-size:1.35rem; color:#166534; margin-bottom:8px;">SmartBite</div>
                <h2 style="font-size:1.125rem; font-weight:700; color:#1f2937; text-transform:uppercase; letter-spacing:0.1em; margin-bottom:4px;">Receipt</h2>
                <p style="font-size:0.875rem; color:#6b7280; margin-top:4px;" id="receiptOrderId">#ORD-000</p>
                <p style="font-size:0.75rem; color:#9ca3af;" id="receiptDateTime">Date, Time</p>
            </div>
            <div style="padding:32px 32px 16px; background:#f9fafb;">
                <div style="display:flex; justify-content:space-between; font-size:0.875rem; color:#4b5563; margin-bottom:8px;">
                    <span>Waiter: <strong id="receiptWaiter" style="color:#1f2937;">Name</strong></span>
                    <span>Status: <strong id="receiptStatus" style="color:#16a34a;">Completed</strong></span>
                </div>
                <div style="font-size:0.875rem; color:#4b5563; margin-bottom:24px; padding-bottom:16px; border-bottom:1px dashed #d1d5db;">
                    Payment Method: <strong id="receiptMethod" style="color:#1f2937;">Cash</strong>
                </div>
                <h3 style="font-size:.875rem;" id="receiptItemsTitle">Items paid</h3>
                <div style="margin-bottom:24px;" id="receiptItems"></div>
                <div style="border-top:1px solid #d1d5db; padding-top:16px; display:flex; flex-direction:column; gap:8px; font-size:0.875rem; color:#4b5563;">
                    <div style="display:flex; justify-content:space-between; font-size:1.125rem; font-weight:700; color:#1f2937;"><span>Amount paid</span><span id="receiptTotal">RM0.00</span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment History Modal -->
    <div id="paymentHistoryModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:60; flex-direction:column; align-items:center; justify-content:center;">
        <div style="background:white; border-radius:16px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); width:100%; max-width:450px; overflow:hidden; position:relative;">
            <button onclick="closePaymentHistory()" style="position:absolute; top:16px; right:16px; color:#6b7280; background:none; border:none; cursor:pointer;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
            <div style="padding:32px 32px 16px; border-bottom:1px solid #e5e7eb;">
                <h2 style="font-size:1.125rem; font-weight:700; color:#1f2937; margin-bottom:4px;">Payment History</h2>
                <p style="font-size:0.875rem; color:#6b7280;" id="historyOrderId">#ORD-000</p>
            </div>
            <div style="padding:24px 32px 32px; background:#f9fafb;" id="paymentHistoryList"></div>
        </div>
    </div>

    <script>
        let openedFromHistory = false;

        function showReceiptEntry(orderId, waiter, status, payments) {
            if (payments.length === 1) {
                const p = payments[0];
                showReceipt(orderId, p.dateTime, waiter, status, p.items, p.amount, p.method, p.itemized);
            } else {
                showPaymentHistory(orderId, waiter, status, payments);
            }
        }

        let currentHistoryPayments = [];
        let currentHistoryMeta = {};

        function showPaymentHistory(orderId, waiter, status, payments) {
            currentHistoryPayments = payments;
            currentHistoryMeta = { orderId, waiter, status };

            document.getElementById('historyOrderId').textContent = orderId;

            let rowsHtml = '';
            payments.forEach((p, index) => {
                const amount = p.amount;
                rowsHtml += `
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:14px 0; border-bottom:1px solid #e5e7eb;">
                        <div>
                            <div style="font-size:0.9rem; font-weight:600; color:#1f2937;">Payment ${index + 1} &middot; ${p.method}</div>
                            <div style="font-size:0.75rem; color:#9ca3af; margin-top:2px;">${p.dateTime}</div>
                        </div>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <span style="font-weight:700; color:#166534;">RM${amount.toFixed(2)}</span>
                            <button onclick="viewPaymentReceipt(${index})" style="background:#166534; color:#fff; border:none; padding:6px 14px; border-radius:8px; font-size:0.8rem; font-weight:600; cursor:pointer;">View</button>
                        </div>
                    </div>`;
            });
            document.getElementById('paymentHistoryList').innerHTML = rowsHtml;

            document.getElementById('paymentHistoryModal').style.display = 'flex';
        }

        function viewPaymentReceipt(index) {
            const p = currentHistoryPayments[index];
            document.getElementById('paymentHistoryModal').style.display = 'none';
            openedFromHistory = true;
            showReceipt(currentHistoryMeta.orderId, p.dateTime, currentHistoryMeta.waiter, currentHistoryMeta.status, p.items, p.amount, p.method, p.itemized);
        }

        function closePaymentHistory() {
            document.getElementById('paymentHistoryModal').style.display = 'none';
        }

        function showReceipt(orderId, dateTime, waiter, status, items, total, method, itemized) {
            document.getElementById('receiptModal').style.display = 'flex';
            document.getElementById('receiptOrderId').textContent = orderId;
            document.getElementById('receiptDateTime').textContent = dateTime;
            document.getElementById('receiptWaiter').textContent = waiter;
            document.getElementById('receiptStatus').textContent = status;
            document.getElementById('receiptStatus').style.color = (status === 'Paid') ? '#16a34a' : '#ca8a04';
            document.getElementById('receiptMethod').textContent = method || 'Cash';

            document.getElementById('receiptItemsTitle').textContent = itemized ? 'Items paid' : 'Items on the order';

            let itemsHtml = '';
            items.forEach(item => {
                let itemTotal = item.qty * item.price;
                itemsHtml += `
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px;">
                        <div style="display:flex; gap:8px; font-size:0.875rem; color:#1f2937;">
                            <span style="font-weight:500;">${item.qty}x</span>
                            <span class="receipt-item-name"></span>
                        </div>
                        <span style="font-size:0.875rem; color:#4b5563;">RM${itemTotal.toFixed(2)}</span>
                    </div>`;
            });
            document.getElementById('receiptItems').innerHTML = itemsHtml;
            document.querySelectorAll('#receiptItems .receipt-item-name').forEach((label, i) => label.textContent = items[i].name);
            document.getElementById('receiptTotal').textContent = 'RM' + total.toFixed(2);
        }

        function closeReceipt() {
            document.getElementById('receiptModal').style.display = 'none';
            if (openedFromHistory) {
                openedFromHistory = false;
                document.getElementById('paymentHistoryModal').style.display = 'flex';
            }
        }

        // Build a URL from current filter state, only overriding the date
        // params relevant to whichever category is currently selected.
        function applyDateRange() {
            const params = new URLSearchParams(window.location.search);
            const category = document.getElementById('categorySelector').value;
            const waiterId = document.getElementById('waiterSelector').value;
            const start = document.getElementById('rangeStart').value;
            const end = document.getElementById('rangeEnd').value;

            params.delete('history_page'); // new filters start at page 1
            params.set('category', category);
            params.set('view', document.getElementById('viewSelector').value);
            if (waiterId) { params.set('waiter_id', waiterId); } else { params.delete('waiter_id'); }

            if (start && end) {
                if (category === 'sales') { params.set('sales_start', start); params.set('sales_end', end); }
                else if (category === 'trend') { params.set('trend_start', start); params.set('trend_end', end); }
                else if (category === 'history') { params.set('history_start', start); params.set('history_end', end); }
            }

            window.location.href = '{{ url('/analytics') }}?' + params.toString();
        }

        function applyWasteFilters() {
            const params = new URLSearchParams(window.location.search);
            params.set('category', 'waste');
            params.set('waste_date', document.getElementById('wasteDate').value);
            params.set('waste_period', document.getElementById('wastePeriod').value);
            window.location.href = '{{ url('/analytics') }}?' + params.toString();
        }

        document.addEventListener('DOMContentLoaded', function() {
            const categorySelector = document.getElementById('categorySelector');
            const subViewSelector = document.getElementById('viewSelector');
            const waiterSelector = document.getElementById('waiterSelector');
            const dateRangeSelector = document.getElementById('dateRangeSelector');
            const wasteFilters = document.getElementById('wasteFilters');
            const rangeStart = document.getElementById('rangeStart');
            const rangeEnd = document.getElementById('rangeEnd');
            const shortcut = document.getElementById('salesShortcut');
            shortcut.addEventListener('change', () => {
                const period = shortcut.selectedOptions[0].dataset;
                if (period.start) {
                    rangeStart.value = period.start;
                    rangeEnd.value = period.end;
                    applyDateRange();
                }
            });
            [rangeStart, rangeEnd].forEach(input => input.addEventListener('input', () => shortcut.selectedIndex = 0));

            const params = new URLSearchParams(window.location.search);
            const initialCategory = params.get('category') || 'sales';
            categorySelector.value = initialCategory;
            subViewSelector.value = params.get('view') || 'summary';
            if (!subViewSelector.value) subViewSelector.selectedIndex = 0;
            const initialView = subViewSelector.value;

            const categories = {
                'sales': document.getElementById('category-sales'),
                'waste': document.getElementById('category-waste'),
                'trend': document.getElementById('category-trend'),
                'history': document.getElementById('category-history')
            };

            const rangeDefaults = {
                sales: ['{{ $salesStart }}', '{{ $salesEnd }}'],
                trend: ['{{ $trendStart }}', '{{ $trendEnd }}'],
                history: ['{{ $historyStart }}', '{{ $historyEnd }}'],
            };

            function syncFilterVisibility(selectedCat) {
                Object.values(categories).forEach(cat => { if (cat) cat.style.display = 'none'; });
                if (categories[selectedCat]) categories[selectedCat].style.display = 'block';

                dateRangeSelector.style.display = 'none';
                wasteFilters.style.display = 'none';
                subViewSelector.style.display = 'none';
                waiterSelector.style.display = 'none';
                shortcut.hidden = selectedCat !== 'sales';

                if (selectedCat === 'sales') {
                    subViewSelector.style.display = 'inline-block';
                    waiterSelector.style.display = 'inline-block';
                    dateRangeSelector.style.display = 'flex';
                } else if (selectedCat === 'waste') {
                    wasteFilters.style.display = 'flex';
                } else if (selectedCat === 'trend') {
                    dateRangeSelector.style.display = 'flex';
                } else if (selectedCat === 'history') {
                    waiterSelector.style.display = 'inline-block';
                    dateRangeSelector.style.display = 'flex';
                }

                if (rangeDefaults[selectedCat]) {
                    rangeStart.value = rangeDefaults[selectedCat][0];
                    rangeEnd.value = rangeDefaults[selectedCat][1];
                    shortcut.selectedIndex = Math.max(0, Array.from(shortcut.options).findIndex(option =>
                        option.dataset.start === rangeStart.value && option.dataset.end === rangeEnd.value));
                }
            }

            categorySelector.addEventListener('change', (e) => syncFilterVisibility(e.target.value));

            const sections = {
                'summary': document.getElementById('view-summary'),
                'item': document.getElementById('view-item'),
                'payment': document.getElementById('view-payment')
            };

            subViewSelector.addEventListener('change', (e) => {
                Object.values(sections).forEach(section => section.classList.remove('active'));
                const selected = e.target.value;
                if (sections[selected]) sections[selected].classList.add('active');
            });

            syncFilterVisibility(initialCategory);
            if (sections[initialView]) {
                Object.values(sections).forEach(section => section.classList.remove('active'));
                sections[initialView].classList.add('active');
            }

            // Charts — only render where data exists (canvas absent otherwise).
            const summaryCanvas = document.getElementById('summaryChart');
            if (summaryCanvas) {
                new Chart(summaryCanvas.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: @json($summaryLabels),
                        datasets: [{
                            label: 'Gross Sales',
                            data: @json($summaryTotals),
                            borderColor: '#15803d',
                            backgroundColor: '#15803d',
                            tension: 0.1,
                            pointRadius: 4,
                            pointBackgroundColor: '#fff',
                            pointBorderColor: '#15803d',
                            pointBorderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { callback: (v) => 'RM' + v, font: { family: "'Inter', sans-serif", size: 10 } }, border: { display: false }, grid: { color: '#eef1ea' } },
                            x: { grid: { display: false }, ticks: { font: { family: "'Inter', sans-serif", size: 10 } } }
                        }
                    }
                });
            }

            const itemCanvas = document.getElementById('itemChart');
            if (itemCanvas) {
                new Chart(itemCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: @json($itemChartLabels),
                        datasets: @json($itemChartDatasets)
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { stacked: true, grid: { display: false }, ticks: { font: { family: "'Inter', sans-serif", size: 10 } } },
                            y: { stacked: true, beginAtZero: true, ticks: { callback: (v) => 'RM' + v, font: { family: "'Inter', sans-serif", size: 10 } }, border: { display: false }, grid: { color: '#eef1ea' } }
                        }
                    }
                });
            }

            const trendCanvas = document.getElementById('trendChart');
            if (trendCanvas) {
                new Chart(trendCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Dine-In', 'Takeaway'],
                        datasets: [{ data: [{{ $dineInCount }}, {{ $takeawayCount }}], backgroundColor: ['#166534', '#a3e635'], borderWidth: 0 }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { font: { family: "'Inter', sans-serif" } } } },
                        cutout: '70%'
                    }
                });
            }
        });
    </script>
</body>
</html>
