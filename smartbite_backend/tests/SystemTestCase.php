<?php

namespace Tests;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\TestDatabase;

/**
 * Base class for the end-to-end system tests.
 *
 * Every test starts from the same small restaurant: one manager, two active
 * waiters, one resigned waiter, one kitchen staff member, two categories,
 * three menu items, three modifiers and two ingredients.
 */
abstract class SystemTestCase extends TestCase
{
    private static bool $schemaReady = false;

    protected User $manager;
    protected User $waiter;
    protected User $otherWaiter;
    protected User $resignedWaiter;
    protected User $kitchen;

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$schemaReady) {
            TestDatabase::rebuild();
            self::$schemaReady = true;
        }

        TestDatabase::reset();
        Carbon::setTestNow('2026-10-28 12:30:00');

        $this->seedBaseline();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---------------------------------------------------------------- fixtures

    protected function seedBaseline(): void
    {
        $password = DB::getPdo()->quote(Hash::make('secret123'));

        // The database is remote, so the whole fixture goes in one round trip.
        DB::unprepared(<<<SQL
            INSERT INTO "User" ("User_ID", "User_FullName", "User_PhoneNumber", "User_Password", "User_Role", "User_Status") VALUES
                ('M001', 'Manager One', '0123456789', {$password}, 'Manager', 'Active'),
                ('W001', 'Waiter One', '0123456789', {$password}, 'Waiter', 'Active'),
                ('W002', 'Waiter Two', '0123456789', {$password}, 'Waiter', 'Active'),
                ('W003', 'Waiter Gone', '0123456789', {$password}, 'Waiter', 'Resigned'),
                ('K001', 'Kitchen One', '0123456789', {$password}, 'KitchenStaff', 'Active');

            INSERT INTO "Manager" ("User_ID", "IsOwner") VALUES ('M001', true);

            INSERT INTO "Waiter" ("User_ID", "EmploymentType") VALUES
                ('W001', 'Full-Time'), ('W002', 'Part-Time'), ('W003', 'Full-Time');

            INSERT INTO "KitchenStaff" ("User_ID", "StationType") VALUES ('K001', 'Cooking');

            INSERT INTO "Category" ("Category_ID", "CategoryType", "CategoryName") VALUES
                ('CAT001', 'MenuItem', 'Main'),
                ('CAT002', 'Ingredient', 'Raw');

            INSERT INTO "Modifier" ("Modifier_ID", "ModifierName", "PriceChange") VALUES
                ('MOD001', 'Extra Egg', 2.00),
                ('MOD002', 'Less Sugar', 0.00),
                ('MOD003', 'Staff Discount', -20.00);

            INSERT INTO "MenuItem" ("MenuItem_ID", "Manager_User_ID", "Category_ID", "ItemName", "Price", "IsAvailable") VALUES
                ('ITM001', 'M001', 'CAT001', 'Nasi Goreng', 10.00, true),
                ('ITM002', 'M001', 'CAT001', 'Teh Tarik', 3.50, true),
                ('ITM003', 'M001', 'CAT001', 'Soup of the Day', 5.00, false);

            INSERT INTO "MenuItemModifier" ("MenuItemModifier_ID", "MenuItem_ID", "Modifier_ID") VALUES
                ('MIM001', 'ITM001', 'MOD001'),
                ('MIM002', 'ITM001', 'MOD002'),
                ('MIM003', 'ITM002', 'MOD002');

            INSERT INTO "Ingredient" ("Ingredient_ID", "Category_ID", "IngredientName", "UnitOfMeasure", "MinimumTrigger") VALUES
                ('ING001', 'CAT002', 'Rice', 'kg', 5.00),
                ('ING002', 'CAT002', 'Chicken', 'kg', 2.00);

            -- IDs come from sequences (App\Support\Ids), but these fixtures
            -- insert explicit IDs the sequences don't know about.
            SELECT setval('category_id_seq', 2, true);
            SELECT setval('ingredient_id_seq', 2, true);
            SELECT setval('kitchenstaff_id_seq', 1, true);
            SELECT setval('manager_id_seq', 1, true);
            SELECT setval('menu_item_id_seq', 3, true);
            SELECT setval('menu_item_modifier_id_seq', 3, true);
            SELECT setval('modifier_id_seq', 3, true);
            SELECT setval('waiter_id_seq', 3, true);
            SQL);

        // In-memory models for the tests to act as / create tokens for.
        $this->manager = $this->makeUser('M001', 'Manager One', 'Manager');
        $this->waiter = $this->makeUser('W001', 'Waiter One', 'Waiter');
        $this->otherWaiter = $this->makeUser('W002', 'Waiter Two', 'Waiter');
        $this->resignedWaiter = $this->makeUser('W003', 'Waiter Gone', 'Waiter');
        $this->kitchen = $this->makeUser('K001', 'Kitchen One', 'KitchenStaff');
    }

    protected function makeUser(string $id, string $name, string $role = 'Waiter'): User
    {
        $user = new User([
            'User_ID' => $id,
            'User_FullName' => $name,
            'User_Role' => $role,
            'User_Status' => 'Active',
        ]);
        $user->exists = true;

        return $user;
    }

    // ----------------------------------------------------------------- helpers

    protected function tokenFor(User $user): string
    {
        return $user->createToken('system-test')->plainTextToken;
    }

    /** Authenticate every following API request as this user. */
    protected function apiAs(User $user): static
    {
        // Laravel caches the resolved guard user for the lifetime of the test
        // application, so switching identity mid-test needs a reset.
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->tokenFor($user));
    }

    /**
     * Place an order through the real endpoint and return the decoded body.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $overrides
     */
    protected function createOrder(array $items, array $overrides = [], ?User $waiter = null): array
    {
        return $this->apiAs($waiter ?? $this->waiter)
            ->postJson('/api/orders', array_merge([
                'order_type' => 'Dine-in',
                'table_number' => 1,
                'items' => $items,
            ], $overrides))
            ->assertCreated()
            ->json();
    }

    /** Record a payment through the real endpoint. */
    protected function pay(string $orderId, array $payload, ?User $waiter = null): \Illuminate\Testing\TestResponse
    {
        return $this->apiAs($waiter ?? $this->waiter)
            ->postJson("/api/orders/{$orderId}/payments", $payload);
    }

    protected function assertMoney(float $expected, mixed $actual, string $message = ''): void
    {
        $this->assertEqualsWithDelta($expected, (float) $actual, 0.001, $message);
    }

    protected function stockLogs(string $ingredientId, string $type): \Illuminate\Support\Collection
    {
        return DB::table('StockHistoryLog')
            ->where('Ingredient_ID', $ingredientId)
            ->where('LogType', $type)
            ->get();
    }
}
