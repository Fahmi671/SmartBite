<?php

namespace Tests\Support;

use RuntimeException;
use Illuminate\Support\Facades\DB;

/**
 * The real application schema lives in Supabase, not in migrations, so tests
 * build an isolated copy of just the tables/sequences they need in the
 * "smartbite_test" Postgres schema. The public schema is never read or written.
 */
final class TestDatabase
{
    public const SCHEMA = 'smartbite_test';

    /** Child tables first is not required: every table is created before FKs are added. */
    private const TABLES = [
        'Category' => <<<'SQL'
            CREATE TABLE "Category" (
                "Category_ID" varchar(10) NOT NULL,
                "CategoryType" varchar(20) NOT NULL,
                "CategoryName" varchar(50) NOT NULL,
                PRIMARY KEY ("Category_ID")
            )
            SQL,
        'User' => <<<'SQL'
            CREATE TABLE "User" (
                "User_ID" varchar(4) NOT NULL,
                "User_FullName" varchar(100) NOT NULL,
                "User_PhoneNumber" varchar(15) NOT NULL,
                "User_Password" varchar(255) NOT NULL,
                "User_Role" varchar(20) NOT NULL,
                "User_Status" varchar(20) NOT NULL,
                PRIMARY KEY ("User_ID")
            )
            SQL,
        'Manager' => <<<'SQL'
            CREATE TABLE "Manager" (
                "User_ID" varchar(4) NOT NULL,
                "IsOwner" boolean NOT NULL,
                PRIMARY KEY ("User_ID")
            )
            SQL,
        'Waiter' => <<<'SQL'
            CREATE TABLE "Waiter" (
                "User_ID" varchar(4) NOT NULL,
                "EmploymentType" varchar(50) NOT NULL,
                PRIMARY KEY ("User_ID")
            )
            SQL,
        'KitchenStaff' => <<<'SQL'
            CREATE TABLE "KitchenStaff" (
                "User_ID" varchar(4) NOT NULL,
                "StationType" varchar(50) NOT NULL,
                PRIMARY KEY ("User_ID")
            )
            SQL,
        'Modifier' => <<<'SQL'
            CREATE TABLE "Modifier" (
                "Modifier_ID" varchar(10) NOT NULL,
                "ModifierName" varchar(100) NOT NULL,
                "PriceChange" numeric(10,2) NOT NULL,
                PRIMARY KEY ("Modifier_ID")
            )
            SQL,
        'MenuItem' => <<<'SQL'
            CREATE TABLE "MenuItem" (
                "MenuItem_ID" varchar(10) NOT NULL,
                "Manager_User_ID" varchar(4) NOT NULL,
                "Category_ID" varchar(10) NOT NULL,
                "ItemName" varchar(100) NOT NULL,
                "Price" numeric(10,2) NOT NULL,
                "IsAvailable" boolean NOT NULL,
                PRIMARY KEY ("MenuItem_ID")
            )
            SQL,
        'MenuItemModifier' => <<<'SQL'
            CREATE TABLE "MenuItemModifier" (
                "MenuItemModifier_ID" varchar(15) NOT NULL,
                "MenuItem_ID" varchar(10) NOT NULL,
                "Modifier_ID" varchar(10) NOT NULL,
                PRIMARY KEY ("MenuItemModifier_ID")
            )
            SQL,
        'Ingredient' => <<<'SQL'
            CREATE TABLE "Ingredient" (
                "Ingredient_ID" varchar(10) NOT NULL,
                "Category_ID" varchar(10) NOT NULL,
                "IngredientName" varchar(100) NOT NULL,
                "UnitOfMeasure" varchar(20) NOT NULL,
                "MinimumTrigger" numeric(10,2) NOT NULL,
                PRIMARY KEY ("Ingredient_ID")
            )
            SQL,
        'Order' => <<<'SQL'
            CREATE TABLE "Order" (
                "Order_ID" varchar(15) NOT NULL,
                "Waiter_User_ID" varchar(4) NOT NULL,
                "OrderType" varchar(20) NOT NULL,
                "TableNumber" integer,
                "OrderStatus" varchar(20) NOT NULL,
                "TotalAmount" numeric(10,2) NOT NULL,
                "SpecialRemark" varchar(255),
                "OrderDate" date NOT NULL,
                "OrderTime" time NOT NULL,
                PRIMARY KEY ("Order_ID")
            )
            SQL,
        'OrderItem' => <<<'SQL'
            CREATE TABLE "OrderItem" (
                "OrderItem_ID" varchar(15) NOT NULL,
                "Order_ID" varchar(15) NOT NULL,
                "MenuItem_ID" varchar(10) NOT NULL,
                "Quantity" integer NOT NULL,
                "Subtotal" numeric(10,2) NOT NULL,
                "Remark" varchar(255),
                PRIMARY KEY ("OrderItem_ID")
            )
            SQL,
        'OrderItemModifier' => <<<'SQL'
            CREATE TABLE "OrderItemModifier" (
                "OrderItemModifier_ID" varchar(15) NOT NULL,
                "OrderItem_ID" varchar(15) NOT NULL,
                "Modifier_ID" varchar(10) NOT NULL,
                "PriceDifference" numeric(10,2) NOT NULL,
                PRIMARY KEY ("OrderItemModifier_ID")
            )
            SQL,
        'Payment' => <<<'SQL'
            CREATE TABLE "Payment" (
                "Payment_ID" varchar(15) NOT NULL,
                "Order_ID" varchar(15) NOT NULL,
                "PaymentMethod" varchar(20) NOT NULL,
                "AmountPaid" numeric(10,2) NOT NULL,
                "ChangeGiven" numeric(10,2) NOT NULL,
                "PaymentDate" date NOT NULL,
                "PaymentTime" time NOT NULL,
                "ReceiptEmailAddress" varchar(100),
                PRIMARY KEY ("Payment_ID")
            )
            SQL,
        'PaymentItem' => <<<'SQL'
            CREATE TABLE "PaymentItem" (
                "PaymentItem_ID" bigint GENERATED BY DEFAULT AS IDENTITY,
                "Payment_ID" varchar(15) NOT NULL,
                "OrderItem_ID" varchar(15) NOT NULL,
                "QuantityPaid" integer NOT NULL,
                PRIMARY KEY ("PaymentItem_ID"),
                CONSTRAINT paymentitem_payment_orderitem_unique UNIQUE ("Payment_ID", "OrderItem_ID")
            )
            SQL,
        'PrintJob' => <<<'SQL'
            CREATE TABLE "PrintJob" (
                "Print_ID" varchar(10) NOT NULL,
                "Order_ID" varchar(10) NOT NULL,
                "JobType" varchar(20) NOT NULL,
                "Title" varchar(100) NOT NULL,
                "Subtitle" varchar(100),
                "ItemsJson" text NOT NULL,
                "Printed" boolean NOT NULL DEFAULT false,
                "CreatedAt" timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                "PrintedAt" timestamp,
                PRIMARY KEY ("Print_ID")
            )
            SQL,
        'QRPayment' => <<<'SQL'
            CREATE TABLE "QRPayment" (
                "QR_ID" varchar(10) NOT NULL,
                "Manager_User_ID" varchar(4) NOT NULL,
                "QRImage" text NOT NULL,
                PRIMARY KEY ("QR_ID")
            )
            SQL,
        'StockHistoryLog' => <<<'SQL'
            CREATE TABLE "StockHistoryLog" (
                "StockLog_ID" varchar(15) NOT NULL,
                "Ingredient_ID" varchar(10) NOT NULL,
                "LogDate" date NOT NULL,
                "LogTime" time NOT NULL,
                "LogType" varchar(20) NOT NULL,
                "Quantity" numeric(10,2) NOT NULL,
                PRIMARY KEY ("StockLog_ID")
            )
            SQL,
        'WasteLog' => <<<'SQL'
            CREATE TABLE "WasteLog" (
                "WasteLog_ID" varchar(15) NOT NULL,
                "KitchenStaff_User_ID" varchar(4) NOT NULL,
                "Ingredient_ID" varchar(10) NOT NULL,
                "QuantityWaste" numeric(10,2) NOT NULL,
                "Reason" varchar(50) NOT NULL,
                "LogDate" date NOT NULL,
                PRIMARY KEY ("WasteLog_ID")
            )
            SQL,
        'DemandPrediction' => <<<'SQL'
            CREATE TABLE "DemandPrediction" (
                "Prediction_ID" varchar(15) NOT NULL,
                "Ingredient_ID" varchar(10) NOT NULL,
                "PredictionDate" date NOT NULL,
                "TargetDate" date NOT NULL,
                "PredictedQuantity" numeric(10,2) NOT NULL,
                "RecommendedPurchaseAmount" numeric(10,2) NOT NULL,
                PRIMARY KEY ("Prediction_ID")
            )
            SQL,
        'personal_access_tokens' => <<<'SQL'
            CREATE TABLE "personal_access_tokens" (
                "id" bigserial NOT NULL,
                "tokenable_type" varchar(255) NOT NULL,
                "tokenable_id" varchar(4) NOT NULL,
                "name" text NOT NULL,
                "token" varchar(64) NOT NULL,
                "abilities" text,
                "last_used_at" timestamp,
                "expires_at" timestamp,
                "created_at" timestamp,
                "updated_at" timestamp,
                PRIMARY KEY ("id"),
                UNIQUE ("token")
            )
            SQL,
    ];

    private const FOREIGN_KEYS = [
        'ALTER TABLE "Manager" ADD FOREIGN KEY ("User_ID") REFERENCES "User" ("User_ID") ON DELETE CASCADE',
        'ALTER TABLE "Waiter" ADD FOREIGN KEY ("User_ID") REFERENCES "User" ("User_ID") ON DELETE CASCADE',
        'ALTER TABLE "KitchenStaff" ADD FOREIGN KEY ("User_ID") REFERENCES "User" ("User_ID") ON DELETE CASCADE',
        'ALTER TABLE "MenuItem" ADD FOREIGN KEY ("Manager_User_ID") REFERENCES "Manager" ("User_ID")',
        'ALTER TABLE "MenuItem" ADD FOREIGN KEY ("Category_ID") REFERENCES "Category" ("Category_ID")',
        'ALTER TABLE "MenuItemModifier" ADD FOREIGN KEY ("MenuItem_ID") REFERENCES "MenuItem" ("MenuItem_ID")',
        'ALTER TABLE "MenuItemModifier" ADD FOREIGN KEY ("Modifier_ID") REFERENCES "Modifier" ("Modifier_ID")',
        'ALTER TABLE "Ingredient" ADD FOREIGN KEY ("Category_ID") REFERENCES "Category" ("Category_ID")',
        'ALTER TABLE "Order" ADD FOREIGN KEY ("Waiter_User_ID") REFERENCES "Waiter" ("User_ID")',
        'ALTER TABLE "OrderItem" ADD FOREIGN KEY ("Order_ID") REFERENCES "Order" ("Order_ID")',
        'ALTER TABLE "OrderItem" ADD FOREIGN KEY ("MenuItem_ID") REFERENCES "MenuItem" ("MenuItem_ID")',
        'ALTER TABLE "OrderItemModifier" ADD FOREIGN KEY ("OrderItem_ID") REFERENCES "OrderItem" ("OrderItem_ID")',
        'ALTER TABLE "OrderItemModifier" ADD FOREIGN KEY ("Modifier_ID") REFERENCES "Modifier" ("Modifier_ID")',
        'ALTER TABLE "Payment" ADD FOREIGN KEY ("Order_ID") REFERENCES "Order" ("Order_ID")',
        'ALTER TABLE "PaymentItem" ADD FOREIGN KEY ("Payment_ID") REFERENCES "Payment" ("Payment_ID") ON DELETE CASCADE',
        'ALTER TABLE "PaymentItem" ADD FOREIGN KEY ("OrderItem_ID") REFERENCES "OrderItem" ("OrderItem_ID")',
        'ALTER TABLE "PrintJob" ADD FOREIGN KEY ("Order_ID") REFERENCES "Order" ("Order_ID")',
        'ALTER TABLE "QRPayment" ADD FOREIGN KEY ("Manager_User_ID") REFERENCES "Manager" ("User_ID")',
        'ALTER TABLE "StockHistoryLog" ADD FOREIGN KEY ("Ingredient_ID") REFERENCES "Ingredient" ("Ingredient_ID")',
        'ALTER TABLE "WasteLog" ADD FOREIGN KEY ("Ingredient_ID") REFERENCES "Ingredient" ("Ingredient_ID")',
        'ALTER TABLE "WasteLog" ADD FOREIGN KEY ("KitchenStaff_User_ID") REFERENCES "KitchenStaff" ("User_ID")',
    ];

    private const SEQUENCES = [
        'category_id_seq',
        'demand_prediction_id_seq',
        'ingredient_id_seq',
        'kitchenstaff_id_seq',
        'manager_id_seq',
        'menu_item_id_seq',
        'menu_item_modifier_id_seq',
        'modifier_id_seq',
        'order_id_seq',
        'order_item_id_seq',
        'order_item_modifier_id_seq',
        'payment_id_seq',
        'print_job_id_seq',
        'stock_log_id_seq',
        'waiter_id_seq',
        'waste_log_id_seq',
    ];

    /** Drop and rebuild the test schema. Runs once per test process. */
    public static function rebuild(): void
    {
        $current = DB::selectOne('select current_schema() as schema')->schema;

        // Safety check: never run destructive test setup against anything but
        // the throwaway test schema.
        if ($current !== null && $current !== self::SCHEMA) {
            throw new RuntimeException(
                'Refusing to run tests: the connection is using schema "'.$current.'" but tests require "'.self::SCHEMA.'". '
                .'Check DB_SEARCH_PATH in phpunit.xml.'
            );
        }

        $statements = [
            'DROP SCHEMA IF EXISTS '.self::SCHEMA.' CASCADE',
            'CREATE SCHEMA '.self::SCHEMA,
            'SET search_path TO '.self::SCHEMA,
            ...array_values(self::TABLES),
            ...self::FOREIGN_KEYS,
            ...array_map(fn ($sequence) => 'CREATE SEQUENCE '.$sequence.' START WITH 1', self::SEQUENCES),
        ];

        // One round trip instead of ~45: the database is remote.
        DB::unprepared(implode(";\n", $statements));
    }

    /** Empty every table and restart every ID sequence between tests. */
    public static function reset(): void
    {
        $tables = array_map(fn ($table) => '"'.$table.'"', array_keys(self::TABLES));

        DB::unprepared(implode(";\n", [
            'TRUNCATE TABLE '.implode(', ', $tables).' RESTART IDENTITY CASCADE',
            <<<'SQL'
                DO $$
                DECLARE r record;
                BEGIN
                    FOR r IN
                        SELECT sequence_name
                        FROM information_schema.sequences
                        WHERE sequence_schema = 'smartbite_test'
                    LOOP
                        EXECUTE format('ALTER SEQUENCE smartbite_test.%I RESTART WITH 1', r.sequence_name);
                    END LOOP;
                END $$;
                SQL,
        ]));
    }
}
