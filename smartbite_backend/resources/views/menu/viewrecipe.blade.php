<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Recipe</title>
    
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
        
        .recipe-title { font-size: 1.25rem; font-weight: 600; margin-bottom: 24px; color: #000; }
        
        .recipe-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .recipe-table th { text-align: left; padding: 12px 0; font-size: 0.9rem; font-weight: 600; border-bottom: 2px solid var(--border-light); color: #000; }
        .recipe-table td { padding: 12px 0; font-size: 0.9rem; border-bottom: 1px solid var(--border-light); }
        
        .form-input, .form-select {
            width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; 
            outline: none; font-family: 'Inter', sans-serif; font-size: 0.9rem;
        }
        .form-input:focus, .form-select:focus { border-color: #94a3b8; }
        
        .add-row td { padding: 16px 8px !important; border-bottom: none; background-color: #f8fafc; border-top: 2px dashed var(--border-light); }
        .add-row:first-child td { border-top: none; }
        
        .btn-icon {
            background-color: var(--primary-yellow); color: #2D3748; border: none; border-radius: 6px;
            padding: 8px 16px; font-weight: 600; cursor: pointer; font-size: 0.9rem;
            display: inline-flex; align-items: center; gap: 6px; transition: background-color 0.2s;
        }
        .btn-icon:hover { background-color: #e6c000; }

        .btn { padding: 8px 24px; border-radius: 4px; font-weight: 600; border: none; cursor: pointer; font-size: 0.9rem; text-decoration: none; display: inline-block; }
        .btn-cancel { background-color: #e2e8f0; color: var(--text-main); }
        .btn-cancel:hover { background-color: #cbd5e1; }
        .btn-save { background-color: #556b2f; color: white; }
        .btn-save:hover { background-color: #4a5d29; }
        
        .clearfix::after { content: ""; clear: both; display: table; }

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
        }
        .back-btn:hover {
            color: var(--text-main);
            background-color: #f8fafc;
            transform: translateX(-2px);
        }
    </style>
</head>
<body>
    
    <header class="topbar">
        <div class="topbar-left">
            <button class="hamburger-btn" id="sidebarToggle">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
            </button>
            <h1 class="page-title">Recipe</h1>
        </div>
        <div class="topbar-right">
            <button class="logout-btn" onclick="window.location.href='/'">Log Out</button>
        </div>
    </header>

    <div class="layout-container">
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

        <main class="main-content" id="mainContent">
            <div style="margin-bottom: 24px;">
                <a href="/menu/listmenuitem" class="back-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    Back to Menu
                </a>
            </div>

            <div class="card" style="max-width: 600px;">
                <h2 class="recipe-title">Nasi Goreng Cina</h2>
                
                <table class="recipe-table">
                    <thead>
                        <tr>
                            <th>Ingredient</th>
                            <th>Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Nasi</td>
                            <td>250g</td>
                        </tr>
                        <tr>
                            <td>Dada Ayam</td>
                            <td>50g</td>
                        </tr>
                        <tr>
                            <td>Telur</td>
                            <td>1 biji</td>
                        </tr>
                        <tr>
                            <td>Sawi</td>
                            <td>30g</td>
                        </tr>
                        <tr>
                            <td>Bawang Putih</td>
                            <td>10g</td>
                        </tr>
                        <tr>
                            <td>Minyak Masak</td>
                            <td>15ml</td>
                        </tr>
                        <!-- Improved Add Ingredient Row -->
                        <tr class="add-row">
                            <td style="padding-right: 12px !important;">
                                <select class="form-select">
                                    <option value="" disabled selected>Select ingredient...</option>
                                    <option>Telur</option>
                                    <option>Cili Padi</option>
                                    <option>Kicap Manis</option>
                                </select>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <input type="number" class="form-input" placeholder="Qty" style="width: 80px;">
                                    <select class="form-select" style="width: auto;">
                                        <option>g</option>
                                        <option>kg</option>
                                        <option>ml</option>
                                        <option>L</option>
                                        <option>biji</option>
                                    </select>
                                    <button class="btn-icon">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                        Add
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <div style="display: flex; gap: 16px; margin-top: 32px;">
                    <a href="/menu/listmenuitem" class="btn btn-cancel">CANCEL</a>
                    <button class="btn btn-save">SAVE</button>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('sidebarToggle').addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('mainContent').classList.toggle('expanded');
        });
    </script>
</body>
</html>

