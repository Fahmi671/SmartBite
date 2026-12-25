@use('App\Support\IngredientStock')
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Manager - Edit Ingredient</title>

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
            margin-bottom: 16px;
        }
        .form-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 6px;
        }
        .form-input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            outline: none;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
        }
        .form-input:focus {
            border-color: var(--green-600);
        }

        .btn {
            padding: 10px 24px;
            border-radius: 10px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
            <a href="/inventory" class="nav-pill active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>Inventory</a>
            <a href="/staff" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>Staff</a>
            <a href="/demand-prediction" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>Prediction</a>
            <a href="/qr-payment" class="nav-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="14" y1="14" x2="21" y2="14"></line><line x1="14" y1="18" x2="21" y2="18"></line><line x1="14" y1="21" x2="21" y2="21"></line></svg>QR Code</a>
        </nav>
        @include('Auth.LogoutButton')
    </header>

    <div class="layout-container">
        <main class="main-content" id="mainContent">
            <div style="margin-bottom: 24px;">
                <a href="/inventory" class="back-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    Back to Inventory
                </a>
            </div>

            <div class="card" style="max-width: 500px;">
                @if ($errors->any())
                    <div style="margin-bottom: 16px; padding: 12px 16px; background-color: #fee2e2; color: #dc2626; border-radius: 10px; font-size: 0.85rem;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ url('/inventory/'.$ingredient->Ingredient_ID.'/edit') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label class="form-label">Ingredient Name</label>
                        <input type="text" name="ingredient_name" class="form-input" value="{{ old('ingredient_name', $ingredient->IngredientName) }}">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-input">
                            @foreach ($categories as $category)
                                <option value="{{ $category->Category_ID }}" @selected(old('category_id', $ingredient->Category_ID) === $category->Category_ID)>{{ $category->CategoryName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: flex; gap: 16px;">
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label">Current Stock</label>
                            <input type="text" class="form-input" value="{{ $currentStock === null ? 'No count yet' : IngredientStock::format($currentStock, $ingredient->UnitOfMeasure) }}" disabled>
                            <small style="color: var(--text-muted);">Counted by the kitchen</small>
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label">Min. Trigger</label>
                            <input type="number" step="0.001" name="min_trigger" class="form-input" value="{{ old('min_trigger', $ingredient->UnitOfMeasure === 'pcs' ? (int) $ingredient->MinimumTrigger : $ingredient->MinimumTrigger) }}">
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label">Unit</label>
                            <select name="unit" class="form-input">
                                <option value="kg" @selected(old('unit', $ingredient->UnitOfMeasure) === 'kg')>kg</option>
                                <option value="L" @selected(old('unit', $ingredient->UnitOfMeasure) === 'L')>L</option>
                                <option value="pcs" @selected(old('unit', $ingredient->UnitOfMeasure) === 'pcs')>pcs</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; gap: 16px; margin-top: 32px;">
                        <a href="/inventory" class="btn btn-cancel">CANCEL</a>
                        <button type="submit" class="btn btn-save">SAVE CHANGES</button>
                        <button type="button" class="btn btn-delete" onclick="confirmDelete()">DELETE</button>
                    </div>
                </form>

                <form id="deleteForm" action="{{ url('/inventory/'.$ingredient->Ingredient_ID.'/delete') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            </div>
        </main>
    </div>

    <script>
        function confirmDelete() {
            if (confirm('Are you sure you want to delete this ingredient? This cannot be undone.')) {
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>
