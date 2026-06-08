<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager Dashboard</title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js for dummy charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom CSS -->
    <style>
        /* Base Styles */
        :root {
            --primary-yellow: #FFD500;
            --bg-light: #F4F6F8;
            --text-main: #2D3748;
            --text-muted: #718096;
            --border-light: #E2E8F0;
            --white: #FFFFFF;
            
            --sidebar-width: 240px;
            --topbar-height: 64px;
            
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.05);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); color: var(--text-main); }

        .topbar {
            position: fixed; top: 0; left: 0; right: 0; height: var(--topbar-height);
            background-color: var(--primary-yellow); display: flex; justify-content: space-between; align-items: center;
            padding: 0 24px; z-index: 50; box-shadow: var(--shadow-sm);
        }

        .topbar-left { display: flex; align-items: center; gap: 16px; }
        .hamburger-btn { background: none; border: none; cursor: pointer; color: var(--text-main); padding: 8px; border-radius: 8px; }
        .page-title { font-size: 1.25rem; font-weight: 600; }
        .logout-btn { background-color: var(--white); border: 1px solid rgba(0,0,0,0.1); padding: 8px 16px; border-radius: 20px; font-weight: 500; font-size: 0.9rem; cursor: pointer; }

        .layout-container { display: flex; margin-top: var(--topbar-height); min-height: calc(100vh - var(--topbar-height)); }

        .sidebar {
            width: var(--sidebar-width); background-color: var(--white); border-right: 1px solid var(--border-light);
            position: fixed; top: var(--topbar-height); bottom: 0; left: 0; z-index: 40; overflow-y: auto; transition: transform 0.3s;
        }
        .sidebar.collapsed { transform: translateX(-100%); }

        .nav-menu { list-style: none; padding: 16px 0; }
        .nav-item { margin: 4px 16px; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; text-decoration: none; color: var(--text-main); border-radius: 8px; font-weight: 500; }
        .nav-link:hover { background-color: var(--bg-light); }
        .nav-item.active .nav-link { background-color: #e2e8f0; font-weight: 600; }
        .nav-icon { color: var(--text-muted); }
        .nav-item.active .nav-icon { color: #f97316; }

        .main-content { flex: 1; margin-left: var(--sidebar-width); padding: 32px; transition: margin-left 0.3s; }
        .main-content.expanded { margin-left: 0; }

        .card { background-color: var(--white); border-radius: 8px; box-shadow: var(--shadow-sm); padding: 24px; border: 1px solid var(--border-light); }

        .filters-row {
            display: flex;
            gap: 16px;
            margin-bottom: 24px;
        }

        .filter-select {
            padding: 8px 16px;
            border: 1px solid var(--border-light);
            border-radius: 6px;
            background-color: var(--white);
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            color: var(--text-main);
            outline: none;
            cursor: pointer;
        }

        .category-section {
            display: none;
        }

        .category-section.active {
            display: block;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 24px;
            color: var(--text-main);
        }

        /* Specific Views Container */
        .view-section {
            display: none;
            animation: fadeIn 0.3s ease-in-out;
        }

        .view-section.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Sales by Item Layout */
        .sales-item-layout {
            display: flex;
            gap: 32px;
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
            border-bottom: 1px solid var(--border-light);
        }

        .item-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
        }

        .color-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .item-price {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .chart-area {
            flex: 1;
        }

        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        .data-table th {
            text-align: left;
            padding: 16px;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid var(--border-light);
        }

        .data-table td {
            padding: 16px;
            font-size: 0.95rem;
            border-bottom: 1px solid var(--border-light);
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .export-btn {
            background: none;
            border: none;
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--text-main);
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 8px 0;
        }

        .export-btn:hover {
            color: #000;
        }
    </style>
</head>
<body>
    
    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="hamburger-btn" id="sidebarToggle" aria-label="Toggle Sidebar">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
            <h1 class="page-title">Home</h1>
        </div>
        <div class="topbar-right">
            <button class="logout-btn" onclick="window.location.href='/'">Log Out</button>
        </div>
    </header>

    <div class="layout-container">
        <!-- Sidebar -->
                <nav class="sidebar" id="sidebar">
            <ul class="nav-menu">
                <li class="nav-item active"><a href="/dashboard" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg><span>Home</span></a></li>
                <li class="nav-item"><a href="/menu/listmenuitem" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg><span>Menu</span></a></li>
                <li class="nav-item"><a href="/inventory/listinventory" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg><span>Inventory</span></a></li>
                <li class="nav-item"><a href="/staff/listofstaffaccount" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg><span>Staff Account</span></a></li>
                <li class="nav-item"><a href="/prediction/demandprediction" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg><span>Prediction</span></a></li>
                <li class="nav-item"><a href="/qrimage" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg><span>QR Code</span></a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            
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

                <div id="dateRangeSelector" style="display: none; align-items: center; gap: 8px;">
                    <input type="date" class="filter-select" style="min-width: auto; padding: 8px;">
                    <span style="color: var(--text-muted); font-size: 0.9rem;">to</span>
                    <input type="date" class="filter-select" style="min-width: auto; padding: 8px;">
                    <button class="export-btn" style="background-color: var(--primary-yellow); padding: 8px 16px; border-radius: 8px; color: var(--text-main);">Choose</button>
                </div>

                <div id="singleDateSelector" style="display: none; align-items: center; gap: 8px;">
                    <input type="date" class="filter-select" style="min-width: auto; padding: 8px;">
                    <button class="export-btn" style="background-color: var(--primary-yellow); padding: 8px 16px; border-radius: 8px; color: var(--text-main);">Choose</button>
                </div>
            </div>

            <!-- CATEGORY: Sales & Revenue -->
            <div id="category-sales" class="category-section active">
                <!-- VIEW 1: Sales Summary (Line Chart) -->
                <div id="view-summary" class="view-section active">
                <div class="card">
                    <div style="margin-bottom: 24px;">
                        <p style="color: var(--text-muted); font-size: 0.9rem;">Gross sales</p>
                        <h2 style="font-size: 1.5rem; font-weight: 600;">RM0.00</h2>
                        <p style="color: var(--text-muted); font-size: 0.8rem;">RM0.00 (0%)</p>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #84cc16; width: 120px; padding-bottom: 8px; margin-bottom: 24px;">
                        <span style="font-size: 0.85rem; font-weight: 500;">Gross sales</span>
                    </div>

                    <div style="height: 300px; width: 100%;">
                        <canvas id="summaryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- VIEW 2: Sales by Item (List & Stacked Bar Chart) -->
            <div id="view-item" class="view-section">
                <div class="card sales-item-layout">
                    <!-- Left Side: Top 5 Items -->
                    <div class="top-items-list">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 16px; font-size: 0.85rem; font-weight: 600; color: var(--text-muted);">
                            <span>Top 5 items</span>
                            <span>Net sales</span>
                        </div>
                        <ul>
                            <li>
                                <div class="item-info">
                                    <div class="color-dot" style="background-color: #94a3b8;"></div>
                                    <span>Nasi Goreng Kampung</span>
                                </div>
                                <span class="item-price">RM35.00</span>
                            </li>
                            <li>
                                <div class="item-info">
                                    <div class="color-dot" style="background-color: #a3e635;"></div>
                                    <span>Nasi Goreng Cina</span>
                                </div>
                                <span class="item-price">RM28.00</span>
                            </li>
                            <li>
                                <div class="item-info">
                                    <div class="color-dot" style="background-color: #38bdf8;"></div>
                                    <span>Bihun Sup</span>
                                </div>
                                <span class="item-price">RM24.00</span>
                            </li>
                            <li>
                                <div class="item-info">
                                    <div class="color-dot" style="background-color: #f472b6;"></div>
                                    <span>Bihun Goreng</span>
                                </div>
                                <span class="item-price">RM5.00</span>
                            </li>
                        </ul>
                    </div>
                    
                    <!-- Right Side: Chart -->
                    <div class="chart-area">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 16px;">
                            <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-muted);">Sales by item chart</span>
                            <select style="border: none; background: none; color: var(--text-muted); font-size: 0.85rem; outline: none;">
                                <option>Days</option>
                            </select>
                        </div>
                        <div style="height: 300px; width: 100%;">
                            <canvas id="itemChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- VIEW 3: Sales by Payment Type (Table) -->
            <div id="view-payment" class="view-section">
                <div class="card">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; justify-content: flex-end;">
                        <input type="date" class="filter-select" style="min-width: auto; padding: 8px;">
                        <span style="color: var(--text-muted); font-size: 0.9rem;">to</span>
                        <input type="date" class="filter-select" style="min-width: auto; padding: 8px;">
                        <button style="background-color: var(--primary-yellow); padding: 8px 16px; border-radius: 8px; color: var(--text-main); border: none; font-weight: 600; cursor: pointer; box-shadow: var(--shadow-sm);">Choose</button>
                    </div>
                    <div style="border: 1px solid var(--border-light); border-radius: 8px; overflow: hidden;">
                    <table class="data-table" style="margin-top: 0;">
                        <thead style="background-color: #f8fafc;">
                            <tr>
                                <th>Payment type</th>
                                <th>Payment transactions</th>
                                <th>Payment amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td>QR</td>
                                <td>1</td>
                                <td>RM14.00</td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td>Cash</td>
                                <td>3</td>
                                <td>RM78.00</td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-light); font-weight: 700; transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td>Total</td>
                                <td>4</td>
                                <td>RM92.00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                </div>
            </div>

            </div> <!-- End category-sales -->

            <!-- CATEGORY: Waste Analysis -->
            <div id="category-waste" class="category-section" style="display: none;">
                <div class="card">
                    <h3 class="card-title">Daily Waste Log</h3>
                    <div style="border: 1px solid var(--border-light); border-radius: 8px; overflow: hidden;">
                    <table class="data-table" style="margin-top: 0;">
                        <thead style="background-color: #f8fafc;">
                            <tr>
                                <th>Ingredient</th>
                                <th>Amount Wasted</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td>Tomato</td>
                                <td>2.5 kg</td>
                                <td>Spoiled</td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td>Beras</td>
                                <td>1.0 kg</td>
                                <td>Dropped</td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td>Dada Ayam</td>
                                <td>0.5 kg</td>
                                <td>Expired</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                </div>
            </div>

            <!-- CATEGORY: Order Trends -->
            <div id="category-trend" class="category-section" style="display: none;">
                <div class="card" style="max-width: 500px; margin: 0 auto;">
                    <h3 class="card-title">Dine-In vs Takeaway</h3>
                    <div style="height: 300px; width: 100%;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- CATEGORY: Order History -->
            <div id="category-history" class="category-section" style="display: none;">
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                        <h3 class="card-title" style="margin-bottom: 0;">Full Order Data</h3>
                    </div>
                    <div style="border: 1px solid var(--border-light); border-radius: 8px; overflow: hidden;">
                    <table class="data-table" style="margin-top: 0;">
                        <thead style="background-color: #f8fafc;">
                            <tr>
                                <th>Order ID</th>
                                <th>Date/Time</th>
                                <th>Waiter</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight: 600;">#ORD-001</td>
                                <td>Jun 06, 12:30 PM</td>
                                <td>Ali</td>
                                <td>2x Nasi Goreng, 1x Tea O</td>
                                <td>RM25.00</td>
                                <td><span style="background-color: #dcfce7; color: #166534; padding: 4px 8px; border-radius: 999px; font-size: 0.75rem; font-weight: 600;">Completed</span></td>
                                <td><a href="#" onclick="showReceipt('#ORD-001', 'Jun 06, 12:30 PM', 'Ali', 'Completed', [{name: 'Nasi Goreng', qty: 2, price: 10.00}, {name: 'Tea O', qty: 1, price: 5.00}], 25.00)" style="color: #f97316; font-weight: 600; text-decoration: none;">Receipt</a></td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight: 600;">#ORD-002</td>
                                <td>Jun 06, 01:15 PM</td>
                                <td>Aminah</td>
                                <td>1x Bihun Sup</td>
                                <td>RM10.00</td>
                                <td><span style="background-color: #dcfce7; color: #166534; padding: 4px 8px; border-radius: 999px; font-size: 0.75rem; font-weight: 600;">Completed</span></td>
                                <td><a href="#" onclick="showReceipt('#ORD-002', 'Jun 06, 01:15 PM', 'Aminah', 'Completed', [{name: 'Bihun Sup', qty: 1, price: 10.00}], 10.00)" style="color: #f97316; font-weight: 600; text-decoration: none;">Receipt</a></td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight: 600;">#ORD-003</td>
                                <td>Jun 06, 02:00 PM</td>
                                <td>Abu</td>
                                <td>3x Nasi Lemak</td>
                                <td>RM45.00</td>
                                <td><span style="background-color: #fef9c3; color: #854d0e; padding: 4px 8px; border-radius: 999px; font-size: 0.75rem; font-weight: 600;">Preparing</span></td>
                                <td><a href="#" onclick="showReceipt('#ORD-003', 'Jun 06, 02:00 PM', 'Abu', 'Preparing', [{name: 'Nasi Lemak', qty: 3, price: 15.00}], 45.00)" style="color: #f97316; font-weight: 600; text-decoration: none;">Receipt</a></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Receipt Modal -->
    <div id="receiptModal" style="display: none; position: fixed; inset: 0; background-color: rgba(0,0,0,0.5); z-index: 50; flex-direction: column; align-items: center; justify-content: center;">
        <div style="background-color: white; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); width: 100%; max-width: 450px; overflow: hidden; position: relative;">
            <button onclick="closeReceipt()" style="position: absolute; top: 16px; right: 16px; color: #6b7280; background: none; border: none; cursor: pointer;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
            <div style="padding: 32px 32px 16px; border-bottom: 1px solid #e5e7eb; text-align: center;">
                <img src="{{ asset('images/smartbite_logo.png') }}" alt="SmartBite Logo" style="height: 48px; margin: 0 auto 8px; object-fit: contain;">
                <h2 style="font-size: 1.125rem; font-weight: 700; color: #1f2937; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 4px;">Receipt</h2>
                <p style="font-size: 0.875rem; color: #6b7280; margin-top: 4px;" id="receiptOrderId">#ORD-000</p>
                <p style="font-size: 0.75rem; color: #9ca3af;" id="receiptDateTime">Date, Time</p>
            </div>
            <div style="padding: 32px 32px 16px; background-color: #f9fafb;">
                <div style="display: flex; justify-content: space-between; font-size: 0.875rem; color: #4b5563; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px dashed #d1d5db;">
                    <span>Waiter: <strong id="receiptWaiter" style="color: #1f2937;">Name</strong></span>
                    <span>Status: <strong id="receiptStatus" style="color: #16a34a;">Completed</strong></span>
                </div>
                <div style="margin-bottom: 24px;" id="receiptItems">
                    <!-- Items injected here -->
                </div>
                <div style="border-top: 1px solid #d1d5db; padding-top: 16px; display: flex; flex-direction: column; gap: 8px; font-size: 0.875rem; color: #4b5563;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>Subtotal</span>
                        <span id="receiptSubtotal">RM0.00</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>SST (6%)</span>
                        <span id="receiptTax">RM0.00</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 1.125rem; font-weight: 700; color: #1f2937; padding-top: 8px; border-top: 1px dashed #d1d5db; margin-top: 8px;">
                        <span>Total</span>
                        <span id="receiptTotal">RM0.00</span>
                    </div>
                </div>
                <div style="margin-top: 32px; text-align: center; font-size: 0.75rem; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.05em;">
                    Thank you for dining with SmartBite
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Toggle Logic -->
    <script>
        function showReceipt(orderId, dateTime, waiter, status, items, total) {
            document.getElementById('receiptModal').style.display = 'flex';
            document.getElementById('receiptOrderId').textContent = orderId;
            document.getElementById('receiptDateTime').textContent = dateTime;
            document.getElementById('receiptWaiter').textContent = waiter;
            document.getElementById('receiptStatus').textContent = status;
            
            if (status === 'Completed') {
                document.getElementById('receiptStatus').style.color = '#16a34a';
            } else {
                document.getElementById('receiptStatus').style.color = '#ca8a04';
            }

            let itemsHtml = '';
            let subtotal = 0;
            items.forEach(item => {
                let itemTotal = item.qty * item.price;
                subtotal += itemTotal;
                itemsHtml += `
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                        <div style="display: flex; gap: 8px; font-size: 0.875rem; color: #1f2937;">
                            <span style="font-weight: 500;">${item.qty}x</span>
                            <span>${item.name}</span>
                        </div>
                        <span style="font-size: 0.875rem; color: #4b5563;">RM${itemTotal.toFixed(2)}</span>
                    </div>
                `;
            });
            document.getElementById('receiptItems').innerHTML = itemsHtml;
            
            let tax = subtotal * 0.06;
            document.getElementById('receiptSubtotal').textContent = 'RM' + subtotal.toFixed(2);
            document.getElementById('receiptTax').textContent = 'RM' + tax.toFixed(2);
            document.getElementById('receiptTotal').textContent = 'RM' + (subtotal + tax).toFixed(2); // Approximated for display
            // Override with exact total if needed, but for dummy just use param:
            document.getElementById('receiptTotal').textContent = 'RM' + total.toFixed(2);
        }

        function closeReceipt() {
            document.getElementById('receiptModal').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');

            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            });
            
            // --- Category Toggle Logic ---
            const categorySelector = document.getElementById('categorySelector');
            const subViewSelector = document.getElementById('viewSelector');
            const waiterSelector = document.getElementById('waiterSelector');
            const dateRangeSelector = document.getElementById('dateRangeSelector');
            const singleDateSelector = document.getElementById('singleDateSelector');
            
            const categories = {
                'sales': document.getElementById('category-sales'),
                'waste': document.getElementById('category-waste'),
                'trend': document.getElementById('category-trend'),
                'history': document.getElementById('category-history')
            };

            categorySelector.addEventListener('change', (e) => {
                // Hide all categories
                Object.values(categories).forEach(cat => {
                    if (cat) cat.style.display = 'none';
                });
                // Show selected category
                const selectedCat = e.target.value;
                if(categories[selectedCat]) {
                    categories[selectedCat].style.display = 'block';
                }
                
                // Toggle filters based on category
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

            // --- View Toggle Logic (for Sales only) ---
            const sections = {
                'summary': document.getElementById('view-summary'),
                'item': document.getElementById('view-item'),
                'payment': document.getElementById('view-payment')
            };

            viewSelector.addEventListener('change', (e) => {
                // Hide all
                Object.values(sections).forEach(section => section.classList.remove('active'));
                // Show selected
                const selected = e.target.value;
                if(sections[selected]) {
                    sections[selected].classList.add('active');
                }
            });

            // --- Chart.js Setup ---
            
            // 1. Summary Line Chart
            const ctxSummary = document.getElementById('summaryChart').getContext('2d');
            new Chart(ctxSummary, {
                type: 'line',
                data: {
                    labels: ['May 30', 'May 31', 'Jun 01', 'Jun 02', 'Jun 03', 'Jun 04', 'Jun 05'],
                    datasets: [{
                        label: 'Gross Sales',
                        data: [0, 0, 0, 0, 0, 0, 0],
                        borderColor: '#84cc16', // Green line matching design
                        backgroundColor: '#84cc16',
                        tension: 0.1,
                        pointRadius: 4,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#84cc16',
                        pointBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) { return 'RM' + value; },
                                font: { family: "'Inter', sans-serif", size: 10, color: '#94a3b8' }
                            },
                            border: { display: false },
                            grid: { color: '#f1f5f9' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: "'Inter', sans-serif", size: 10, color: '#94a3b8' } }
                        }
                    }
                }
            });

            // 2. Sales by Item Stacked Bar Chart
            const ctxItem = document.getElementById('itemChart').getContext('2d');
            new Chart(ctxItem, {
                type: 'bar',
                data: {
                    labels: ['Jun 01', 'Jun 02', 'Jun 03', 'Jun 04', 'Jun 05', 'Jun 06'],
                    datasets: [
                        {
                            label: 'Nasi Goreng Kampung',
                            data: [0, 0, 0, 0, 0, 35],
                            backgroundColor: '#94a3b8'
                        },
                        {
                            label: 'Nasi Goreng Cina',
                            data: [0, 0, 0, 0, 0, 28],
                            backgroundColor: '#a3e635'
                        },
                        {
                            label: 'Bihun Sup',
                            data: [0, 0, 0, 0, 0, 24],
                            backgroundColor: '#38bdf8'
                        },
                        {
                            label: 'Bihun Goreng',
                            data: [0, 0, 0, 0, 0, 5],
                            backgroundColor: '#f472b6'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: {
                            stacked: true,
                            grid: { display: false },
                            ticks: { font: { family: "'Inter', sans-serif", size: 10, color: '#94a3b8' } }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                stepSize: 25,
                                callback: function(value) { return 'RM' + value + '.00'; },
                                font: { family: "'Inter', sans-serif", size: 10, color: '#94a3b8' }
                            },
                            border: { display: false },
                            grid: { color: '#f1f5f9' }
                        }
                    }
                }
            });

            // 3. Order Trends Doughnut Chart
            const ctxTrend = document.getElementById('trendChart').getContext('2d');
            new Chart(ctxTrend, {
                type: 'doughnut',
                data: {
                    labels: ['Dine-In', 'Takeaway'],
                    datasets: [{
                        data: [75, 25],
                        backgroundColor: ['#84cc16', '#38bdf8'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { font: { family: "'Inter', sans-serif" } } }
                    },
                    cutout: '70%'
                }
            });
        });
    </script>
</body>
</html>

