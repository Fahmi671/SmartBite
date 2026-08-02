<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager — Control Centre</title>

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

        /* Top nav */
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

        /* Hero */
        .hero {
            background: linear-gradient(135deg,#14532d 0%,#166534 52%,#15803d 100%);
            border-radius: 24px;
            color: #fff;
            padding: 44px;
            position: relative;
            overflow: hidden;
            margin-bottom: 30px;
        }
        .hero::after {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 88% 130%, rgba(163,230,53,.32), transparent 55%);
            pointer-events: none;
        }
        .hero .eyebrow {
            letter-spacing: .14em;
            text-transform: uppercase;
            font-size: .72rem;
            font-weight: 700;
            color: var(--lime-400);
            position: relative;
        }
        .hero h1 {
            font-size: 2.2rem;
            font-weight: 800;
            margin-top: 10px;
            line-height: 1.12;
            position: relative;
        }
        .hero p {
            max-width: 640px;
            color: rgba(255,255,255,.85);
            margin-top: 12px;
            font-size: .98rem;
            position: relative;
        }

        /* Quick stats */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit,minmax(200px,1fr));
            gap: 18px;
            margin-bottom: 34px;
        }
        .stat {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px 22px;
            box-shadow: var(--shadow-sm);
        }
        .stat .label {
            color: var(--muted);
            font-size: .82rem;
            font-weight: 600;
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .stat .value {
            font-size: 1.8rem;
            font-weight: 800;
            margin-top: 8px;
            color: var(--green-900);
        }
        .stat .sub {
            font-size: .78rem;
            color: var(--muted);
            margin-top: 2px;
        }
        .stat.alert .value {
            color: #dc2626;
        }

        /* Modules */
        .section-title {
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 16px;
        }
        .modules {
            display: grid;
            grid-template-columns: repeat(auto-fill,minmax(290px,1fr));
            gap: 18px;
        }
        .module {
            display: flex;
            gap: 16px;
            align-items: flex-start;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px;
            text-decoration: none;
            color: inherit;
            box-shadow: var(--shadow-sm);
            transition: .18s;
        }
        .module:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
            border-color: #cfe0c2;
        }
        .module .ic {
            flex-shrink: 0;
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: #eef5e6;
            color: var(--green-800);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .module h3 {
            font-size: 1.02rem;
            font-weight: 700;
        }
        .module p {
            font-size: .85rem;
            color: var(--muted);
            margin-top: 4px;
            line-height: 1.4;
        }
    </style>
</head>
<body>

    <!-- Top nav -->
    <header class="topnav">
        <a href="/dashboard" class="brand" style="font-weight:800;font-size:1.15rem;color:var(--green-800);text-decoration:none;letter-spacing:-.01em;">SmartBite</a>
        <nav class="nav-pills">
            <a href="/dashboard" class="nav-pill active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>Home</a>
            <a href="/menu/listmenuitem" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>Menu</a>
            <a href="/inventory/listinventory" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>Inventory</a>
            <a href="/staff/listofstaffaccount" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>Staff</a>
            <a href="/prediction/demandprediction" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qrimage" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='/'">Log Out</button>
    </header>

    <div class="page">

        <!-- Hero -->
        <section class="hero">
            <h1>SmartBite Manager Homepage</h1>
        </section>

        <!-- Quick stats -->
        <div class="stats">
            <div class="stat">
                <div class="label">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#166534" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                    Today's Sales
                </div>
                <div class="value">RM{{ number_format($todaysSales, 2) }}</div>
                <div class="sub">{{ $todaysTransactionCount }} transaction{{ $todaysTransactionCount === 1 ? '' : 's' }} today</div>
            </div>
            <div class="stat {{ $lowStockCount > 0 ? 'alert' : '' }}">
                <div class="label">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    Low Stock Alerts
                </div>
                <div class="value">{{ $lowStockCount }}</div>
                <div class="sub">Ingredients below threshold</div>
            </div>
            <div class="stat">
                <div class="label">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#166534" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path></svg>
                    Active Staff
                </div>
                <div class="value">{{ $activeStaffCount }}</div>
                <div class="sub">Currently registered</div>
            </div>
            <div class="stat">
                <div class="label">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#166534" stroke-width="2"><path d="M9 11H1l3-3m0 0l3 3M4 8v9"></path><rect x="9" y="3" width="12" height="18" rx="2"></rect></svg>
                    Open Orders
                </div>
                <div class="value">{{ $openOrdersCount }}</div>
                <div class="sub">Awaiting payment</div>
            </div>
        </div>

        <!-- Sales & Waste Analytics shortcuts -->
        <p class="section-title">Sales &amp; Waste Analytics</p>
        <div class="modules">
            <a href="/analytics?category=sales&view=summary" class="module">
                <div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg></div>
                <div>
                    <h3>Revenue</h3>
                    <p>Gross sales trend and revenue summary.</p>
                </div>
            </a>
            <a href="/analytics?category=sales&view=item" class="module">
                <div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="5"></circle><path d="M8.21 13.89L7 23l5-3 5 3-1.21-9.12"></path></svg></div>
                <div>
                    <h3>Top-Selling Items</h3>
                    <p>Best-selling menu items ranked by net sales.</p>
                </div>
            </a>
            <a href="/analytics?category=waste" class="module">
                <div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m5 0V4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2"></path></svg></div>
                <div>
                    <h3>Waste Logs</h3>
                    <p>Daily ingredient waste with amount and reason.</p>
                </div>
            </a>
            <a href="/analytics?category=history" class="module">
                <div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="4" width="14" height="17" rx="2"></rect><line x1="9" y1="10" x2="15" y2="10"></line><line x1="9" y1="14" x2="15" y2="14"></line><line x1="9" y1="18" x2="13" y2="18"></line></svg></div>
                <div>
                    <h3>Full Order History</h3>
                    <p>Browse and review every past order and receipt.</p>
                </div>
            </a>
        </div>

    </div>
</body>
</html>
