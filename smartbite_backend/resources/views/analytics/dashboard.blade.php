<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager — Analytics</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --green-900:#14532d; --green-800:#166534; --green-700:#15803d; --green-600:#16a34a;
            --lime-500:#84cc16; --lime-400:#a3e635;
            --cream:#f5f7f0; --card:#ffffff; --card-cream:#fbfcf7;
            --ink:#1a2e22; --muted:#5f6b62; --border:#e4e8df;
            --shadow-sm:0 1px 3px rgba(20,50,30,.06); --shadow-md:0 8px 24px rgba(20,50,30,.08);
            --nav-h:64px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:var(--cream); color:var(--ink); }

        .topnav { position:sticky; top:0; z-index:50; display:flex; align-items:center; gap:20px;
            height:var(--nav-h); background:#fff; border-bottom:1px solid var(--border);
            box-shadow:var(--shadow-sm); padding:0 24px; }
        .topnav .brand { display:flex; align-items:center; flex-shrink:0; }
        .topnav .brand img { height:34px; object-fit:contain; }
        .nav-pills { display:flex; align-items:center; gap:6px; overflow-x:auto; flex:1; scrollbar-width:none; }
        .nav-pills::-webkit-scrollbar { display:none; }
        .nav-pill { display:inline-flex; align-items:center; gap:8px; white-space:nowrap; text-decoration:none;
            color:var(--green-800); font-weight:600; font-size:.9rem; padding:8px 16px; border-radius:999px; transition:.15s; }
        .nav-pill svg { width:18px; height:18px; }
        .nav-pill:hover { background:#eef3e8; }
        .nav-pill.active { background:var(--green-800); color:#fff; }
        .logout-btn { flex-shrink:0; background:#fff; border:1px solid var(--border); color:var(--green-800);
            padding:8px 18px; border-radius:999px; font-weight:600; font-size:.9rem; cursor:pointer; transition:.15s; }
        .logout-btn:hover { background:#eef3e8; }

        .page { max-width:1180px; margin:0 auto; padding:32px 24px; }
        .page-head { background:linear-gradient(135deg,#14532d 0%,#166534 55%,#15803d 100%);
            border-radius:20px; color:#fff; padding:26px 32px; margin-bottom:26px; position:relative; overflow:hidden; }
        .page-head::after { content:""; position:absolute; inset:0;
            background:radial-gradient(circle at 90% 130%, rgba(163,230,53,.30), transparent 55%); pointer-events:none; }
        .page-head h1 { font-size:1.5rem; font-weight:700; position:relative; }
        .page-head p { color:rgba(255,255,255,.82); font-size:.92rem; margin-top:4px; position:relative; }

        .card { background:var(--card); border-radius:16px; box-shadow:var(--shadow-sm); padding:24px; border:1px solid var(--border); }

        .filters-row { display:flex; gap:16px; margin-bottom:24px; flex-wrap:wrap; }
        .filter-select { padding:10px 16px; border:1px solid var(--border); border-radius:10px; background:var(--card);
            font-family:'Inter',sans-serif; font-size:.9rem; color:var(--ink); outline:none; cursor:pointer; }
        .filter-select:focus { border-color:var(--green-600); }
        .btn-choose { background:var(--green-800); padding:10px 18px; border-radius:10px; color:#fff; border:none;
            font-weight:600; cursor:pointer; box-shadow:var(--shadow-sm); }
        .btn-choose:hover { background:var(--green-900); }

        .card-title { font-size:1.1rem; font-weight:600; margin-bottom:24px; color:var(--ink); }
        .category-section { display:none; }
        .category-section.active { display:block; }
        .view-section { display:none; animation:fadeIn .3s ease-in-out; }
        .view-section.active { display:block; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }

        .sales-item-layout { display:flex; gap:32px; flex-wrap:wrap; }
        .top-items-list { flex:0 0 300px; }
        .top-items-list ul { list-style:none; }
        .top-items-list li { display:flex; justify-content:space-between; align-items:center; padding:12px 0; border-bottom:1px solid var(--border); }
        .item-info { display:flex; align-items:center; gap:12px; font-size:.9rem; }
        .color-dot { width:12px; height:12px; border-radius:50%; }
        .item-price { font-weight:600; font-size:.9rem; }
        .chart-area { flex:1; min-width:280px; }

        .data-table { width:100%; border-collapse:collapse; margin-top:16px; }
        .data-table th { text-align:left; padding:16px; font-weight:600; color:var(--muted); font-size:.85rem;
            text-transform:uppercase; letter-spacing:.05em; border-bottom:2px solid var(--border); }
        .data-table td { padding:16px; font-size:.95rem; border-bottom:1px solid var(--border); }
        .data-table tr:last-child td { border-bottom:none; }
    </style>
</head>
<body>

    <header class="topnav">
        <a href="/dashboard" class="brand" style="font-weight:800;font-size:1.15rem;color:var(--green-800);text-decoration:none;letter-spacing:-.01em;">SmartBite</a>
        <nav class="nav-pills">
            <a href="/dashboard" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>Home</a>
            <a href="/menu/listmenuitem" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>Menu</a>
            <a href="/inventory/listinventory" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>Inventory</a>
            <a href="/staff/listofstaffaccount" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>Staff</a>
            <a href="/prediction/demandprediction" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qrimage" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='/'">Log Out</button>
    </header>

    <div class="page">
        <div class="page-head">
            <h1>Sales &amp; Waste Analytics</h1>
            <p>Revenue, top-selling items, waste logs and full order history.</p>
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
                <option>All Waiter</option>
                <option>Ali</option>
                <option>Aminah</option>
            </select>

            <select class="filter-select" id="viewSelector">
                <option value="summary">Sales Summary</option>
                <option value="item">Sales by Item</option>
                <option value="payment">Sales by Payment Type</option>
            </select>

            <div id="dateRangeSelector" style="display:none; align-items:center; gap:8px;">
                <input type="date" class="filter-select" style="min-width:auto; padding:9px;">
                <span style="color:var(--muted); font-size:.9rem;">to</span>
                <input type="date" class="filter-select" style="min-width:auto; padding:9px;">
                <button class="btn-choose">Choose</button>
            </div>

            <div id="singleDateSelector" style="display:none; align-items:center; gap:8px;">
                <input type="date" class="filter-select" style="min-width:auto; padding:9px;">
                <button class="btn-choose">Choose</button>
            </div>
        </div>

        <!-- CATEGORY: Sales & Revenue -->
        <div id="category-sales" class="category-section active">
            <!-- VIEW 1: Sales Summary -->
            <div id="view-summary" class="view-section active">
                <div class="card">
                    <div style="margin-bottom:24px;">
                        <p style="color:var(--muted); font-size:.9rem;">Gross sales</p>
                        <h2 style="font-size:1.5rem; font-weight:700;">RM0.00</h2>
                        <p style="color:var(--muted); font-size:.8rem;">RM0.00 (0%)</p>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid var(--green-700); width:120px; padding-bottom:8px; margin-bottom:24px;">
                        <span style="font-size:.85rem; font-weight:500;">Gross sales</span>
                    </div>
                    <div style="height:300px; width:100%;">
                        <canvas id="summaryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- VIEW 2: Sales by Item -->
            <div id="view-item" class="view-section">
                <div class="card sales-item-layout">
                    <div class="top-items-list">
                        <div style="display:flex; justify-content:space-between; margin-bottom:16px; font-size:.85rem; font-weight:600; color:var(--muted);">
                            <span>Top 5 items</span>
                            <span>Net sales</span>
                        </div>
                        <ul>
                            <li>
                                <div class="item-info"><div class="color-dot" style="background:#166534;"></div><span>Nasi Goreng Kampung</span></div>
                                <span class="item-price">RM35.00</span>
                            </li>
                            <li>
                                <div class="item-info"><div class="color-dot" style="background:#84cc16;"></div><span>Nasi Goreng Cina</span></div>
                                <span class="item-price">RM28.00</span>
                            </li>
                            <li>
                                <div class="item-info"><div class="color-dot" style="background:#22c55e;"></div><span>Bihun Sup</span></div>
                                <span class="item-price">RM24.00</span>
                            </li>
                            <li>
                                <div class="item-info"><div class="color-dot" style="background:#a3e635;"></div><span>Bihun Goreng</span></div>
                                <span class="item-price">RM5.00</span>
                            </li>
                        </ul>
                    </div>
                    <div class="chart-area">
                        <div style="display:flex; justify-content:space-between; margin-bottom:16px;">
                            <span style="font-size:.85rem; font-weight:600; color:var(--muted);">Sales by item chart</span>
                            <select style="border:none; background:none; color:var(--muted); font-size:.85rem; outline:none;">
                                <option>Days</option>
                            </select>
                        </div>
                        <div style="height:300px; width:100%;">
                            <canvas id="itemChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- VIEW 3: Sales by Payment Type -->
            <div id="view-payment" class="view-section">
                <div class="card">
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:16px; justify-content:flex-end;">
                        <input type="date" class="filter-select" style="min-width:auto; padding:9px;">
                        <span style="color:var(--muted); font-size:.9rem;">to</span>
                        <input type="date" class="filter-select" style="min-width:auto; padding:9px;">
                        <button class="btn-choose">Choose</button>
                    </div>
                    <div style="border:1px solid var(--border); border-radius:12px; overflow:hidden;">
                        <table class="data-table" style="margin-top:0;">
                            <thead style="background:#f1f5ec;">
                                <tr>
                                    <th>Payment type</th>
                                    <th>Payment transactions</th>
                                    <th>Payment amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                    <td>QR</td><td>1</td><td>RM14.00</td>
                                </tr>
                                <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                    <td>Cash</td><td>3</td><td>RM78.00</td>
                                </tr>
                                <tr style="font-weight:700;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                    <td>Total</td><td>4</td><td>RM92.00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- CATEGORY: Waste Analysis -->
        <div id="category-waste" class="category-section" style="display:none;">
            <div class="card">
                <h3 class="card-title">Daily Waste Log</h3>
                <div style="border:1px solid var(--border); border-radius:12px; overflow:hidden;">
                    <table class="data-table" style="margin-top:0;">
                        <thead style="background:#f1f5ec;">
                            <tr><th>Ingredient</th><th>Amount Wasted</th><th>Reason</th></tr>
                        </thead>
                        <tbody>
                            <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'"><td>Tomato</td><td>2.5 kg</td><td>Spoiled</td></tr>
                            <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'"><td>Beras</td><td>1.0 kg</td><td>Dropped</td></tr>
                            <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'"><td>Dada Ayam</td><td>0.5 kg</td><td>Expired</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- CATEGORY: Order Trends -->
        <div id="category-trend" class="category-section" style="display:none;">
            <div class="card" style="max-width:500px; margin:0 auto;">
                <h3 class="card-title">Dine-In vs Takeaway</h3>
                <div style="height:300px; width:100%;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>

        <!-- CATEGORY: Order History -->
        <div id="category-history" class="category-section" style="display:none;">
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 class="card-title" style="margin-bottom:0;">Full Order Data</h3>
                </div>
                <div style="border:1px solid var(--border); border-radius:12px; overflow:hidden;">
                    <table class="data-table" style="margin-top:0;">
                        <thead style="background:#f1f5ec;">
                            <tr>
                                <th>Order ID</th><th>Date/Time</th><th>Waiter</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight:600;">#ORD-001</td>
                                <td>Jun 06, 12:30 PM</td>
                                <td>Ali</td>
                                <td>2x Nasi Goreng, 1x Tea O</td>
                                <td>RM25.00</td>
                                <td><span style="background:#dcfce7; color:#166534; padding:4px 8px; border-radius:999px; font-size:.75rem; font-weight:600;">Completed</span></td>
                                <td><a href="#" onclick="showReceiptEntry('#ORD-001', 'Ali', 'Completed', [{method:'Cash', amount:20.00, dateTime:'Jun 06, 12:28 PM', items:[{name:'Nasi Goreng', qty:2, price:10.00}]}, {method:'QR', amount:5.00, dateTime:'Jun 06, 12:30 PM', items:[{name:'Tea O', qty:1, price:5.00}]}])" style="color:var(--green-700); font-weight:600; text-decoration:none;">View Payments (2)</a></td>
                            </tr>
                            <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight:600;">#ORD-002</td>
                                <td>Jun 06, 01:15 PM</td>
                                <td>Aminah</td>
                                <td>1x Bihun Sup</td>
                                <td>RM10.00</td>
                                <td><span style="background:#dcfce7; color:#166534; padding:4px 8px; border-radius:999px; font-size:.75rem; font-weight:600;">Completed</span></td>
                                <td><a href="#" onclick="showReceiptEntry('#ORD-002', 'Aminah', 'Completed', [{method:'QR', amount:10.00, dateTime:'Jun 06, 01:15 PM', items:[{name:'Bihun Sup', qty:1, price:10.00}]}])" style="color:var(--green-700); font-weight:600; text-decoration:none;">Receipt</a></td>
                            </tr>
                            <tr onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight:600;">#ORD-003</td>
                                <td>Jun 06, 02:00 PM</td>
                                <td>Abu</td>
                                <td>3x Nasi Lemak</td>
                                <td>RM45.00</td>
                                <td><span style="background:#fef9c3; color:#854d0e; padding:4px 8px; border-radius:999px; font-size:.75rem; font-weight:600;">Preparing</span></td>
                                <td><a href="#" onclick="showReceiptEntry('#ORD-003', 'Abu', 'Preparing', [{method:'Cash', amount:45.00, dateTime:'Jun 06, 02:00 PM', items:[{name:'Nasi Lemak', qty:3, price:15.00}]}])" style="color:var(--green-700); font-weight:600; text-decoration:none;">Receipt</a></td>
                            </tr>
                        </tbody>
                    </table>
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
                <div style="margin-bottom:24px;" id="receiptItems"></div>
                <div style="border-top:1px solid #d1d5db; padding-top:16px; display:flex; flex-direction:column; gap:8px; font-size:0.875rem; color:#4b5563;">
                    <div style="display:flex; justify-content:space-between;"><span>Subtotal</span><span id="receiptSubtotal">RM0.00</span></div>
                    <div style="display:flex; justify-content:space-between;"><span>SST (6%)</span><span id="receiptTax">RM0.00</span></div>
                    <div style="display:flex; justify-content:space-between; font-size:1.125rem; font-weight:700; color:#1f2937; padding-top:8px; border-top:1px dashed #d1d5db; margin-top:8px;"><span>Total</span><span id="receiptTotal">RM0.00</span></div>
                </div>
                <div style="margin-top:32px; text-align:center; font-size:0.75rem; color:#9ca3af; text-transform:uppercase; letter-spacing:0.05em;">
                    Thank you for dining with SmartBite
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
                const total = p.items.reduce((sum, item) => sum + item.qty * item.price, 0);
                showReceipt(orderId, p.dateTime, waiter, status, p.items, total, p.method);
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
                const amount = p.items.reduce((sum, item) => sum + item.qty * item.price, 0);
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
            const total = p.items.reduce((sum, item) => sum + item.qty * item.price, 0);
            document.getElementById('paymentHistoryModal').style.display = 'none';
            openedFromHistory = true;
            showReceipt(currentHistoryMeta.orderId, p.dateTime, currentHistoryMeta.waiter, currentHistoryMeta.status, p.items, total, p.method);
        }

        function closePaymentHistory() {
            document.getElementById('paymentHistoryModal').style.display = 'none';
        }

        function showReceipt(orderId, dateTime, waiter, status, items, total, method) {
            document.getElementById('receiptModal').style.display = 'flex';
            document.getElementById('receiptOrderId').textContent = orderId;
            document.getElementById('receiptDateTime').textContent = dateTime;
            document.getElementById('receiptWaiter').textContent = waiter;
            document.getElementById('receiptStatus').textContent = status;
            document.getElementById('receiptStatus').style.color = (status === 'Completed') ? '#16a34a' : '#ca8a04';
            document.getElementById('receiptMethod').textContent = method || 'Cash';

            let itemsHtml = '';
            let subtotal = 0;
            items.forEach(item => {
                let itemTotal = item.qty * item.price;
                subtotal += itemTotal;
                itemsHtml += `
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px;">
                        <div style="display:flex; gap:8px; font-size:0.875rem; color:#1f2937;">
                            <span style="font-weight:500;">${item.qty}x</span>
                            <span>${item.name}</span>
                        </div>
                        <span style="font-size:0.875rem; color:#4b5563;">RM${itemTotal.toFixed(2)}</span>
                    </div>`;
            });
            document.getElementById('receiptItems').innerHTML = itemsHtml;

            let tax = subtotal * 0.06;
            document.getElementById('receiptSubtotal').textContent = 'RM' + subtotal.toFixed(2);
            document.getElementById('receiptTax').textContent = 'RM' + tax.toFixed(2);
            document.getElementById('receiptTotal').textContent = 'RM' + total.toFixed(2);
        }

        function closeReceipt() {
            document.getElementById('receiptModal').style.display = 'none';
            if (openedFromHistory) {
                openedFromHistory = false;
                document.getElementById('paymentHistoryModal').style.display = 'flex';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const categorySelector = document.getElementById('categorySelector');
            const subViewSelector = document.getElementById('viewSelector');
            const waiterSelector = document.getElementById('waiterSelector');
            const dateRangeSelector = document.getElementById('dateRangeSelector');
            const singleDateSelector = document.getElementById('singleDateSelector');

            const params = new URLSearchParams(window.location.search);
            const initialCategory = params.get('category');
            const initialView = params.get('view');
            if (initialCategory) {
                categorySelector.value = initialCategory;
            }
            if (initialView) {
                subViewSelector.value = initialView;
            }

            const categories = {
                'sales': document.getElementById('category-sales'),
                'waste': document.getElementById('category-waste'),
                'trend': document.getElementById('category-trend'),
                'history': document.getElementById('category-history')
            };

            categorySelector.addEventListener('change', (e) => {
                Object.values(categories).forEach(cat => { if (cat) cat.style.display = 'none'; });
                const selectedCat = e.target.value;
                if (categories[selectedCat]) categories[selectedCat].style.display = 'block';

                if (selectedCat === 'sales') {
                    subViewSelector.style.display = 'inline-block';
                    waiterSelector.style.display = 'inline-block';
                    dateRangeSelector.style.display = 'none';
                    singleDateSelector.style.display = 'none';
                } else if (selectedCat === 'waste') {
                    subViewSelector.style.display = 'none';
                    waiterSelector.style.display = 'none';
                    dateRangeSelector.style.display = 'none';
                    singleDateSelector.style.display = 'flex';
                } else if (selectedCat === 'trend') {
                    subViewSelector.style.display = 'none';
                    waiterSelector.style.display = 'none';
                    dateRangeSelector.style.display = 'flex';
                    singleDateSelector.style.display = 'none';
                } else if (selectedCat === 'history') {
                    subViewSelector.style.display = 'none';
                    waiterSelector.style.display = 'inline-block';
                    dateRangeSelector.style.display = 'flex';
                    singleDateSelector.style.display = 'none';
                }
            });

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

            if (initialCategory) {
                categorySelector.dispatchEvent(new Event('change'));
            }
            if (initialView) {
                subViewSelector.dispatchEvent(new Event('change'));
            }

            // Charts
            new Chart(document.getElementById('summaryChart').getContext('2d'), {
                type: 'line',
                data: {
                    labels: ['May 30', 'May 31', 'Jun 01', 'Jun 02', 'Jun 03', 'Jun 04', 'Jun 05'],
                    datasets: [{
                        label: 'Gross Sales',
                        data: [0, 0, 0, 0, 0, 0, 0],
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

            new Chart(document.getElementById('itemChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Jun 01', 'Jun 02', 'Jun 03', 'Jun 04', 'Jun 05', 'Jun 06'],
                    datasets: [
                        { label: 'Nasi Goreng Kampung', data: [0, 0, 0, 0, 0, 35], backgroundColor: '#166534' },
                        { label: 'Nasi Goreng Cina', data: [0, 0, 0, 0, 0, 28], backgroundColor: '#84cc16' },
                        { label: 'Bihun Sup', data: [0, 0, 0, 0, 0, 24], backgroundColor: '#22c55e' },
                        { label: 'Bihun Goreng', data: [0, 0, 0, 0, 0, 5], backgroundColor: '#a3e635' }
                    ]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { stacked: true, grid: { display: false }, ticks: { font: { family: "'Inter', sans-serif", size: 10 } } },
                        y: { stacked: true, beginAtZero: true, max: 100, ticks: { stepSize: 25, callback: (v) => 'RM' + v + '.00', font: { family: "'Inter', sans-serif", size: 10 } }, border: { display: false }, grid: { color: '#eef1ea' } }
                    }
                }
            });

            new Chart(document.getElementById('trendChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Dine-In', 'Takeaway'],
                    datasets: [{ data: [75, 25], backgroundColor: ['#166534', '#a3e635'], borderWidth: 0 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { font: { family: "'Inter', sans-serif" } } } },
                    cutout: '70%'
                }
            });
        });
    </script>
</body>
</html>
