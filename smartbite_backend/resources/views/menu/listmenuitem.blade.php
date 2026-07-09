<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Menu</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --green-900:#14532d; --green-800:#166534; --green-700:#15803d; --green-600:#16a34a;
            --lime-500:#84cc16; --lime-400:#a3e635;
            --primary-yellow:#166534;
            --bg-light:#f5f7f0;
            --text-main:#1a2e22;
            --text-muted:#5f6b62;
            --border-light:#e4e8df;
            --white:#ffffff;
            --shadow-sm:0 1px 3px rgba(20,50,30,.06);
            --shadow-md:0 8px 24px rgba(20,50,30,.08);
            --nav-h:64px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:var(--bg-light); color:var(--text-main); }

        .topnav { position:sticky; top:0; z-index:50; display:flex; align-items:center; gap:20px;
            height:var(--nav-h); background:#fff; border-bottom:1px solid var(--border-light);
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
        .logout-btn { flex-shrink:0; background:#fff; border:1px solid var(--border-light); color:var(--green-800);
            padding:8px 18px; border-radius:999px; font-weight:600; font-size:.9rem; cursor:pointer; transition:.15s; }
        .logout-btn:hover { background:#eef3e8; }

        .layout-container { display:block; }
        .main-content { max-width:1180px; margin:0 auto; padding:32px 24px; }
        .card { background:var(--white); border-radius:16px; box-shadow:var(--shadow-sm); padding:24px; border:1px solid var(--border-light); }

        /* Menu Header Controls */
        .menu-controls { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }

        .add-item-btn { background-color:#166534; color:#fff; border:none; padding:10px 20px; border-radius:10px;
            font-weight:600; font-size:0.95rem; cursor:pointer; box-shadow:var(--shadow-sm); transition:background-color 0.2s; }
        .add-item-btn:hover { background-color:#14532d; }

        .item-filter { padding:10px 16px; border:1px solid var(--border-light); border-radius:10px; background-color:var(--white);
            font-family:'Inter',sans-serif; font-size:0.95rem; color:var(--text-main); outline:none; cursor:pointer; min-width:200px; }

        /* Table Styles */
        .menu-table { width:100%; border-collapse:collapse; }
        .menu-table th { text-align:left; padding:12px 16px; font-weight:600; color:var(--text-main); font-size:0.9rem; border-bottom:2px solid var(--border-light); }
        .menu-table td { padding:16px; font-size:0.9rem; border-bottom:1px solid #eef1ea; }
        .menu-table tr:hover td { background-color:#f6f9f1; }

        .text-center { text-align:center !important; }
        .availability-checkbox { width:16px; height:16px; cursor:pointer; accent-color:#166534; }
    </style>
</head>
<body>

    <header class="topnav">
        <a href="/dashboard" class="brand" style="font-weight:800;font-size:1.15rem;color:var(--green-800);text-decoration:none;letter-spacing:-.01em;">SmartBite</a>
        <nav class="nav-pills">
            <a href="/dashboard" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>Home</a>
            <a href="/menu/listmenuitem" class="nav-pill active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>Menu</a>
            <a href="/inventory/listinventory" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>Inventory</a>
            <a href="/staff/listofstaffaccount" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>Staff</a>
            <a href="/prediction/demandprediction" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qrimage" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='/'">Log Out</button>
    </header>

    <div class="layout-container">
        <main class="main-content" id="mainContent">
            <div class="page-head"><h1>Menu Items</h1></div>
            <div class="card">

                <div class="menu-controls">
                    <div style="display: flex; gap: 12px;">
                        <button class="add-item-btn" onclick="window.location.href='/menu/additem'">Add Item</button>
                        <button class="add-item-btn" style="background-color: var(--white); color: var(--text-main); border: 1px solid var(--border-light);" onclick="window.location.href='/menu/listmodifiers'">Manage Modifiers</button>
                        <button class="add-item-btn" style="background-color: var(--white); color: var(--text-main); border: 1px solid var(--border-light);" onclick="window.location.href='/menu/listcategory?type=menu'">Manage Category</button>
                    </div>

                    <select class="item-filter">
                        <option>All Item</option>
                        <option>Nasi Goreng</option>
                        <option>Bihun</option>
                    </select>
                </div>

                <!-- Menu Table -->
                <div style="border: 1px solid var(--border-light); border-radius: 12px; overflow: hidden;">
                    <table class="menu-table" style="margin-top: 0;">
                        <thead style="background-color: #f1f5ec;">
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th style="text-align: right;">Price</th>
                            <th class="text-center">Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Nasi Goreng Kampung</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Nasi Goreng Cina</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox"></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Nasi Goreng Cili Padi</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Nasi Goreng Tomyam</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Nasi Goreng Ikan Masin</a></td>
                            <td>Nasi Goreng</td>
                            <td style="text-align: right; font-weight: 500;">RM7.00</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Bihun Goreng</a></td>
                            <td>Bihun</td>
                            <td style="text-align: right; font-weight: 500;">RM6.00</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Bihun Sup</a></td>
                            <td>Bihun</td>
                            <td style="text-align: right; font-weight: 500;">RM6.50</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Bihun Tomyam</a></td>
                            <td>Bihun</td>
                            <td style="text-align: right; font-weight: 500;">RM7.50</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'">
                            <td><a href="/menu/viewmenuitem" style="color: #15803d; text-decoration: none; font-weight: 600;">Bihun Kungfu</a></td>
                            <td>Bihun</td>
                            <td style="text-align: right; font-weight: 500;">RM8.00</td>
                            <td class="text-center"><input type="checkbox" class="availability-checkbox" checked></td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
