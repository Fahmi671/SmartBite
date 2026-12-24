<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Staff Account</title>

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

        .add-staff-btn {
            background-color: var(--green-800);
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: background-color 0.2s;
            margin-bottom: 24px;
        }
        .add-staff-btn:hover {
            background-color: var(--green-900);
        }

        .staff-table {
            width: 100%;
            border-collapse: collapse;
        }
        .staff-table th {
            text-align: left;
            padding: 12px 16px;
            font-weight: 600;
            color: var(--text-main);
            font-size: 0.9rem;
            border-bottom: 2px solid var(--border-light);
        }
        .staff-table td {
            padding: 16px;
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border-light);
        }
        .staff-table tr:hover td {
            background-color: #f6f9f1;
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
            <a href="/staff" class="nav-pill active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>Staff</a>
            <a href="/demand-prediction" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qr-payment" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        @include('Auth.LogoutButton')
    </header>

    <div class="layout-container">
        <main class="main-content" id="mainContent">
            <div class="page-head"><h1>Manage Staff Account</h1></div>

            @if (session('success'))
                <div style="margin-bottom: 16px; padding: 12px 16px; background-color: #dcfce7; color: #166534; border-radius: 10px; font-weight: 600;">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div style="margin-bottom: 16px; padding: 12px 16px; background-color: #fee2e2; color: #dc2626; border-radius: 10px; font-weight: 600;">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="card">
                <button class="add-staff-btn" onclick="window.location.href='/staff/add'">Add Staff Account</button>

                <div style="border: 1px solid var(--border-light); border-radius: 12px; overflow: hidden;">
                    <table class="staff-table" style="margin-top: 0;">
                        <thead style="background-color: #f1f5ec;">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Phone Number</th>
                            <th>Role</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $person)
                            <tr style="border-bottom: 1px solid var(--border-light); transition: background-color 0.2s; cursor: pointer;" onmouseover="this.style.backgroundColor='#f6f9f1'" onmouseout="this.style.backgroundColor='transparent'" onclick="window.location.href='/staff/{{ $person->User_ID }}/edit'">
                                <td>{{ $person->User_ID }}</td>
                                <td style="font-weight: 500;">{{ $person->User_FullName }}</td>
                                <td>{{ $person->User_PhoneNumber }}</td>
                                <td>
                                    @if ($person->User_Role === 'KitchenStaff')
                                        Kitchen Staff - {{ $person->kitchenStaff->StationType ?? '' }}
                                    @else
                                        {{ $person->User_Role }}
                                    @endif
                                </td>
                                <td>
                                    <span style="background-color: {{ $person->User_Status === 'Active' ? '#dcfce7' : '#fee2e2' }}; color: {{ $person->User_Status === 'Active' ? '#166534' : '#dc2626' }}; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">{{ $person->User_Status }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
