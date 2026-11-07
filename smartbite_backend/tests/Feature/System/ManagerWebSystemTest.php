<?php

namespace Tests\Feature\System;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
            ->assertSee('3.25 kg')->assertSee('0.50 kg');
        $this->assertSame(['WST3', 'WST2', 'WST1'], $weekly->viewData('wasteLogs')->pluck('WasteLog_ID')->all());
        $monthly = $this->get($url.'monthly')->assertOk()->assertSee('Monthly Waste Log')
            ->assertSee('5.00 kg')->assertSee('4.00 kg');
        $this->assertSame(['WST5', 'WST4', 'WST3'], $monthly->viewData('wasteLogs')->pluck('WasteLog_ID')->all());
        $this->get('/analytics?category=waste&waste_period=monthly&waste_date=2026-09-12')
            ->assertOk()->assertSee('No kitchen waste was logged for this period.');
    }

    // ------------------------------------------------------------------- menu

    public function test_menu_item_pages_load(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/menu/listmenuitem')->assertOk();
        $manager->get('/menu/additem')->assertOk();
        $manager->get('/menu/viewmenuitem/ITM001')->assertOk();
        $manager->get('/menu/editmenuitem/ITM001')->assertOk();
    }

    public function test_manager_can_add_a_menu_item_with_modifiers(): void
    {
        $this->actingAs($this->manager)
            ->post('/menu/additem', [
                'item_name' => 'Mee Goreng',
                'category_id' => 'CAT001',
                'price' => 8.50,
                'modifier_ids' => ['MOD001'],
            ])
            ->assertRedirect('/menu/listmenuitem');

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
            ->post('/menu/additem', [
                'item_name' => 'Plain Rice',
                'category_id' => 'CAT001',
                'price' => 2.00,
            ])
            ->assertRedirect('/menu/listmenuitem');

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
                ->post('/menu/additem', [
                    'item_name' => 'Emulated',
                    'category_id' => 'CAT001',
                    'price' => 1.00,
                ])
                ->assertRedirect('/menu/listmenuitem');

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
            ->from('/menu/additem')
            ->post('/menu/additem', [
                'item_name' => 'nasi goreng',
                'category_id' => 'CAT001',
                'price' => 1.00,
            ])
            ->assertRedirect('/menu/additem')
            ->assertSessionHasErrors('item_name');

        $this->assertSame(3, DB::table('MenuItem')->count());
    }

    public function test_manager_can_edit_and_delete_a_menu_item(): void
    {
        $this->actingAs($this->manager)
            ->post('/menu/editmenuitem/ITM002', [
                'item_name' => 'Teh Tarik Special',
                'category_id' => 'CAT001',
                'price' => 4.20,
                'is_available' => '0',
                'modifier_ids' => ['MOD002'],
            ])
            ->assertRedirect('/menu/viewmenuitem/ITM002');

        $this->assertDatabaseHas('MenuItem', [
            'MenuItem_ID' => 'ITM002',
            'ItemName' => 'Teh Tarik Special',
            'Price' => 4.20,
            'IsAvailable' => false,
        ]);

        $this->actingAs($this->manager)
            ->post('/menu/viewmenuitem/ITM002/delete')
            ->assertRedirect('/menu/listmenuitem');

        $this->assertDatabaseMissing('MenuItem', ['MenuItem_ID' => 'ITM002']);
        $this->assertSame(0, DB::table('MenuItemModifier')->where('MenuItem_ID', 'ITM002')->count());
    }

    // --------------------------------------------------------------- category

    public function test_category_list_covers_menu_and_inventory_types(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/menu/listcategory')->assertOk()->assertSee('Main');
        $manager->get('/menu/listcategory?type=inventory')->assertOk()->assertSee('Raw');
        $manager->get('/menu/addcategory?type=inventory')->assertOk();
    }

    public function test_manager_can_add_edit_and_delete_a_category(): void
    {
        $this->actingAs($this->manager)
            ->post('/menu/addcategory', ['type' => 'menu', 'category_name' => 'Drinks'])
            ->assertRedirect('/menu/listcategory?type=menu');

        $this->assertDatabaseHas('Category', ['Category_ID' => 'CAT003', 'CategoryType' => 'MenuItem']);

        $this->actingAs($this->manager)
            ->post('/menu/editcategory/CAT003', ['category_name' => 'Beverages'])
            ->assertRedirect('/menu/listcategory?type=menu');
        $this->assertDatabaseHas('Category', ['Category_ID' => 'CAT003', 'CategoryName' => 'Beverages']);

        $this->actingAs($this->manager)
            ->post('/menu/editcategory/CAT003/delete')
            ->assertRedirect('/menu/listcategory?type=menu');
        $this->assertDatabaseMissing('Category', ['Category_ID' => 'CAT003']);
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/menu/addcategory?type=menu')
            ->post('/menu/addcategory', ['type' => 'menu', 'category_name' => 'main'])
            ->assertSessionHasErrors('category_name');

        $this->assertSame(2, DB::table('Category')->count());
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $this->actingAs($this->manager)
            ->from('/menu/listcategory')
            ->post('/menu/editcategory/CAT001/delete')
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('Category', ['Category_ID' => 'CAT001']);
    }

    // --------------------------------------------------------------- modifier

    public function test_modifier_crud_and_in_use_guard(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/menu/listmodifiers')->assertOk();
        $manager->get('/menu/addmodifier')->assertOk();

        $manager->post('/menu/addmodifier', ['modifier_name' => 'Extra Rice', 'price_change' => 1.50])
            ->assertRedirect('/menu/listmodifiers');
        $this->assertDatabaseHas('Modifier', ['Modifier_ID' => 'MOD004', 'PriceChange' => 1.50]);

        // MOD001 is attached to ITM001, so it cannot be deleted.
        $this->actingAs($this->manager)
            ->from('/menu/listmodifiers')
            ->post('/menu/editmodifier/MOD001/delete')
            ->assertSessionHasErrors('modifier');
        $this->assertDatabaseHas('Modifier', ['Modifier_ID' => 'MOD001']);

        $this->actingAs($this->manager)
            ->post('/menu/editmodifier/MOD004', ['modifier_name' => 'Extra Rice Large', 'price_change' => 2.00])
            ->assertRedirect('/menu/listmodifiers');
        $this->assertDatabaseHas('Modifier', ['Modifier_ID' => 'MOD004', 'ModifierName' => 'Extra Rice Large']);

        $this->actingAs($this->manager)
            ->post('/menu/editmodifier/MOD004/delete')
            ->assertRedirect('/menu/listmodifiers');
        $this->assertDatabaseMissing('Modifier', ['Modifier_ID' => 'MOD004']);
    }

    // ------------------------------------------------------------- ingredient

    public function test_manager_can_add_an_ingredient_with_initial_opening_stock(): void
    {
        $manager = $this->actingAs($this->manager);

        $manager->get('/inventory/listinventory')->assertOk();
        $manager->get('/inventory/addingredient')->assertOk();

        $manager->post('/inventory/addingredient', [
            'ingredient_name' => 'Egg',
            'category_id' => 'CAT002',
            'unit' => 'pcs',
            'min_trigger' => 10,
            'initial_stock' => 30,
        ])->assertRedirect('/inventory/listinventory');

        $this->assertDatabaseHas('Ingredient', ['Ingredient_ID' => 'ING003', 'IngredientName' => 'Egg']);
        $this->assertDatabaseHas('StockHistoryLog', [
            'Ingredient_ID' => 'ING003',
            'LogType' => 'Opening',
            'Quantity' => 30.00,
            'LogDate' => now()->toDateString(),
        ]);
    }

    public function test_editing_an_ingredient_updates_todays_stock(): void
    {
        $this->actingAs($this->manager)
            ->get('/inventory/editingredient/ING001')
            ->assertOk();

        $this->actingAs($this->manager)
            ->post('/inventory/editingredient/ING001', [
                'ingredient_name' => 'Rice Premium',
                'category_id' => 'CAT002',
                'unit' => 'kg',
                'min_trigger' => 5,
                'current_stock' => 25,
            ])
            ->assertRedirect('/inventory/listinventory');

        $this->assertDatabaseHas('Ingredient', ['Ingredient_ID' => 'ING001', 'IngredientName' => 'Rice Premium']);
        $this->assertDatabaseHas('StockHistoryLog', [
            'Ingredient_ID' => 'ING001',
            'LogType' => 'Opening',
            'Quantity' => 25.00,
        ]);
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
            ->post('/inventory/editingredient/ING002/delete')
            ->assertRedirect('/inventory/listinventory');

        $this->assertDatabaseMissing('Ingredient', ['Ingredient_ID' => 'ING002']);
        $this->assertSame(0, DB::table('StockHistoryLog')->where('Ingredient_ID', 'ING002')->count());
    }

    public function test_duplicate_ingredient_name_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/inventory/addingredient')
            ->post('/inventory/addingredient', [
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

        $manager->get('/staff/listofstaffaccount')->assertOk();
        $manager->get('/staff/addstaffaccount')->assertOk();

        $manager->post('/staff/addstaffaccount', [
            'full_name' => 'New Waiter',
            'phone_number' => '0111111111',
            'password' => 'secret123',
            'status' => 'Active',
            'role' => 'Waiter',
            'employment_type' => 'Full-Time',
        ])->assertRedirect('/staff/listofstaffaccount');

        $this->assertDatabaseHas('User', ['User_ID' => 'W004', 'User_Role' => 'Waiter', 'User_Status' => 'Active']);
        $this->assertDatabaseHas('Waiter', ['User_ID' => 'W004', 'EmploymentType' => 'Full-Time']);

        $this->actingAs($this->manager)->post('/staff/addstaffaccount', [
            'full_name' => 'Second Manager',
            'phone_number' => '0111111112',
            'password' => 'secret123',
            'status' => 'Active',
            'role' => 'Manager',
            'is_owner' => '1',
        ])->assertRedirect('/staff/listofstaffaccount');

        $this->assertDatabaseHas('User', ['User_ID' => 'M002', 'User_Role' => 'Manager']);
        $this->assertDatabaseHas('Manager', ['User_ID' => 'M002', 'IsOwner' => true]);
    }

    public function test_staff_role_details_are_required_for_the_chosen_role(): void
    {
        $this->actingAs($this->manager)
            ->from('/staff/addstaffaccount')
            ->post('/staff/addstaffaccount', [
                'full_name' => 'No Shift',
                'phone_number' => '0111111111',
                'password' => 'secret123',
                'status' => 'Active',
                'role' => 'Waiter',
            ])
            ->assertSessionHasErrors('employment_type');

        $this->assertDatabaseMissing('User', ['User_FullName' => 'No Shift']);
    }

    public function test_resigning_a_staff_member_revokes_their_tokens(): void
    {
        $this->actingAs($this->manager)->post('/staff/addstaffaccount', [
            'full_name' => 'Soon Gone',
            'phone_number' => '0111111111',
            'password' => 'secret123',
            'status' => 'Active',
            'role' => 'Waiter',
            'employment_type' => 'Part-Time',
        ])->assertRedirect('/staff/listofstaffaccount');

        $user = User::findOrFail('W004');
        $user->createToken('mobile');
        $this->assertSame(1, DB::table('personal_access_tokens')->where('tokenable_id', 'W004')->count());

        $this->actingAs($this->manager)
            ->post('/staff/editstaffaccount/W004', [
                'full_name' => 'Soon Gone',
                'phone_number' => '0111111111',
                'password' => '',
                'status' => 'Resigned',
                'role' => 'Waiter',
                'employment_type' => 'Part-Time',
            ])
            ->assertRedirect('/staff/listofstaffaccount');

        $this->assertDatabaseHas('User', ['User_ID' => 'W004', 'User_Status' => 'Resigned']);
        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', 'W004')->count());

        $this->actingAs($this->manager)
            ->post('/staff/editstaffaccount/W004/delete')
            ->assertRedirect('/staff/listofstaffaccount');
        $this->assertDatabaseMissing('User', ['User_ID' => 'W004']);
        $this->assertDatabaseMissing('Waiter', ['User_ID' => 'W004']);
    }

    // -------------------------------------------------------------------- qr

    public function test_manager_can_upload_and_replace_the_payment_qr_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->manager)
            ->post('/qrimage', ['qr_image' => UploadedFile::fake()->image('qr.png', 200, 200)])
            ->assertRedirect('/qrimage');

        $qr = DB::table('QRPayment')->first();
        $this->assertSame('QR0001', $qr->QR_ID);
        $this->assertNotNull($qr->QRImage);

        $this->actingAs($this->manager)->get('/qrimage')->assertOk();

        // The waiter app reads the same image through the API.
        $this->apiAs($this->waiter)
            ->getJson('/api/qr-payment')
            ->assertOk()
            ->assertJsonPath('QRImage', $qr->QRImage);

        // Uploading again replaces the single row instead of adding another.
        $this->actingAs($this->manager)
            ->post('/qrimage', ['qr_image' => UploadedFile::fake()->image('qr2.png', 200, 200)])
            ->assertRedirect('/qrimage');

        $this->assertSame(1, DB::table('QRPayment')->count());
    }

    public function test_qr_upload_requires_an_image(): void
    {
        $this->actingAs($this->manager)
            ->from('/qrimage')
            ->post('/qrimage', [])
            ->assertSessionHasErrors('qr_image');

        $this->assertSame(0, DB::table('QRPayment')->count());
    }
}
