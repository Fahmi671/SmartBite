<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Demand Prediction</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
        
        .header-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .date-filter {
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

        /* Table Styles */
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { text-align: left; padding: 12px 16px; font-weight: 600; color: #000; font-size: 0.9rem; border-bottom: 2px solid var(--border-light); }
        .data-table td { padding: 16px; font-size: 0.9rem; border-bottom: 1px solid var(--border-light); }
        .data-table tr:hover td { background-color: #f8fafc; }

        .highlight-text {
            color: #2563eb;
            font-weight: 600;
        }

        .whatsapp-btn {
            background-color: #25D366;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.2s;
        }
        .whatsapp-btn:hover { background-color: #128C7E; }
    </style>
</head>
<body>
    
    <header class="topbar">
        <div class="topbar-left">
            <button class="hamburger-btn" id="sidebarToggle">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
            </button>
            <h1 class="page-title">Demand Prediction Result</h1>
        </div>
        <div class="topbar-right">
            <button class="logout-btn" onclick="window.location.href='/'">Log Out</button>
        </div>
    </header>

    <div class="layout-container">
                <nav class="sidebar" id="sidebar">
            <ul class="nav-menu">
                <li class="nav-item"><a href="/dashboard" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg><span>Home</span></a></li>
                <li class="nav-item"><a href="/menu/listmenuitem" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg><span>Menu</span></a></li>
                <li class="nav-item"><a href="/inventory/listinventory" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg><span>Inventory</span></a></li>
                <li class="nav-item"><a href="/staff/listofstaffaccount" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg><span>Staff Account</span></a></li>
                <li class="nav-item active"><a href="/prediction/demandprediction" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg><span>Prediction</span></a></li>
                <li class="nav-item"><a href="/qrimage" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg><span>QR Code</span></a></li>
            </ul>
        </nav>

        <main class="main-content" id="mainContent">
            <div class="card">
                <div class="header-controls">
                    <h3 style="font-size: 1.1rem; font-weight: 600;">Ingredient Purchase Recommendations</h3>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <select class="date-filter">
                            <option>Next 7 Days (June 07 - June 13)</option>
                            <option>Next 30 Days</option>
                        </select>
                        <button class="btn btn-save" style="padding: 8px 16px; margin: 0;" onclick="showPrediction()">Apply</button>
                    </div>
                </div>
                
                <div id="emptyState" style="text-align: center; padding: 60px 20px; color: var(--text-muted);">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 16px; opacity: 0.5;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <p style="font-size: 1.05rem; font-weight: 500;">No prediction generated yet.</p>
                    <p style="font-size: 0.9rem; margin-top: 8px;">Select a date range above and click Apply to view recommendations.</p>
                </div>

                <div id="predictionResult" style="display: none;">
                <div style="border: 1px solid var(--border-light); border-radius: 8px; overflow: hidden;">
                    <table class="data-table" style="margin-top: 0;">
                        <thead style="background-color: #f8fafc;">
                        <tr>
                            <th>Ingredient</th>
                            <th>Unit</th>
                            <th>Target Date</th>
                            <th style="text-align: right;">Predicted Quantity</th>
                            <th style="text-align: right;">Recommended Purchase Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td>Tomato</td>
                            <td>kg</td>
                            <td>June 13, 2026</td>
                            <td style="text-align: right; font-weight: 500;">25.0</td>
                            <td class="highlight-text" style="text-align: right;">+30.0 kg</td>
                            <td>
                                <button class="whatsapp-btn" onclick="window.open('https://wa.me/60123456789?text=Hello%20Pembekal%20Sayur%20Segar,%20nak%20order%2030.0%20kg%20Tomato.', '_blank')">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
                                    Send to Supplier
                                </button>
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td>Beras</td>
                            <td>kg</td>
                            <td>June 13, 2026</td>
                            <td style="text-align: right; font-weight: 500;">15.0</td>
                            <td style="text-align: right; color: var(--text-muted);">None (Stock Sufficient)</td>
                            <td>-</td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td>Dada Ayam</td>
                            <td>kg</td>
                            <td>June 13, 2026</td>
                            <td style="text-align: right; font-weight: 500;">40.0</td>
                            <td class="highlight-text" style="text-align: right;">+45.0 kg</td>
                            <td>
                                <button class="whatsapp-btn" onclick="window.open('https://wa.me/60112233445?text=Hello%20Pembekal%20Ayam%20Segar,%20nak%20order%2045.0%20kg%20Dada%20Ayam.', '_blank')">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
                                    Send to Supplier
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('sidebarToggle').addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('mainContent').classList.toggle('expanded');
        });

        function showPrediction() {
            document.getElementById('emptyState').style.display = 'none';
            document.getElementById('predictionResult').style.display = 'block';
        }
    </script>
</body>
</html>
