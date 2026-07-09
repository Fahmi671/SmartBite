<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Inventory</title>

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

        .add-btn { background-color: var(--green-800); color: #fff; border: none; padding: 10px 20px; border-radius: 10px;
            font-weight: 600; font-size: 0.95rem; cursor: pointer; box-shadow: var(--shadow-sm); transition: background-color 0.2s; }
        .add-btn:hover { background-color: var(--green-900); }

        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { text-align: left; padding: 12px 16px; font-weight: 600; color: var(--text-main); font-size: 0.9rem; border-bottom: 2px solid var(--border-light); }
        .data-table td { padding: 16px; font-size: 0.9rem; border-bottom: 1px solid var(--border-light); }
        .data-table tr:hover td { background-color: #f6f9f1; }

        .alert-text { color: #ef4444; font-weight: 600; }

        .badge { padding: 4px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
        .badge-dry { background-color: #fef08a; color: #854d0e; }
        .badge-produce { background-color: #bbf7d0; color: #166534; }
    </style>
</head>
<body>

    <header class="topnav">
        <a href="/dashboard" class="brand" style="font-weight:800;font-size:1.15rem;color:var(--green-800);text-decoration:none;letter-spacing:-.01em;">SmartBite</a>
        <nav class="nav-pills">
            <a href="/dashboard" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>Home</a>
            <a href="/menu/listmenuitem" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>Menu</a>
            <a href="/inventory/listinventory" class="nav-pill active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>Inventory</a>
            <a href="/staff/listofstaffaccount" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>Staff</a>
            <a href="/prediction/demandprediction" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qrimage" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='/'">Log Out</button>
    </header>

    <div class="layout-container">
        <main class="main-content" id="mainContent">
            <div class="page-head"><h1>Inventory Stock Levels</h1></div>
            <div class="card">
                <div style="display: flex; gap: 12px; margin-bottom: 24px;">
                    <button class="add-btn" style="margin-bottom: 0;" onclick="window.location.href='/inventory/addingredient'">Add Ingredient</button>
                    <button class="add-btn" style="margin-bottom: 0; background-color: var(--white); color: var(--text-main); border: 1px solid var(--border-light);" onclick="window.location.href='/menu/listcategory?type=inventory'">Manage Category</button>
                </div>

                <div style="border: 1px solid var(--border-light); border-radius: 12px; overflow: hidden;">
                    <table class="data-table" style="margin-top: 0;">
                        <thead style="background-color: #f1f5ec;">
                            <tr>
                                <th>Ingredient</th>
                                <th>Category</th>
                                <th style="text-align: right;">Current Stock</th>
                                <th style="text-align: right;">Min. Trigger</th>
                                <th style="text-align: center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s; cursor: pointer;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'" onclick="window.location.href='/inventory/editingredient'">
                                <td style="font-weight: 600;">Tomato</td>
                                <td><span class="badge badge-produce">Produce</span></td>
                                <td style="text-align: right; color: #ef4444; font-weight: 600; font-size: 1.05rem;">2.5 <span style="font-size: 0.85rem; font-weight: 400;">kg</span></td>
                                <td style="text-align: right; color: var(--text-muted);">5.0 <span style="font-size: 0.85rem;">kg</span></td>
                                <td style="text-align: center;"><span style="background-color: #fee2e2; color: #dc2626; padding: 6px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg> Low Stock</span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s; cursor: pointer;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'" onclick="window.location.href='/inventory/editingredient'">
                                <td style="font-weight: 600;">Beras</td>
                                <td><span class="badge badge-dry">Dry Goods</span></td>
                                <td style="text-align: right; font-weight: 600; font-size: 1.05rem;">45.0 <span style="font-size: 0.85rem; font-weight: 400; color: var(--text-muted);">kg</span></td>
                                <td style="text-align: right; color: var(--text-muted);">20.0 <span style="font-size: 0.85rem;">kg</span></td>
                                <td style="text-align: center;"><span style="background-color: #dcfce7; color: #166534; padding: 6px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Optimal</span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s; cursor: pointer;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'" onclick="window.location.href='/inventory/editingredient'">
                                <td style="font-weight: 600;">Dada Ayam</td>
                                <td><span class="badge badge-produce">Produce</span></td>
                                <td style="text-align: right; color: #ef4444; font-weight: 600; font-size: 1.05rem;">8.0 <span style="font-size: 0.85rem; font-weight: 400;">kg</span></td>
                                <td style="text-align: right; color: var(--text-muted);">15.0 <span style="font-size: 0.85rem;">kg</span></td>
                                <td style="text-align: center;"><span style="background-color: #fee2e2; color: #dc2626; padding: 6px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg> Low Stock</span></td>
                            </tr>
                            <tr style="transition: background-color 0.2s; cursor: pointer;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'" onclick="window.location.href='/inventory/editingredient'">
                                <td style="font-weight: 600;">Minyak Masak</td>
                                <td><span class="badge badge-dry">Dry Goods</span></td>
                                <td style="text-align: right; font-weight: 600; font-size: 1.05rem;">12.0 <span style="font-size: 0.85rem; font-weight: 400; color: var(--text-muted);">L</span></td>
                                <td style="text-align: right; color: var(--text-muted);">5.0 <span style="font-size: 0.85rem;">L</span></td>
                                <td style="text-align: center;"><span style="background-color: #dcfce7; color: #166534; padding: 6px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Optimal</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
