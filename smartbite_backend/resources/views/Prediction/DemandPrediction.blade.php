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

        .data-table .number {
            text-align: right;
            white-space: nowrap;
        }
        .data-table td.highlight-text {
            color: #15803d;
            font-weight: 600;
        }
        .btn-apply:disabled {
            opacity: .6;
            cursor: wait;
        }
        .message {
            padding: 60px 20px;
            text-align: center;
            color: var(--text-muted);
        }
        .message.error {
            color: #dc2626;
            font-weight: 600;
        }
        .summary {
            margin-bottom: 16px;
            font-size: .9rem;
            color: var(--text-muted);
        }
        .notice {
            margin-bottom: 16px;
            padding: 12px 16px;
            border-radius: 10px;
            background: #eef3e8;
            font-size: .85rem;
        }
        .section-title {
            margin: 24px 0 4px;
            font-size: 1rem;
            font-weight: 700;
            color: var(--green-800);
        }
        .section-note {
            margin-bottom: 12px;
            font-size: .85rem;
            color: var(--text-muted);
        }
        .tag {
            display: inline-block;
            margin-left: 6px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: .72rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .tag-rare {
            background: #fef9c3;
            color: #854d0e;
        }
        .tag-average {
            background: #eef3e8;
            color: var(--green-800);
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
            <a href="/demand-prediction" class="nav-pill active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qr-payment" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        @include('Auth.LogoutButton')
    </header>

    <div class="layout-container">
        <main class="main-content" id="mainContent">
            <div class="page-head"><h1>Demand Prediction Result</h1></div>
            <div class="card">
                <form class="header-controls" id="predictionForm">
                    <h3 style="font-size: 1.1rem; font-weight: 600;">Ingredient Purchase Recommendations</h3>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <select class="date-filter" id="operations" aria-label="How many operations to predict">
                            <option value="1">Next operation</option>
                            <option value="7">Next 7 operations</option>
                        </select>
                        <label for="targetDate" style="font-weight: 600; font-size: 0.9rem;">From</label>
                        <input class="date-filter" type="date" id="targetDate" required value="{{ $nextOperation }}" min="{{ $nextOperation }}" max="{{ $lastDate }}">
                        <button class="btn-apply" id="predictButton" type="submit">Predict</button>
                    </div>
                </form>

                <div id="message" class="message" role="status">Check the date, then click Predict.</div>

                <div id="predictionResult" hidden>
                    <p id="summary" class="summary"></p>
                    <p id="averageNotice" class="notice" hidden>Ingredients marked "7-day average" do not have 3 months of data yet, so XGBoost is not used for them.</p>
                    <div id="keepsWellHeading" hidden>
                        <h4 class="section-title">Buy for 7 operations</h4>
                        <p class="section-note">These ingredients keep well, so you can buy them once for the next 7 operations.</p>
                    </div>
                    <div style="border: 1px solid var(--border-light); border-radius: 12px; overflow-x: auto;">
                        <table class="data-table">
                            <thead style="background-color: #f1f5ec;">
                                <tr>
                                    <th>Ingredient</th>
                                    <th class="number">Predicted</th>
                                    <th class="number">Minimum</th>
                                    <th class="number">Current Stock</th>
                                    <th class="number">Buy</th>
                                </tr>
                            </thead>
                            <tbody id="predictionTableBody"></tbody>
                        </table>
                    </div>
                    <div id="everyDaySection" hidden>
                        <h4 class="section-title">Buy every day</h4>
                        <p class="section-note">These ingredients are fresh, so buy them for the next operation only. You can still buy for all 7 operations if you want.</p>
                        <div style="border: 1px solid var(--border-light); border-radius: 12px; overflow-x: auto;">
                            <table class="data-table">
                                <thead style="background-color: #f1f5ec;">
                                    <tr>
                                        <th>Ingredient</th>
                                        <th class="number">Minimum</th>
                                        <th class="number">Current Stock</th>
                                        <th class="number">Buy for Next Operation</th>
                                        <th class="number">Or Buy for 7 Operations</th>
                                    </tr>
                                </thead>
                                <tbody id="everyDayTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                    <p class="summary" style="margin: 16px 0 0;"><strong>Buy</strong> = predicted + minimum − current stock. Items in pcs are rounded up.</p>
                </div>
            </div>
        </main>
    </div>

    <script>
        const byId = (id) => document.getElementById(id);
        const readableDate = (date) => new Date(date + 'T00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

        // Adds a cell using textContent, so an ingredient name can never run as HTML.
        function addCell(row, text, className = '') {
            const cell = row.insertCell();
            cell.textContent = text;
            cell.className = className;
            return cell;
        }

        function addTag(cell, text, className) {
            const tag = document.createElement('span');
            tag.textContent = text;
            tag.className = 'tag ' + className;
            cell.append(' ', tag);
        }

        function showMessage(text, isError = false) {
            byId('message').textContent = text;
            byId('message').classList.toggle('error', isError);
            byId('message').hidden = false;
            byId('predictionResult').hidden = true;
        }

        function showResults(data) {
            byId('predictionTableBody').replaceChildren();
            byId('everyDayTableBody').replaceChildren();
            for (const item of data.results) {
                // Pcs are whole numbers. A predicted half piece is rounded up, because it cannot be bought.
                const amount = (quantity) => (item.Unit === 'pcs' ? Math.ceil(quantity) : quantity.toFixed(3)) + ' ' + item.Unit;
                const addBuyCell = (buy, highlight = true) => addCell(row, (buy > 0 ? '+' : '') + amount(buy), 'number' + (buy > 0 && highlight ? ' highlight-text' : ''));
                const row = byId(item.BuyEveryDay ? 'everyDayTableBody' : 'predictionTableBody').insertRow();
                const name = addCell(row, item.Ingredient);
                if (item.RarelyUsed) addTag(name, 'Rarely used', 'tag-rare');
                if (item.UsedAverage) addTag(name, '7-day average', 'tag-average');
                if (!item.BuyEveryDay) addCell(row, amount(item.PredictedQuantity), 'number');
                addCell(row, amount(item.MinimumTrigger), 'number');
                addCell(row, item.CurrentStock === null ? 'No count (0 assumed)' : amount(item.CurrentStock), 'number');
                if (item.BuyEveryDay) addBuyCell(item.NextOperationPurchaseAmount);
                addBuyCell(item.RecommendedPurchaseAmount, !item.BuyEveryDay);
            }

            let summary = (data.operations === 1 ? 'Prediction for ' : 'Total for the next ' + data.operations + ' operations, from ') + readableDate(data.targetDate) + '. ';
            summary += data.dataUpTo ? 'Based on data up to ' + readableDate(data.dataUpTo) + '.' : 'There are no closing counts before this date.';
            const daysOld = (new Date(data.targetDate) - new Date(data.dataUpTo)) / 86400000;
            if (data.dataUpTo && daysOld > 7) summary += ' This data is old. Enter new stock counts for a better result.';
            byId('summary').textContent = summary;
            byId('keepsWellHeading').hidden = data.operations === 1;
            byId('everyDaySection').hidden = data.operations === 1;
            byId('averageNotice').hidden = !data.results.some((item) => item.UsedAverage);
            byId('message').hidden = true;
            byId('predictionResult').hidden = false;
        }

        byId('predictionForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            byId('predictButton').disabled = true;
            showMessage('Predicting…');
            try {
                const response = await fetch('{{ url('/demand-prediction/generate') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ target_date: byId('targetDate').value, operations: Number(byId('operations').value) }),
                });
                const data = await response.json();
                if (response.ok) {
                    showResults(data);
                } else if (response.status === 503) {
                    showMessage('API Connection Failed. The prediction service is not running or not ready. Try again shortly.', true);
                } else {
                    showMessage(data.message || 'The prediction could not be made. Try again.', true);
                }
            } catch {
                showMessage('Could not reach the server. Check your connection and try again.', true);
            } finally {
                byId('predictButton').disabled = false;
            }
        });
    </script>
</body>
</html>
