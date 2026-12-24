<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Edit Staff Account</title>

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

        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 8px;
        }
        .form-input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            outline: none;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
        }
        .form-input:focus {
            border-color: var(--green-600);
        }
        .form-input:disabled {
            background-color: #f1f5ec;
            color: var(--text-muted);
            cursor: not-allowed;
        }

        .btn {
            padding: 10px 24px;
            border-radius: 10px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.2s;
        }
        .btn-cancel {
            background-color: #e2e8f0;
            color: var(--text-main);
        }
        .btn-cancel:hover {
            background-color: #cbd5e1;
        }
        .btn-save {
            background-color: var(--green-800);
            color: white;
        }
        .btn-save:hover {
            background-color: var(--green-900);
        }
        .btn-delete {
            background-color: #ef4444;
            color: white;
            margin-left: auto;
        }
        .btn-delete:hover {
            background-color: #dc2626;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 8px 16px;
            border-radius: 999px;
            background-color: var(--white);
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
            transition: all 0.2s;
        }
        .back-btn:hover {
            color: var(--green-800);
            background-color: #f6f9f1;
            transform: translateX(-2px);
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
            <div style="margin-bottom: 24px;">
                <a href="/staff" class="back-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    Back to Staff List
                </a>
            </div>

            <div class="card" style="max-width: 600px;">
                @if ($errors->any())
                    <div style="margin-bottom: 16px; padding: 12px 16px; background-color: #fee2e2; color: #dc2626; border-radius: 10px; font-size: 0.85rem;">
                        <ul style="margin: 0; padding-left: 18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ url('/staff/'.$user->User_ID.'/edit') }}" method="POST">
                    @csrf
                    <div style="display: flex; gap: 16px;">
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label">User ID</label>
                            <input type="text" class="form-input" value="{{ $user->User_ID }}" disabled>
                        </div>
                        <div class="form-group" style="flex: 2;">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-input" value="{{ old('full_name', $user->User_FullName) }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone_number" class="form-input" value="{{ old('phone_number', $user->User_PhoneNumber) }}">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div style="position: relative;">
                            <input type="password" id="passwordInput" name="password" class="form-input" placeholder="Leave blank to keep current password">
                            <button type="button" onclick="togglePassword()" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--text-muted);">
                                <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                        <small style="display: block; margin-top: 6px; color: var(--text-muted);">At least 7 characters, with a letter, a number and a special character (like @ or #).</small>
                    </div>

                    <div style="display: flex; gap: 16px; margin-bottom: 20px;">
                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-input" id="roleSelect" onchange="handleRoleChange()">
                                <option value="Manager" @selected(old('role', $user->User_Role) === 'Manager')>Manager</option>
                                @unless ($isOwner)
                                <option value="Waiter" @selected(old('role', $user->User_Role) === 'Waiter')>Waiter</option>
                                <option value="KitchenStaff" @selected(old('role', $user->User_Role) === 'KitchenStaff')>Kitchen Staff</option>
                                @endunless
                            </select>
                        </div>

                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-input">
                                <option value="Active" @selected(old('status', $user->User_Status) === 'Active')>Active</option>
                                @unless ($isOwner)
                                <option value="Resigned" @selected(old('status', $user->User_Status) === 'Resigned')>Resigned</option>
                                @endunless
                            </select>
                        </div>
                    </div>

                    <div class="form-group" id="managerGroup" style="margin-bottom: 32px;">
                        <label class="form-label">Is Owner?</label>
                        <select name="is_owner" class="form-input">
                            @unless ($isOwner)
                            <option value="0" @selected(old('is_owner', $user->manager->IsOwner ?? false) == false)>No</option>
                            @endunless
                            @if ($actorIsOwner)
                            <option value="1" @selected(old('is_owner', $user->manager->IsOwner ?? false) == true)>Yes</option>
                            @endif
                        </select>
                    </div>

                    <div class="form-group" id="employmentTypeGroup" style="margin-bottom: 32px;">
                        <label class="form-label">Employment Type</label>
                        <select name="employment_type" class="form-input">
                            <option value="Full-Time" @selected(old('employment_type', $user->waiter->EmploymentType ?? 'Full-Time') === 'Full-Time')>Full-Time</option>
                            <option value="Part-Time" @selected(old('employment_type', $user->waiter->EmploymentType ?? '') === 'Part-Time')>Part-Time</option>
                        </select>
                    </div>

                    <div class="form-group" id="sectionGroup" style="margin-bottom: 32px;">
                        <label class="form-label">Station Type</label>
                        <select name="station_type" class="form-input">
                            <option value="Cooking" @selected(old('station_type', $user->kitchenStaff->StationType ?? 'Cooking') === 'Cooking')>Cooking</option>
                            <option value="Drinks" @selected(old('station_type', $user->kitchenStaff->StationType ?? '') === 'Drinks')>Drinks</option>
                        </select>
                    </div>

                    <div style="display: flex; gap: 16px;">
                        <a href="/staff" class="btn btn-cancel">CANCEL</a>
                        <button type="submit" class="btn btn-save">SAVE CHANGES</button>
                        @unless ($isOwner)
                        <button type="button" class="btn btn-delete" onclick="confirmDelete()">DELETE</button>
                        @endunless
                    </div>
                </form>

                <form id="deleteForm" action="{{ url('/staff/'.$user->User_ID.'/delete') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            </div>
        </main>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('passwordInput');
            const icon = document.getElementById('eyeIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            } else {
                input.type = 'password';
                icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        }

        function handleRoleChange() {
            const role = document.getElementById('roleSelect').value;
            document.getElementById('managerGroup').style.display = role === 'Manager' ? 'block' : 'none';
            document.getElementById('employmentTypeGroup').style.display = role === 'Waiter' ? 'block' : 'none';
            document.getElementById('sectionGroup').style.display = role === 'KitchenStaff' ? 'block' : 'none';
        }

        function confirmDelete() {
            if (confirm('Are you sure you want to delete this staff account? This cannot be undone.')) {
                document.getElementById('deleteForm').submit();
            }
        }

        // Initialize dynamic fields on load
        handleRoleChange();
    </script>
</body>
</html>
