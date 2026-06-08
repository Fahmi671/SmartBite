<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Menu</title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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

        /* Menu Header Controls */
        .menu-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .add-item-btn {
            background-color: #d9f99d; /* Light green */
            color: #166534; /* Dark green text */
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: background-color 0.2s;
        }

        .add-item-btn:hover {
            background-color: #bef264;
        }

        .item-filter {
            padding: 10px 16px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background-color: var(--white);
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            color: var(--text-main);
            outline: none;
            cursor: pointer;
            min-width: 200px;
        }

        .recipe-btn {
            background-color: var(--white);
            color: #3b82f6;
            border: 1px solid #cbd5e1;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .recipe-btn:hover {
            background-color: #f8fafc;
            border-color: #94a3b8;
            color: #2563eb;
        }

        /* Table Styles */
        .menu-table {
            width: 100%;
            border-collapse: collapse;
        }

        .menu-table th {
            text-align: left;
            padding: 12px 16px;
            font-weight: 600;
            color: var(--text-main);
            font-size: 0.9rem;
            border-bottom: 2px solid var(--border-light);
        }

        .menu-table td {
            padding: 16px;
            font-size: 0.9rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .menu-table tr:hover td {
            background-color: #f8fafc;
        }

        /* Centered column items */
        .text-center {
            text-align: center !important;
        }

        .availability-checkbox {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: #333; /* Dark checkbox matching design */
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
            <h1 class="page-title">Menu</h1>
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
            <div class="card">
                
                <div class="menu-controls">
                    <div style="display: flex; gap: 12px;">
                        <button class="add-item-btn" onclick="window.location.href='/menu/additem'">Add Item</button>
                        <button class="add-item-btn" style="background-color: var(--white); color: var(--text-main); border: 1px solid var(--border-light);" onclick="window.location.href='/menu/listmodifiers'">Manage Modifiers</button>
                    </div>
                    
                    <select class="item-filter">
                        <option>All Item</option>
                        <option>Nasi Goreng</option>
                        <option>Bihun</option>
                    </select>
                </div>

                <!-- Menu Table -->
                <div style="border: 1px solid var(--border-light); border-radius: 8px; overflow: hidden;">
                    <table class="menu-table" style="margin-top: 0;">
                        <thead style="background-color: #f8fafc;">
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th style="text-align: right;">Price</th>
                            <th>Recipe</th>
                            <th class="text-center">Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Nasi Goreng Kampung</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Nasi Goreng Cina</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox"></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Nasi Goreng Cili Padi</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Nasi Goreng Tomyam</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Nasi Goreng Ikan Masin</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Bihun Goreng</a></td>
                            <td>Bihun</td>
                            <td style="text-align: right; font-weight: 500;">RM6.00</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Bihun Sup</a></td>
                            <td>Bihun</td>
                            <td style="text-align: right; font-weight: 500;">RM6.50</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Bihun Tomyam</a></td>
                            <td>Bihun</td>
                            <td style="text-align: right; font-weight: 500;">RM7.50</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #3b82f6; text-decoration: none; font-weight: 500;">Bihun Kungfu</a></td>
                            <td>Bihun</td>
                            <td style="text-align: right; font-weight: 500;">RM8.00</td>
                            <td><button class="recipe-btn" onclick="window.location.href='/menu/viewrecipe'">View Recipe</button></td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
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

