<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Menu Modifiers</title>
    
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

        /* Topbar */
        .topbar {
            position: fixed; top: 0; left: 0; right: 0; height: var(--topbar-height);
            background-color: var(--primary-yellow); display: flex; justify-content: space-between; align-items: center;
            padding: 0 24px; z-index: 50; box-shadow: var(--shadow-sm);
        }

        .topbar-left { display: flex; align-items: center; gap: 16px; }
        .hamburger-btn { background: none; border: none; cursor: pointer; color: var(--text-main); padding: 8px; border-radius: 8px; }
        .page-title { font-size: 1.25rem; font-weight: 600; }
        
        .logout-btn {
            background-color: var(--white); border: 1px solid rgba(0,0,0,0.1); padding: 8px 16px;
            border-radius: 20px; font-weight: 500; font-size: 0.9rem; cursor: pointer; transition: background-color 0.2s;
        }
        .logout-btn:hover { background-color: #f8fafc; }

        /* Layout */
        .layout-container { display: flex; margin-top: var(--topbar-height); min-height: calc(100vh - var(--topbar-height)); }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width); background-color: var(--white); border-right: 1px solid var(--border-light);
            position: fixed; top: var(--topbar-height); bottom: 0; left: 0; z-index: 40; overflow-y: auto; transition: transform 0.3s;
        }
        .sidebar.collapsed { transform: translateX(-100%); }

        .nav-menu { list-style: none; padding: 16px 0; }
        .nav-item { margin: 4px 16px; }
        .nav-link {
            display: flex; align-items: center; gap: 12px; padding: 12px 16px; text-decoration: none;
            color: var(--text-main); border-radius: 8px; font-weight: 500; transition: all 0.2s;
        }
        .nav-link:hover { background-color: var(--bg-light); }
        .nav-item.active .nav-link { background-color: #e2e8f0; font-weight: 600; }
        .nav-icon { color: var(--text-muted); }
        .nav-item.active .nav-icon { color: #f97316; }

        /* Main Content */
        .main-content { flex: 1; margin-left: var(--sidebar-width); padding: 32px; transition: margin-left 0.3s; }
        .main-content.expanded { margin-left: 0; }

        .card {
            background-color: var(--white); border-radius: 8px; box-shadow: var(--shadow-sm);
            padding: 24px; border: 1px solid var(--border-light);
        }
        
        .header-controls {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;
        }
        
        .btn {
            padding: 10px 20px; border-radius: 6px; font-weight: 600; border: none; cursor: pointer;
            font-size: 0.95rem; text-decoration: none; transition: background-color 0.2s;
        }
        .btn-primary { background-color: #556b2f; color: white; }
        .btn-primary:hover { background-color: #4a5d29; }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 8px 16px;
            border-radius: 20px;
            background-color: var(--white);
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
            transition: all 0.2s;
            margin-bottom: 24px;
        }
        .back-btn:hover {
            color: var(--text-main);
            background-color: #f8fafc;
            transform: translateX(-2px);
        }

        /* Table */
        .data-table {
            width: 100%; border-collapse: collapse; text-align: left;
        }
        .data-table th {
            padding: 12px 16px; font-weight: 600; color: var(--text-main); font-size: 0.9rem;
            border-bottom: 2px solid var(--border-light);
        }
        .data-table td {
            padding: 16px; border-bottom: 1px solid var(--border-light); color: var(--text-main); font-size: 0.95rem;
        }
        
        .badge {
            padding: 4px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: 600;
        }
        .badge-positive { background-color: #dcfce7; color: #166534; }
        .badge-negative { background-color: #fee2e2; color: #991b1b; }
        .badge-neutral { background-color: #f1f5f9; color: #475569; }

    </style>
</head>
<body>
    
    <header class="topbar">
        <div class="topbar-left">
            <button class="hamburger-btn" id="sidebarToggle">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
            </button>
            <h1 class="page-title">Manage Order Modifiers</h1>
        </div>
        <div class="topbar-right">
            <button class="logout-btn" onclick="window.location.href='/'">Log Out</button>
        </div>
    </header>

    <div class="layout-container">
        <!-- Sidebar -->
                <nav class="sidebar" id="sidebar">
            <ul class="nav-menu">
                <li class="nav-item"><a href="/dashboard" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg><span>Home</span></a></li>
                <li class="nav-item active"><a href="/menu/listmenuitem" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg><span>Menu</span></a></li>
                <li class="nav-item"><a href="/inventory/listinventory" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg><span>Inventory</span></a></li>
                <li class="nav-item"><a href="/staff/listofstaffaccount" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg><span>Staff Account</span></a></li>
                <li class="nav-item"><a href="/prediction/demandprediction" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg><span>Prediction</span></a></li>
                <li class="nav-item"><a href="/qrimage" class="nav-link"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg><span>QR Code</span></a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <a href="/menu/listmenuitem" class="back-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Back to Menu Items
            </a>

            <div class="card">
                <div class="header-controls">
                    <h3 style="font-size: 1.1rem; font-weight: 600;">Standard Order Modifiers & Add-ons</h3>
                    <button class="btn btn-primary" onclick="window.location.href='/menu/addmodifier'">Add Modifier</button>
                </div>

                <div style="border: 1px solid var(--border-light); border-radius: 8px; overflow: hidden;">
                    <table class="data-table">
                        <thead style="background-color: #f8fafc;">
                            <tr>
                                <th>Modifier Name</th>
                                <th>Type</th>
                                <th style="text-align: right;">Price Change</th>
                                <th>Linked Ingredient</th>
                                <th style="text-align: right;">Stock Adjustment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr onclick="window.location.href='/menu/editmodifier'" style="cursor: pointer; transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight: 600;">Tambah Telur Mata</td>
                                <td><span class="badge badge-neutral">Add-on</span></td>
                                <td style="text-align: right; color: #166534; font-weight: 500;">+RM 1.50</td>
                                <td>Telur</td>
                                <td style="text-align: right;"><span class="badge badge-negative">-1 unit</span></td>
                            </tr>
                            <tr onclick="window.location.href='/menu/editmodifier'" style="cursor: pointer; transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight: 600;">Tiada Sayur</td>
                                <td><span class="badge badge-neutral">Removal</span></td>
                                <td style="text-align: right; color: var(--text-muted);">RM 0.00</td>
                                <td>Sawi</td>
                                <td style="text-align: right;"><span class="badge badge-positive">+20 g</span></td>
                            </tr>
                            <tr onclick="window.location.href='/menu/editmodifier'" style="cursor: pointer; transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td style="font-weight: 600;">Ayam Lebih</td>
                                <td><span class="badge badge-neutral">Add-on</span></td>
                                <td style="text-align: right; color: #166534; font-weight: 500;">+RM 3.00</td>
                                <td>Ayam</td>
                                <td style="text-align: right;"><span class="badge badge-negative">-50 g</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Sidebar Toggle Logic -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');

            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            });
        });
    </script>
</body>
</html>
