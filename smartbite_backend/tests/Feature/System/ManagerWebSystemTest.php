<?php

namespace Tests\Feature\System;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\SystemTestCase;

class ManagerWebSystemTest extends SystemTestCase
{
    // ------------------------------------------------------------- dashboards

    public function test_dashboard_loads(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $this->pay($order['Order_ID'], ['payment_method' => 'Cash', 'cash_received' => 10])->assertCreated();

        $this->actingAs($this->manager)->get('/dashboard')->assertOk();
    }

    public function test_analytics_dashboard_loads(): void
    {
        $this->actingAs($this->manager)->get('/analytics')->assertOk();
    }

    public function test_manager_can_filter_sales_and_order_history_by_waiter(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $other = $this->createOrder([['menu_item_id' => 'ITM002', 'quantity' => 1]], [], $this->otherWaiter);
        $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay'])->assertCreated();
        $this->pay($other['Order_ID'], ['payment_method' => 'QR Pay'], $this->otherWaiter)->assertCreated();

        $all = $this->actingAs($this->manager)->get('/analytics')->assertOk()->assertSee('All Waiters');
        $this->assertCount(2, $all->viewData('orderHistory'));
        $this->assertMoney(13.5, $all->viewData('grossSales'));

        $filtered = $this->get('/analytics?waiter_id=W002')->assertOk();
        $this->assertSame([$other['Order_ID']], $filtered->viewData('orderHistory')->pluck('Order_ID')->all());
        $this->assertMoney(3.5, $filtered->viewData('grossSales'));
    }

    public function test_waste_log_uses_its_own_date_independently_of_sales_and_waiter_filters(): void
    {
        $this->apiAs($this->kitchen)->postJson('/api/stock/opening', ['entries' => [
            ['ingredient_id' => 'ING001', 'quantity' => 10],
            ['ingredient_id' => 'ING002', 'quantity' => 4],
        ]])->assertOk();
        $this->apiAs($this->kitchen)->postJson('/api/waste', [
            'ingredient_id' => 'ING001', 'quantity' => 0.25, 'reason' => 'Dropped',
        ])->assertCreated();
        $loggedDate = today()->toDateString();
        \Illuminate\Support\Carbon::setTestNow(now()->addDay());
        $this->apiAs($this->kitchen)->postJson('/api/waste', [
            'ingredient_id' => 'ING002', 'quantity' => 2, 'reason' => 'Expired',
        ])->assertCreated();

        $query = http_build_query(['waste_date' => $loggedDate, 'sales_start' => today()->toDateString(),
            'sales_end' => today()->toDateString(), 'waiter_id' => 'W002']);
        $report = $this->actingAs($this->manager)->get('/analytics?'.$query)->assertOk();
        $logs = $report->viewData('wasteLogs');
        $this->assertCount(1, $logs);
        $this->assertSame('Rice', $logs[0]->ingredient->IngredientName);
        $this->assertSame('Dropped', $logs[0]->Reason);
        $this->assertMoney(0.25, $logs[0]->QuantityWaste);
    }

    public function test_weekly_and_monthly_waste_reports_include_their_boundaries_and_total_each_ingredient(): void
    {
        $entries = [
            ['2026-10-25', 'ING001', 9], ['2026-10-26', 'ING001', 1.25],
            ['2026-10-31', 'ING002', 0.5], ['2026-11-01', 'ING001', 2],
            ['2026-11-02', 'ING001', 3], ['2026-11-30', 'ING002', 4], ['2026-12-01', 'ING002', 8],
        ];
        foreach ($entries as $i => [$date, $ingredient, $quantity]) {
            DB::table('WasteLog')->insert([
                'WasteLog_ID' => 'WST'.$i, 'KitchenStaff_User_ID' => $this->kitchen->User_ID,
                'Ingredient_ID' => $ingredient, 'QuantityWaste' => $quantity, 'LogDate' => $date, 'Reason' => 'Expired',
            ]);
        }
        $url = '/analytics?category=waste&waste_date=2026-11-01&waiter_id=W002&waste_period=';
        $weekly = $this->actingAs($this->manager)->get($url.'weekly')->assertOk()->assertSee('Weekly Waste Log')
            ->assertSee('3.250 kg')->assertSee('0.500 kg');
        $this->assertSame(['WST3', 'WST2', 'WST1'], $weekly->viewData('wasteLogs')->pluck('WasteLog_ID')->all());
        $monthly = $this->get($url.'monthly')->assertOk()->assertSee('Monthly Waste Log')
            ->assertSee('5.000 kg')->assertSee('4.000 kg');
        $this->assertSame(['WST5', 'WST4', 'WST3'], $monthly->viewData('wasteLogs')->pluck('WasteLog_ID')->all());
        $this->get('/analytics?category=waste&waste_period=monthly&waste_date=2026-09-12')
            ->assertOk()->assertSee('No kitchen waste was logged for this period.');
    }

    // ------------------------------------------------------------------- menu

    public function test_menu_item_pages_load(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/menu/items')->assertOk();
        $manager->get('/menu/items/add')->assertOk();
        $manager->get('/menu/items/ITM001')->assertOk();
        $manager->get('/menu/items/ITM001/edit')->assertOk();
    }

    public function test_manager_can_add_a_menu_item_with_modifiers(): void
    {
        $this->actingAs($this->manager)
            ->post('/menu/items/add', [
                'item_name' => 'Mee Goreng',
                'category_id' => 'CAT001',
                'price' => 8.50,
                'modifier_ids' => ['MOD001'],
            ])
            ->assertRedirect('/menu/items');

        $this->assertDatabaseHas('MenuItem', [
            'MenuItem_ID' => 'ITM004',
            'ItemName' => 'Mee Goreng',
            'Price' => 8.50,
            'IsAvailable' => true,
        ]);
        $this->assertSame(1, DB::table('MenuItemModifier')->where('MenuItem_ID', 'ITM004')->count());
    }

    public function test_manager_can_add_a_menu_item_without_modifiers(): void
    {
        // Regression: the form omits modifier_ids when no box is checked.
        $this->actingAs($this->manager)
            ->post('/menu/items/add', [
                'item_name' => 'Plain Rice',
                'category_id' => 'CAT001',
                'price' => 2.00,
            ])
            ->assertRedirect('/menu/items');

        $this->assertDatabaseHas('MenuItem', ['MenuItem_ID' => 'ITM004', 'ItemName' => 'Plain Rice']);
        $this->assertSame(0, DB::table('MenuItemModifier')->where('MenuItem_ID', 'ITM004')->count());
    }

    public function test_boolean_columns_can_be_written_with_emulated_prepares(): void
    {
        // Production runs with emulated prepares (config/database.php), while
        // phpunit.xml turns them off. Exercise the production path: Laravel
        // used to bind the bool as a bare 1, which Postgres rejects.
        $options = config('database.connections.pgsql.options');
        config(['database.connections.pgsql.options' => [\PDO::ATTR_EMULATE_PREPARES => true]]);
        DB::purge('pgsql');

        try {
            $this->actingAs($this->manager)
                ->post('/menu/items/add', [
                    'item_name' => 'Emulated',
                    'category_id' => 'CAT001',
                    'price' => 1.00,
                ])
                ->assertRedirect('/menu/items');

            $this->assertDatabaseHas('MenuItem', [
                'ItemName' => 'Emulated',
                'IsAvailable' => true,
            ]);
        } finally {
            config(['database.connections.pgsql.options' => $options]);
            DB::purge('pgsql');
        }
    }

    public function test_duplicate_menu_item_name_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/menu/items/add')
            ->post('/menu/items/add', [
                'item_name' => 'nasi goreng',
                'category_id' => 'CAT001',
                'price' => 1.00,
            ])
            ->assertRedirect('/menu/items/add')
            ->assertSessionHasErrors('item_name');

        $this->assertSame(3, DB::table('MenuItem')->count());
    }

    public function test_manager_can_edit_and_delete_a_menu_item(): void
    {
        $this->actingAs($this->manager)
            ->post('/menu/items/ITM002/edit', [
                'item_name' => 'Teh Tarik Special',
                'category_id' => 'CAT001',
                'price' => 4.20,
                'is_available' => '0',
                'modifier_ids' => ['MOD002'],
            ])
            ->assertRedirect('/menu/items/ITM002');

        $this->assertDatabaseHas('MenuItem', [
            'MenuItem_ID' => 'ITM002',
            'ItemName' => 'Teh Tarik Special',
            'Price' => 4.20,
            'IsAvailable' => false,
        ]);

        $this->actingAs($this->manager)
            ->post('/menu/items/ITM002/delete')
            ->assertRedirect('/menu/items');

        $this->assertDatabaseMissing('MenuItem', ['MenuItem_ID' => 'ITM002']);
        $this->assertSame(0, DB::table('MenuItemModifier')->where('MenuItem_ID', 'ITM002')->count());
    }

    public function test_records_in_use_are_kept_intact_when_delete_is_refused(): void
    {
        $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $links = DB::table('MenuItemModifier')->where('MenuItem_ID', 'ITM001')->count();
        $this->assertGreaterThan(0, $links);
        DB::table('StockHistoryLog')->insert([
            'StockLog_ID' => 'SLG00001', 'Ingredient_ID' => 'ING001', 'LogDate' => now()->toDateString(),
            'LogTime' => '10:00:00', 'LogType' => 'Opening', 'Quantity' => 3,
        ]);
        DB::table('WasteLog')->insert([
            'WasteLog_ID' => 'WST00001', 'KitchenStaff_User_ID' => 'K001', 'Ingredient_ID' => 'ING001',
            'QuantityWaste' => 1, 'LogDate' => now()->toDateString(), 'Reason' => 'Expired',
        ]);

        foreach (['/menu/items/ITM001', '/inventory/ING001', '/staff/W001'] as $path) {
            $this->actingAs($this->manager)->from($path)->post($path.'/delete')
                ->assertRedirect($path)->assertSessionHasErrors('in_use');
        }

        $this->assertSame($links, DB::table('MenuItemModifier')->where('MenuItem_ID', 'ITM001')->count());
        $this->assertDatabaseHas('StockHistoryLog', ['StockLog_ID' => 'SLG00001']);
        $this->assertDatabaseHas('Waiter', ['User_ID' => 'W001']);
    }

    public function test_only_an_active_manager_can_open_manager_pages(): void
    {
        $this->actingAs($this->waiter)->get('/dashboard')->assertForbidden();

        $this->manager->update(['User_Status' => 'Resigned']);
        $this->actingAs($this->manager)->get('/dashboard')->assertForbidden();
    }

    // --------------------------------------------------------------- category

    public function test_category_list_covers_menu_and_inventory_types(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/menu/categories')->assertOk()->assertSee('Main');
        $manager->get('/menu/categories?type=inventory')->assertOk()->assertSee('Raw');
        $manager->get('/menu/categories/add?type=inventory')->assertOk();
    }

    public function test_manager_can_add_edit_and_delete_a_category(): void
    {
        $this->actingAs($this->manager)
            ->post('/menu/categories/add', ['type' => 'menu', 'category_name' => 'Drinks'])
            ->assertRedirect('/menu/categories?type=menu');

        $this->assertDatabaseHas('Category', ['Category_ID' => 'CAT003', 'CategoryType' => 'MenuItem']);

        $this->actingAs($this->manager)
            ->post('/menu/categories/CAT003/edit', ['category_name' => 'Beverages'])
            ->assertRedirect('/menu/categories?type=menu');
        $this->assertDatabaseHas('Category', ['Category_ID' => 'CAT003', 'CategoryName' => 'Beverages']);

        $this->actingAs($this->manager)
            ->post('/menu/categories/CAT003/delete')
            ->assertRedirect('/menu/categories?type=menu');
        $this->assertDatabaseMissing('Category', ['Category_ID' => 'CAT003']);
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/menu/categories/add?type=menu')
            ->post('/menu/categories/add', ['type' => 'menu', 'category_name' => 'main'])
            ->assertSessionHasErrors('category_name');

        $this->assertSame(2, DB::table('Category')->count());
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $this->actingAs($this->manager)
            ->from('/menu/categories')
            ->post('/menu/categories/CAT001/delete')
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('Category', ['Category_ID' => 'CAT001']);
    }

    // --------------------------------------------------------------- modifier

    public function test_modifier_crud_and_in_use_guard(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/menu/modifiers')->assertOk();
        $manager->get('/menu/modifiers/add')->assertOk();

        $manager->post('/menu/modifiers/add', ['modifier_name' => 'Extra Rice', 'price_change' => 1.50])
            ->assertRedirect('/menu/modifiers');
        $this->assertDatabaseHas('Modifier', ['Modifier_ID' => 'MOD004', 'PriceChange' => 1.50]);

        // MOD001 is attached to ITM001, so it cannot be deleted.
        $this->actingAs($this->manager)
            ->from('/menu/modifiers')
            ->post('/menu/modifiers/MOD001/delete')
            ->assertSessionHasErrors('modifier');
        $this->assertDatabaseHas('Modifier', ['Modifier_ID' => 'MOD001']);

        $this->actingAs($this->manager)
            ->post('/menu/modifiers/MOD004/edit', ['modifier_name' => 'Extra Rice Large', 'price_change' => 2.00])
            ->assertRedirect('/menu/modifiers');
        $this->assertDatabaseHas('Modifier', ['Modifier_ID' => 'MOD004', 'ModifierName' => 'Extra Rice Large']);

        $this->actingAs($this->manager)
            ->post('/menu/modifiers/MOD004/delete')
            ->assertRedirect('/menu/modifiers');
        $this->assertDatabaseMissing('Modifier', ['Modifier_ID' => 'MOD004']);
    }

    // ------------------------------------------------------------- ingredient

    public function test_manager_can_add_an_ingredient_with_initial_opening_stock(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/inventory')->assertOk();
        $manager->get('/inventory/add')->assertOk();

        $manager->post('/inventory/add', [
            'ingredient_name' => 'Egg',
            'category_id' => 'CAT002',
            'unit' => 'pcs',
            'min_trigger' => 10,
            'initial_stock' => 30,
        ])->assertRedirect('/inventory');

        // Half pieces are refused.
        $manager->post('/inventory/add', ['ingredient_name' => 'Tofu', 'category_id' => 'CAT002', 'unit' => 'pcs', 'min_trigger' => 1.5, 'initial_stock' => 2.5])
            ->assertSessionHasErrors(['min_trigger', 'initial_stock']);

        $this->assertDatabaseHas('Ingredient', ['Ingredient_ID' => 'ING003', 'IngredientName' => 'Egg']);
        $this->assertDatabaseHas('StockHistoryLog', [
            'Ingredient_ID' => 'ING003',
            'LogType' => 'Opening',
            'Quantity' => 30.00,
            'LogDate' => now()->toDateString(),
        ]);
    }

    public function test_manager_can_edit_an_ingredient_but_not_its_stock(): void
    {
        DB::table('StockHistoryLog')->insert([
            ['StockLog_ID' => 'SLG90001', 'Ingredient_ID' => 'ING001', 'LogDate' => now()->toDateString(), 'LogTime' => '09:00:00', 'LogType' => 'Opening', 'Quantity' => 10],
            ['StockLog_ID' => 'SLG90002', 'Ingredient_ID' => 'ING001', 'LogDate' => now()->toDateString(), 'LogTime' => '10:00:00', 'LogType' => 'Closing', 'Quantity' => 4],
        ]);
        $this->actingAs($this->manager)->get('/inventory/ING001/edit')->assertOk()
            ->assertViewHas('currentStock', 4.0)->assertDontSee('name="current_stock"', false);

        $this->actingAs($this->manager)->post('/inventory/ING001/edit', [
            'ingredient_name' => 'Rice Premium', 'category_id' => 'CAT002', 'unit' => 'kg', 'min_trigger' => 6, 'current_stock' => 25,
        ])->assertRedirect('/inventory');

        $this->assertDatabaseHas('Ingredient', ['Ingredient_ID' => 'ING001', 'IngredientName' => 'Rice Premium', 'MinimumTrigger' => 6]);
        $this->assertEquals([10, 4], DB::table('StockHistoryLog')->orderBy('StockLog_ID')->pluck('Quantity')->map(fn ($q) => (float) $q)->all());
    }

    public function test_too_big_numbers_show_a_message(): void
    {
        $manager = $this->actingAs($this->manager);
        $manager->post('/menu/items/add', ['item_name' => 'Big', 'category_id' => 'CAT001', 'price' => 999999999])
            ->assertSessionHasErrors(['price' => 'The price is too high.']);
        $manager->post('/menu/modifiers/add', ['modifier_name' => 'Big', 'price_change' => 999999999])->assertSessionHasErrors('price_change');
        $manager->post('/inventory/add', ['ingredient_name' => 'Big', 'category_id' => 'CAT002', 'unit' => 'kg', 'min_trigger' => 999999999, 'initial_stock' => 999999999])
            ->assertSessionHasErrors(['min_trigger', 'initial_stock']);
        $kitchen = $this->apiAs($this->kitchen);
        $kitchen->postJson('/api/stock/opening', ['entries' => [['ingredient_id' => 'ING001', 'quantity' => 999999999]]])
            ->assertUnprocessable()->assertJsonPath('message', 'A stock quantity is too high.');
        $kitchen->postJson('/api/stock/restock', ['ingredient_id' => 'ING001', 'quantity' => 999999999])->assertUnprocessable();
    }

    public function test_wrong_report_dates_fall_back_to_the_defaults(): void
    {
        $manager = $this->actingAs($this->manager);
        $usual = $manager->get('/analytics')->assertOk();
        $wrong = $manager->get('/analytics?sales_start=abc&sales_end=2026-13-45&trend_start[]=x&history_start=1&waste_date=abc&waste_period=yearly')->assertOk();
        foreach (['salesStart', 'salesEnd', 'trendStart', 'trendEnd', 'historyStart', 'historyEnd', 'wasteDate', 'wastePeriod'] as $key) {
            $this->assertSame($usual->viewData($key), $wrong->viewData($key), $key);
        }
        $this->assertSame(['2026-10-22', '2026-10-28'], [$usual->viewData('salesStart'), $usual->viewData('salesEnd')]);
    }

    public function test_modifier_names_must_be_different(): void
    {
        $manager = $this->actingAs($this->manager);
        $manager->post('/menu/modifiers/add', ['modifier_name' => ' extra egg ', 'price_change' => 1])->assertSessionHasErrors(['modifier_name' => 'Modifier already exists']);
        $manager->post('/menu/modifiers/MOD002/edit', ['modifier_name' => 'Extra Egg', 'price_change' => 1])->assertSessionHasErrors('modifier_name');
        $manager->post('/menu/modifiers/MOD001/edit', ['modifier_name' => 'EXTRA EGG', 'price_change' => 3])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('Modifier', ['Modifier_ID' => 'MOD001', 'ModifierName' => 'EXTRA EGG', 'PriceChange' => 3]);
    }

    public function test_ticked_modifiers_are_kept_after_an_error(): void
    {
        $ticked = fn (string $page) => preg_match_all('/value="(MOD\d+)"[^>]*checked/', $page, $found) ? $found[1] : [];
        $item = ['item_name' => 'teh tarik', 'category_id' => 'CAT001', 'price' => 5];
        $submit = fn (string $url, array $modifiers) => $ticked($this->actingAs($this->manager)->followingRedirects()->from($url)
            ->post($url, $item + ['modifier_ids' => $modifiers])->assertOk()->assertSee('Item already exists')->getContent());

        $this->assertSame(['MOD001', 'MOD003'], $submit('/menu/items/add', ['MOD001', 'MOD003']));
        $this->assertSame(['MOD003'], $submit('/menu/items/ITM001/edit', ['MOD003']));
        $this->assertSame([], $submit('/menu/items/ITM001/edit', [])); // every tick removed on purpose
        $saved = $ticked($this->actingAs($this->manager)->get('/menu/items/ITM001/edit')->getContent());
        sort($saved);
        $this->assertSame(['MOD001', 'MOD002'], $saved);
    }

    public function test_owner_account_is_protected(): void
    {
        $form = fn (array $changes = []) => array_merge([
            'full_name' => 'Boss', 'phone_number' => '0123456789', 'status' => 'Active', 'role' => 'Manager', 'is_owner' => '1',
        ], $changes);
        $owner = $this->actingAs($this->manager);

        $owner->get('/staff/M001/edit')->assertOk()->assertDontSee('Resigned</option>', false)->assertDontSee('DELETE</button>', false);
        foreach ([['status' => 'Resigned'], ['is_owner' => '0'], ['role' => 'Waiter', 'employment_type' => 'Full-Time']] as $change) {
            $owner->post('/staff/M001/edit', $form($change))->assertSessionHasErrors('role');
        }
        $owner->post('/staff/M001/delete')->assertRedirect('/staff')->assertSessionHasErrors('owner');
        $owner->post('/staff/M001/edit', $form())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('User', ['User_ID' => 'M001', 'User_FullName' => 'Boss', 'User_Role' => 'Manager', 'User_Status' => 'Active']);
        $this->assertDatabaseHas('Manager', ['User_ID' => 'M001', 'IsOwner' => true]);

        // A manager who is not the owner.
        $owner->post('/staff/add', $form(['full_name' => 'Second', 'password' => 'secret@1', 'is_owner' => '0']))->assertSessionHasNoErrors();
        $second = $this->actingAs(\App\Models\User::findOrFail('M002'));
        $second->get('/staff/M001/edit')->assertRedirect('/staff');
        $second->post('/staff/M001/edit', $form(['password' => 'stolen@1']))->assertRedirect('/staff')->assertSessionHasErrors('owner');
        $second->post('/staff/M001/delete')->assertSessionHasErrors('owner');
        $second->post('/staff/M002/edit', $form())->assertSessionHasErrors('is_owner');
        $second->post('/staff/add', $form(['password' => 'secret@1']))->assertSessionHasErrors('is_owner');
        $second->post('/staff/M002/edit', $form(['full_name' => 'Renamed', 'is_owner' => '0']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('User', ['User_ID' => 'M001', 'User_FullName' => 'Boss']);
        $this->assertSame(1, DB::table('Manager')->where('IsOwner', true)->count());

        // Only the owner can make another owner.
        $this->actingAs($this->manager)->post('/staff/M002/edit', $form())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('Manager', ['User_ID' => 'M002', 'IsOwner' => true]);
    }

    public function test_sales_before_2am_count_for_the_day_before(): void
    {
        $sell = function (string $time) {
            \Illuminate\Support\Carbon::setTestNow($time);
            $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
            $this->pay($order['Order_ID'], ['payment_method' => 'Cash', 'cash_received' => 10])->assertCreated();

            return $order['Order_ID'];
        };
        $evening = $sell('2026-10-27 22:00:00');
        $late = $sell('2026-10-28 00:13:00');
        $sales = fn () => $this->actingAs($this->manager)->get('/dashboard')->assertOk()->viewData('todaysSales');
        $this->assertMoney(20, $sales()); // still the 27th
        $next = $sell('2026-10-28 02:00:00');
        $this->assertMoney(10, $sales()); // the 28th

        $report = fn (string $day) => $this->actingAs($this->manager)->get('/analytics?'.http_build_query([
            'sales_start' => $day, 'sales_end' => $day, 'trend_start' => $day, 'trend_end' => $day, 'history_start' => $day, 'history_end' => $day,
        ]))->assertOk();
        $day27 = $report('2026-10-27');
        $this->assertMoney(20, $day27->viewData('grossSales'));
        $this->assertEquals([20], $day27->viewData('summaryTotals'));
        $this->assertEquals([20], $day27->viewData('itemChartDatasets')[0]['data']);
        $this->assertMoney(20, $day27->viewData('paymentBreakdown')[0]['amount']);
        $this->assertSame(2, $day27->viewData('dineInCount'));
        $this->assertEqualsCanonicalizing([$evening, $late], $day27->viewData('orderHistory')->pluck('Order_ID')->all());
        $this->assertSame([$next], $report('2026-10-28')->viewData('orderHistory')->pluck('Order_ID')->all());
        $this->assertDatabaseHas('Order', ['Order_ID' => $late, 'OrderDate' => '2026-10-28']); // the real date is kept
    }

    public function test_ingredient_can_be_deleted_with_its_stock_history(): void
    {
        DB::table('StockHistoryLog')->insert([
            'StockLog_ID' => 'SLG00001',
            'Ingredient_ID' => 'ING002',
            'LogDate' => now()->toDateString(),
            'LogTime' => '10:00:00',
            'LogType' => 'Opening',
            'Quantity' => 3,
        ]);

        $this->actingAs($this->manager)
            ->post('/inventory/ING002/delete')
            ->assertRedirect('/inventory');

        $this->assertDatabaseMissing('Ingredient', ['Ingredient_ID' => 'ING002']);
        $this->assertSame(0, DB::table('StockHistoryLog')->where('Ingredient_ID', 'ING002')->count());
    }

    public function test_duplicate_ingredient_name_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/inventory/add')
            ->post('/inventory/add', [
                'ingredient_name' => 'rice',
                'category_id' => 'CAT002',
                'unit' => 'kg',
                'min_trigger' => 1,
                'initial_stock' => 1,
            ])
            ->assertSessionHasErrors('ingredient_name');

        $this->assertSame(2, DB::table('Ingredient')->count());
    }

    // ------------------------------------------------------------------ staff

    public function test_manager_can_add_staff_for_each_role(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/staff')->assertOk();
        $manager->get('/staff/add')->assertOk();

        $manager->post('/staff/add', [
            'full_name' => 'New Waiter',
            'phone_number' => '0111111111',
            'password' => 'secret@123',
            'status' => 'Active',
            'role' => 'Waiter',
            'employment_type' => 'Full-Time',
        ])->assertRedirect('/staff');

        $this->assertDatabaseHas('User', ['User_ID' => 'W004', 'User_Role' => 'Waiter', 'User_Status' => 'Active']);
        $this->assertDatabaseHas('Waiter', ['User_ID' => 'W004', 'EmploymentType' => 'Full-Time']);

        $this->actingAs($this->manager)->post('/staff/add', [
            'full_name' => 'Second Manager',
            'phone_number' => '0111111112',
            'password' => 'secret@123',
            'status' => 'Active',
            'role' => 'Manager',
            'is_owner' => '1',
        ])->assertRedirect('/staff');

        $this->assertDatabaseHas('User', ['User_ID' => 'M002', 'User_Role' => 'Manager']);
        $this->assertDatabaseHas('Manager', ['User_ID' => 'M002', 'IsOwner' => true]);
    }

    public function test_staff_password_must_be_strong(): void
    {
        $manager = $this->actingAs($this->manager);
        $form = fn (string $password) => [
            'full_name' => 'Strong', 'phone_number' => '0111111111', 'password' => $password,
            'status' => 'Active', 'role' => 'Waiter', 'employment_type' => 'Full-Time',
        ];

        // Too short, no special character, no number, no letter.
        foreach (['abc@12', 'abcd1234', 'abcdef@', '123456@'] as $weak) {
            $manager->post('/staff/add', $form($weak))->assertSessionHasErrors('password');
            $manager->post('/staff/W001/edit', $form($weak))->assertSessionHasErrors('password');
        }
        $this->assertDatabaseMissing('User', ['User_FullName' => 'Strong']);

        $manager->post('/staff/add', $form('abcd@12'))->assertSessionHasNoErrors();
        $manager->post('/staff/W001/edit', $form('abcd@12'))->assertSessionHasNoErrors();
        $this->postJson('/api/login', ['user_id' => 'W001', 'password' => 'abcd@12'])->assertOk();
    }

    public function test_staff_role_details_are_required_for_the_chosen_role(): void
    {
        $this->actingAs($this->manager)
            ->from('/staff/add')
            ->post('/staff/add', [
                'full_name' => 'No Shift',
                'phone_number' => '0111111111',
                'password' => 'secret@123',
                'status' => 'Active',
                'role' => 'Waiter',
            ])
            ->assertSessionHasErrors('employment_type');

        $this->assertDatabaseMissing('User', ['User_FullName' => 'No Shift']);
    }

    public function test_resigning_a_staff_member_revokes_their_tokens(): void
    {
        $this->actingAs($this->manager)->post('/staff/add', [
            'full_name' => 'Soon Gone',
            'phone_number' => '0111111111',
            'password' => 'secret@123',
            'status' => 'Active',
            'role' => 'Waiter',
            'employment_type' => 'Part-Time',
        ])->assertRedirect('/staff');

        $user = User::findOrFail('W004');
        $user->createToken('mobile');
        $this->assertSame(1, DB::table('personal_access_tokens')->where('tokenable_id', 'W004')->count());

        $this->actingAs($this->manager)
            ->post('/staff/W004/edit', [
                'full_name' => 'Soon Gone',
                'phone_number' => '0111111111',
                'password' => '',
                'status' => 'Resigned',
                'role' => 'Waiter',
                'employment_type' => 'Part-Time',
            ])
            ->assertRedirect('/staff');

        $this->assertDatabaseHas('User', ['User_ID' => 'W004', 'User_Status' => 'Resigned']);
        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', 'W004')->count());

        $this->actingAs($this->manager)
            ->post('/staff/W004/delete')
            ->assertRedirect('/staff');
        $this->assertDatabaseMissing('User', ['User_ID' => 'W004']);
        $this->assertDatabaseMissing('Waiter', ['User_ID' => 'W004']);
    }

    // -------------------------------------------------------------------- qr

    public function test_manager_can_upload_and_replace_the_payment_qr_image(): void
    {
        $addresses = [];
        // The second upload replaces the first one instead of adding another.
        foreach (['qr.png' => 'image/png', 'qr2.jpg' => 'image/jpeg'] as $name => $type) {
            $picture = UploadedFile::fake()->image($name, 200, 200);
            $this->actingAs($this->manager)->post('/qr-payment', ['qr_image' => $picture])->assertRedirect('/qr-payment');
            $this->assertSame(['QR0001'], DB::table('QRPayment')->pluck('QR_ID')->all());

            // The manager's page shows it.
            $this->get('/qr-payment')->assertOk()
                ->assertSee('src="data:'.$type.';base64,'.base64_encode($picture->get()).'"', false);

            // The waiter app gets its address, then opens exactly the same picture.
            $addresses[] = $address = $this->apiAs($this->waiter)->getJson('/api/qr-payment')->assertOk()->json('QRImage');
            $opened = $this->get($address)->assertOk()->assertHeader('Content-Type', $type);
            $this->assertSame($picture->get(), $opened->getContent());
        }
        $this->assertNotSame(...$addresses);
    }

    public function test_qr_upload_requires_an_image(): void
    {
        $this->actingAs($this->manager)
            ->from('/qr-payment')
            ->post('/qr-payment', [])
            ->assertSessionHasErrors('qr_image');

        $this->assertSame(0, DB::table('QRPayment')->count());
    }

    public function test_analytics_corrects_swapped_dates_and_splits_the_history_into_pages(): void
    {
        $page = $this->actingAs($this->manager)->get('/analytics?sales_start=2026-10-25&sales_end=2026-10-01')->assertOk();
        $this->assertSame(['2026-10-01', '2026-10-25'], [$page->viewData('salesStart'), $page->viewData('salesEnd')]);

        DB::table('Order')->insert(array_map(fn ($i) => [
            'Order_ID' => sprintf('ORD9%04d', $i), 'Waiter_User_ID' => $this->waiter->User_ID, 'OrderType' => 'Takeaway', 'OrderStatus' => 'Open',
            'TotalAmount' => 1, 'OrderDate' => '2026-10-10', 'OrderTime' => '18:00:00',
        ], range(1, 51)));
        $url = '/analytics?category=history&history_start=2026-10-10&history_end=2026-10-10';
        $this->assertCount(50, $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('Page 1 of 2 (51 orders)')->viewData('orderHistory'));
        $this->assertCount(1, $this->actingAs($this->manager)->get("$url&history_page=2")->assertOk()->viewData('orderHistory'));
    }

    public function test_edit_menu_item_goes_back_to_the_item(): void
    {
        $this->actingAs($this->manager)->get('/menu/items/ITM001/edit')->assertOk()->assertSee('href="/menu/items/ITM001"', false);
    }
}
