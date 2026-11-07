<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Demand Prediction</title>

    <style>
        :root {
            --green-900: #14532d;
            --green-800: #166534;
            --green-700: #15803d;
            --green-600: #16a34a;
            --lime-500: #84cc16;
            --lime-400: #a3e635;
            --primary-yellow: #166534;
            --bg-light: #f5f7f0;
            --text-main: #1a2e22;
            --text-muted: #5f6b62;
            --border-light: #e4e8df;
            --white: #ffffff;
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
            background: var(--bg-light);
            color: var(--text-main);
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
            border-bottom: 1px solid var(--border-light);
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
            border: 1px solid var(--border-light);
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

        .layout-container {
            display: block;
        }
        .main-content {
            max-width: 1180px;
            margin: 0 auto;
            padding: 32px 24px;
        }
        .card {
            background: var(--white);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            padding: 24px;
            border: 1px solid var(--border-light);
        }

        .header-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .date-filter {
            padding: 10px 16px;
            border: 1px solid var(--border-light);
            border-radius: 10px;
            background-color: var(--white);
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            color: var(--text-main);
            outline: none;
            cursor: pointer;
        }

        .btn-apply {
            background-color: var(--green-800);
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .btn-apply:hover {
            background-color: var(--green-900);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            text-align: left;
            padding: 12px 16px;
            font-weight: 600;
            color: var(--text-main);
            font-size: 0.9rem;
            border-bottom: 2px solid var(--border-light);
        }
        .data-table td {
            padding: 16px;
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border-light);
        }
        .data-table tr:hover td {
            background-color: #f6f9f1;
        }

        .highlight-text {
            color: #15803d;
            font-weight: 600;
        }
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
            <a href="/prediction/demandprediction" class="nav-pill active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qrimage" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        @include('Auth.LogoutButton')
    </header>

    <div class="layout-container">
        <main class="main-content" id="mainContent">
            <div class="page-head"><h1>Demand Prediction Result</h1></div>
            <div class="card">
                <div class="header-controls">
                    <h3 style="font-size: 1.1rem; font-weight: 600;">Ingredient Purchase Recommendations</h3>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <select class="date-filter" id="daysSelector">
                            <option value="1">Tomorrow</option>
                            <option value="7">Weekly (Next 7 Days)</option>
                        </select>
                        <button class="btn-apply" onclick="showPrediction()">Apply</button>
                    </div>
                </div>

                <div id="emptyState" style="text-align: center; padding: 60px 20px; color: var(--text-muted);">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 16px; opacity: 0.5;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <p style="font-size: 1.05rem; font-weight: 500;">No prediction generated yet.</p>
                    <p style="font-size: 0.9rem; margin-top: 8px;">Select a date range above and click Apply to view recommendations.</p>
                </div>

                <div id="errorState" style="display: none; text-align: center; padding: 60px 20px; color: #dc2626;">
                    <p style="font-size: 1.05rem; font-weight: 600;">API Connection Failed</p>
                    <p style="font-size: 0.9rem; margin-top: 8px; color: var(--text-muted);">Could not reach the demand prediction service. Try again shortly.</p>
                </div>

                <div id="fallbackNotice" style="display: none; margin-bottom: 16px; padding: 12px 16px; background-color: #fef9c3; color: #854d0e; border-radius: 10px; font-size: 0.85rem;">
                    One or more ingredients had less than 7 days of stock history — a 7-day rolling average was used instead of the ML model for those.
                </div>

                <div id="predictionResult" style="display: none;">
                <div style="border: 1px solid var(--border-light); border-radius: 12px; overflow: hidden;">
                    <table class="data-table" style="margin-top: 0;">
                        <thead style="background-color: #f1f5ec;">
                        <tr>
                            <th>Ingredient</th>
                            <th>Unit</th>
                            <th>Target Date</th>
                            <th style="text-align: right;">Predicted Quantity</th>
                            <th style="text-align: right;">Current Stock</th>
                            <th style="text-align: right;">Recommended Purchase Amount</th>
                        </tr>
                    </thead>
                    <tbody id="predictionTableBody"></tbody>
                </table>
                </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        async function showPrediction() {
            const days = document.getElementById('daysSelector').value;
            const emptyState = document.getElementById('emptyState');
            const errorState = document.getElementById('errorState');
            const fallbackNotice = document.getElementById('fallbackNotice');
            const resultBox = document.getElementById('predictionResult');
            const tbody = document.getElementById('predictionTableBody');

            emptyState.style.display = 'none';
            errorState.style.display = 'none';
            fallbackNotice.style.display = 'none';
            resultBox.style.display = 'none';

            const response = await fetch('{{ url('/prediction/demandprediction/generate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({ days: parseInt(days, 10) }),
            });

            if (!response.ok) {
                errorState.style.display = 'block';
                return;
            }

            const data = await response.json();

            tbody.innerHTML = data.results.map(row => `
                <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                    <td>${row.Ingredient}</td>
                    <td>${row.Unit}</td>
                    <td>${row.TargetDate}</td>
                    <td style="text-align: right; font-weight: 500;">${row.PredictedQuantity}</td>
                    <td style="text-align: right;">${row.CurrentStock ?? 'No count (assumed 0)'}</td>
                    <td class="${row.RecommendedPurchaseAmount > 0 ? 'highlight-text' : ''}" style="text-align: right; ${row.RecommendedPurchaseAmount > 0 ? '' : 'color: var(--text-muted);'}">${row.RecommendedPurchaseAmount > 0 ? '+' + row.RecommendedPurchaseAmount + ' ' + row.Unit : '0 ' + row.Unit}</td>
                </tr>
            `).join('');

            if (data.usedFallback) {
                fallbackNotice.style.display = 'block';
            }
            resultBox.style.display = 'block';
        }
    </script>
</body>
</html>
