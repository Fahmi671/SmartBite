<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Generates ~3 months of realistic mamak-restaurant demo data on top of
 * whatever's already seeded: a full menu (categories, ingredients,
 * modifiers, menu items), 90 days of orders/items/payments with realistic
 * daily/weekly volume patterns, and 90 days of stock history + waste logs
 * per ingredient. Run with:
 *   php artisan db:seed --class=ThreeMonthDemoDataSeeder
 *
 * Non-destructive — only adds rows, using IDs that continue on from
 * whatever already exists (never deletes or overwrites existing data).
 */
class ThreeMonthDemoDataSeeder extends Seeder
{
    private const DAYS = 90;

    private array $menuCategoryIds = [];
    private array $ingredientCategoryIds = [];
    private array $ingredientIds = [];
    private array $modifierIds = [];
    private array $menuItems = []; // MenuItem_ID => ['price' => float, 'category' => string]

    public function run(): void
    {
        DB::transaction(function () {
            $this->seedCategories();
            $this->seedIngredients();
            $this->seedModifiers();
            $this->seedMenuItems();
            $this->seedMenuItemModifiers();
        });

        $this->seedOrders();
        $this->seedStockAndWaste();

        $this->command?->info('Three-month demo data generation complete.');
    }

    // ------------------------------------------------------------------
    // Reference data
    // ------------------------------------------------------------------

    private function seedCategories(): void
    {
        $next = $this->nextNumber('Category', 'Category_ID', 'CAT');

        $menuCategories = ['Mee', 'Roti', 'Minuman', 'Sampingan'];
        $ingredientCategories = ['Daging & Ayam', 'Makanan Laut', 'Tenusu & Telur', 'Barangan Kering & Rempah', 'Minuman Asas'];

        $rows = [];
        foreach ($menuCategories as $name) {
            $id = 'CAT'.str_pad((string) $next++, 3, '0', STR_PAD_LEFT);
            $this->menuCategoryIds[$name] = $id;
            $rows[] = ['Category_ID' => $id, 'CategoryType' => 'MenuItem', 'CategoryName' => $name];
        }
        foreach ($ingredientCategories as $name) {
            $id = 'CAT'.str_pad((string) $next++, 3, '0', STR_PAD_LEFT);
            $this->ingredientCategoryIds[$name] = $id;
            $rows[] = ['Category_ID' => $id, 'CategoryType' => 'Ingredient', 'CategoryName' => $name];
        }
        DB::table('Category')->insert($rows);

        // Existing categories from earlier testing — reuse rather than duplicate.
        $this->menuCategoryIds['Nasi Goreng'] = 'CAT001';
        $this->menuCategoryIds['Bihun'] = 'CAT002';
        $this->ingredientCategoryIds['Produce'] = 'CAT003';
    }

    private function seedIngredients(): void
    {
        $next = $this->nextNumber('Ingredient', 'Ingredient_ID', 'ING');

        // name => [category, unit, minimum trigger, baseline daily usage]
        $defs = [
            'Rice' => ['Barangan Kering & Rempah', 'kg', 8.0, 15.0],
            'Bihun' => ['Barangan Kering & Rempah', 'kg', 4.0, 8.0],
            'Mee Kuning' => ['Barangan Kering & Rempah', 'kg', 4.0, 8.0],
            'Egg' => ['Tenusu & Telur', 'dozen', 3.0, 6.0],
            'Chicken' => ['Daging & Ayam', 'kg', 5.0, 10.0],
            'Prawn' => ['Makanan Laut', 'kg', 3.0, 5.0],
            'Anchovies' => ['Makanan Laut', 'kg', 1.5, 2.5],
            'Onion' => ['Produce', 'kg', 3.0, 5.0],
            'Garlic' => ['Produce', 'kg', 1.0, 1.5],
            'Chili' => ['Produce', 'kg', 1.5, 2.0],
            'Cucumber' => ['Produce', 'kg', 2.0, 3.0],
            'Cooking Oil' => ['Barangan Kering & Rempah', 'liter', 4.0, 6.0],
            'Soy Sauce' => ['Barangan Kering & Rempah', 'liter', 1.0, 1.5],
            'Sugar' => ['Barangan Kering & Rempah', 'kg', 3.0, 4.0],
            'Tea Leaves' => ['Minuman Asas', 'kg', 1.0, 1.2],
            'Condensed Milk' => ['Minuman Asas', 'can', 5.0, 8.0],
            'Coffee Powder' => ['Minuman Asas', 'kg', 1.0, 1.5],
            'Bread' => ['Barangan Kering & Rempah', 'loaf', 3.0, 5.0],
            'Butter' => ['Tenusu & Telur', 'kg', 1.0, 1.5],
        ];

        $rows = [];
        $baselines = ['ING001' => 4.0]; // existing Tomato
        foreach ($defs as $name => [$categoryName, $unit, $minTrigger, $baseline]) {
            $id = 'ING'.str_pad((string) $next++, 3, '0', STR_PAD_LEFT);
            $this->ingredientIds[$name] = $id;
            $baselines[$id] = $baseline;
            $rows[] = [
                'Ingredient_ID' => $id,
                'Category_ID' => $this->ingredientCategoryIds[$categoryName],
                'IngredientName' => $name,
                'UnitOfMeasure' => $unit,
                'MinimumTrigger' => $minTrigger,
            ];
        }
        DB::table('Ingredient')->insert($rows);

        $this->ingredientIds['Tomato'] = 'ING001';
        $this->ingredientBaselines = $baselines;
    }

    private array $ingredientBaselines = [];

    /**
     * Repopulates $ingredientIds/$ingredientBaselines from the DB by name,
     * without re-inserting anything — lets seedStockAndWaste() be re-run
     * standalone (e.g. after a fix) without re-running the reference-data
     * and order seeding that would duplicate rows.
     */
    public function rebuildIngredientStateFromDatabase(): void
    {
        $baselineByName = [
            'Tomato' => 4.0, 'Rice' => 15.0, 'Bihun' => 8.0, 'Mee Kuning' => 8.0, 'Egg' => 6.0,
            'Chicken' => 10.0, 'Prawn' => 5.0, 'Anchovies' => 2.5, 'Onion' => 5.0, 'Garlic' => 1.5,
            'Chili' => 2.0, 'Cucumber' => 3.0, 'Cooking Oil' => 6.0, 'Soy Sauce' => 1.5, 'Sugar' => 4.0,
            'Tea Leaves' => 1.2, 'Condensed Milk' => 8.0, 'Coffee Powder' => 1.5, 'Bread' => 5.0, 'Butter' => 1.5,
        ];

        foreach (DB::table('Ingredient')->get() as $ingredient) {
            $name = $ingredient->IngredientName;
            if (! isset($baselineByName[$name])) {
                continue;
            }
            $this->ingredientIds[$name] = $ingredient->Ingredient_ID;
            $this->ingredientBaselines[$ingredient->Ingredient_ID] = $baselineByName[$name];
        }
    }

    private function seedModifiers(): void
    {
        $next = $this->nextNumber('Modifier', 'Modifier_ID', 'MOD');

        $defs = [
            'Extra Pedas' => 0.00,
            'Kurang Pedas' => 0.00,
            'Tambah Ayam' => 3.00,
            'Tambah Udang' => 4.00,
            'Less Ice' => 0.00,
            'Less Sugar' => 0.00,
            'Tambah Sayur' => 1.00,
        ];

        $rows = [];
        foreach ($defs as $name => $priceChange) {
            $id = 'MOD'.str_pad((string) $next++, 3, '0', STR_PAD_LEFT);
            $this->modifierIds[$name] = $id;
            $rows[] = ['Modifier_ID' => $id, 'ModifierName' => $name, 'PriceChange' => $priceChange];
        }
        DB::table('Modifier')->insert($rows);

        $this->modifierIds['Tambah Telur Mata'] = 'MOD001';
    }

    private function seedMenuItems(): void
    {
        $next = $this->nextNumber('MenuItem', 'MenuItem_ID', 'ITM');

        // name => [category, price]
        $defs = [
            'Nasi Goreng Ayam' => ['Nasi Goreng', 8.50],
            'Nasi Goreng Seafood' => ['Nasi Goreng', 9.50],
            'Nasi Goreng USA' => ['Nasi Goreng', 8.00],
            'Nasi Lemak Ayam' => ['Nasi Goreng', 8.50],
            'Bihun Goreng' => ['Bihun', 5.50],
            'Bihun Tomyam' => ['Bihun', 7.50],
            'Bihun Sup' => ['Bihun', 6.00],
            'Mee Goreng' => ['Mee', 5.50],
            'Mee Rebus' => ['Mee', 6.00],
            'Maggi Goreng' => ['Mee', 6.50],
            'Roti Canai' => ['Roti', 2.00],
            'Roti Telur' => ['Roti', 3.00],
            'Roti Bom' => ['Roti', 3.50],
            'Teh O Ais' => ['Minuman', 2.00],
            'Teh Tarik' => ['Minuman', 2.50],
            'Milo Ais' => ['Minuman', 3.00],
            'Kopi O' => ['Minuman', 2.00],
            'Air Sirap' => ['Minuman', 2.00],
            'Limau Ais' => ['Minuman', 2.50],
            'Telur Mata' => ['Sampingan', 1.50],
            'Ikan Bilis Sambal' => ['Sampingan', 3.00],
        ];

        $rows = [];
        foreach ($defs as $name => [$categoryName, $price]) {
            $id = 'ITM'.str_pad((string) $next++, 3, '0', STR_PAD_LEFT);
            $this->menuItems[$id] = ['price' => $price, 'category' => $categoryName];
            $rows[] = [
                'MenuItem_ID' => $id,
                'Manager_User_ID' => 'M001',
                'Category_ID' => $this->menuCategoryIds[$categoryName],
                'ItemName' => $name,
                'Price' => $price,
                'IsAvailable' => true,
            ];
        }
        DB::table('MenuItem')->insert($rows);

        $this->menuItems['ITM001'] = ['price' => 7.00, 'category' => 'Nasi Goreng'];
    }

    private function seedMenuItemModifiers(): void
    {
        $next = $this->nextNumber('MenuItemModifier', 'MenuItemModifier_ID', 'MIM');

        $riceNoodleModifiers = ['Tambah Telur Mata', 'Extra Pedas', 'Kurang Pedas', 'Tambah Ayam', 'Tambah Sayur'];
        $seafoodModifiers = ['Tambah Udang', 'Extra Pedas', 'Kurang Pedas'];
        $drinkModifiers = ['Less Ice', 'Less Sugar'];

        $rows = [];
        foreach ($this->menuItems as $itemId => $info) {
            $modifierNames = match ($info['category']) {
                'Nasi Goreng', 'Bihun', 'Mee' => str_contains($itemId, 'Seafood') ? $seafoodModifiers : $riceNoodleModifiers,
                'Minuman' => $drinkModifiers,
                default => [],
            };

            foreach ($modifierNames as $modName) {
                $rows[] = [
                    'MenuItemModifier_ID' => 'MIM'.str_pad((string) $next++, 3, '0', STR_PAD_LEFT),
                    'MenuItem_ID' => $itemId,
                    'Modifier_ID' => $this->modifierIds[$modName],
                ];
            }
        }
        DB::table('MenuItemModifier')->insert($rows);
    }

    // ------------------------------------------------------------------
    // Orders, items, modifiers, payments
    // ------------------------------------------------------------------

    private function seedOrders(): void
    {
        $orderNext = $this->nextNumber('Order', 'Order_ID', 'ORD');
        $itemNext = $this->nextNumber('OrderItem', 'OrderItem_ID', 'OIT');
        $modNext = $this->nextNumber('OrderItemModifier', 'OrderItemModifier_ID', 'OIM');
        $paymentNext = $this->nextNumber('Payment', 'Payment_ID', 'PAY');

        $menuItemIds = array_keys($this->menuItems);
        $today = Carbon::today();

        $orderRows = [];
        $itemRows = [];
        $modRows = [];
        $paymentRows = [];

        for ($dayOffset = self::DAYS - 1; $dayOffset >= 0; $dayOffset--) {
            $date = $today->copy()->subDays($dayOffset);
            $isWeekendBoost = in_array($date->dayOfWeekIso, [5, 6, 7], true); // Fri/Sat/Sun
            $isToday = $dayOffset === 0;

            $orderCount = random_int($isWeekendBoost ? 32 : 20, $isWeekendBoost ? 50 : 32);

            for ($i = 0; $i < $orderCount; $i++) {
                $orderId = 'ORD'.str_pad((string) $orderNext++, 5, '0', STR_PAD_LEFT);
                $isDineIn = random_int(1, 100) <= 75;
                $orderTime = $this->randomServiceTime();

                // Last few orders on today are still Open (not yet paid).
                $isOpen = $isToday && $i >= $orderCount - 3;

                $itemsForOrder = (array) array_rand(array_flip($menuItemIds), random_int(1, 4));
                $orderTotal = 0.0;
                $thisOrderItems = [];

                foreach ($itemsForOrder as $menuItemId) {
                    $quantity = random_int(1, 3);
                    $unitPrice = $this->menuItems[$menuItemId]['price'];

                    $appliedModifierPrice = 0.0;
                    $applyModifier = random_int(1, 100) <= 35;
                    $chosenModifier = null;
                    if ($applyModifier) {
                        $available = $this->modifiersFor($menuItemId);
                        if (! empty($available)) {
                            $chosenModifier = $available[array_rand($available)];
                            $appliedModifierPrice = $chosenModifier['price'];
                        }
                    }

                    $subtotal = round(($unitPrice + $appliedModifierPrice) * $quantity, 2);
                    $orderTotal += $subtotal;

                    $orderItemId = 'OIT'.str_pad((string) $itemNext++, 5, '0', STR_PAD_LEFT);
                    $itemRows[] = [
                        'OrderItem_ID' => $orderItemId,
                        'Order_ID' => $orderId,
                        'MenuItem_ID' => $menuItemId,
                        'Quantity' => $quantity,
                        'Subtotal' => $subtotal,
                    ];

                    if ($chosenModifier !== null) {
                        $modRows[] = [
                            'OrderItemModifier_ID' => 'OIM'.str_pad((string) $modNext++, 5, '0', STR_PAD_LEFT),
                            'OrderItem_ID' => $orderItemId,
                            'Modifier_ID' => $chosenModifier['id'],
                            'PriceDifference' => $chosenModifier['price'],
                        ];
                    }

                    $thisOrderItems[] = ['id' => $orderItemId, 'subtotal' => $subtotal];
                }

                $orderTotal = round($orderTotal, 2);

                $orderRows[] = [
                    'Order_ID' => $orderId,
                    'Waiter_User_ID' => 'W001',
                    'OrderType' => $isDineIn ? 'Dine-in' : 'Takeaway',
                    'TableNumber' => $isDineIn ? random_int(1, 15) : null,
                    'OrderStatus' => $isOpen ? 'Open' : 'Paid',
                    'TotalAmount' => $orderTotal,
                    'SpecialRemark' => null,
                    'OrderDate' => $date->toDateString(),
                    'OrderTime' => $orderTime,
                ];

                if (! $isOpen) {
                    $paymentRows = array_merge(
                        $paymentRows,
                        $this->buildPayments($orderId, $date, $orderTime, $orderTotal, $thisOrderItems, $paymentNext)
                    );
                }
            }

            // Flush per-day to keep memory/query size bounded over ~90 days of data.
            $this->flush('Order', $orderRows);
            $this->flush('OrderItem', $itemRows);
            $this->flush('OrderItemModifier', $modRows);
            $this->flush('Payment', $paymentRows);
        }
    }

    /** @return array<int,array> */
    private function buildPayments(string $orderId, Carbon $date, string $orderTime, float $orderTotal, array $items, int &$paymentNext): array
    {
        $paymentTime = Carbon::parse($orderTime)->addMinutes(random_int(2, 20))->format('H:i:s');
        $isSplit = count($items) > 1 && random_int(1, 100) <= 10;

        $rows = [];
        if (! $isSplit) {
            $rows[] = $this->buildOnePayment($orderId, $date, $paymentTime, $orderTotal, $paymentNext);
        } else {
            $mid = intdiv(count($items), 2) ?: 1;
            $firstHalfTotal = round(array_sum(array_column(array_slice($items, 0, $mid), 'subtotal')), 2);
            $secondHalfTotal = round($orderTotal - $firstHalfTotal, 2);

            $rows[] = $this->buildOnePayment($orderId, $date, $paymentTime, $firstHalfTotal, $paymentNext);
            $rows[] = $this->buildOnePayment(
                $orderId, $date,
                Carbon::parse($paymentTime)->addMinutes(random_int(1, 5))->format('H:i:s'),
                $secondHalfTotal, $paymentNext
            );
        }

        return $rows;
    }

    private function buildOnePayment(string $orderId, Carbon $date, string $time, float $amount, int &$paymentNext): array
    {
        $isCash = random_int(1, 100) <= 55;
        $amountPaid = $amount;
        $changeGiven = 0.0;

        if ($isCash) {
            $amountPaid = ceil($amount / 5) * 5; // rounds up to nearest RM5, like real cash tendering
            $changeGiven = round($amountPaid - $amount, 2);
        }

        return [
            'Payment_ID' => 'PAY'.str_pad((string) $paymentNext++, 5, '0', STR_PAD_LEFT),
            'Order_ID' => $orderId,
            'PaymentMethod' => $isCash ? 'Cash' : 'QR Pay',
            'AmountPaid' => $amountPaid,
            'ChangeGiven' => $changeGiven,
            'PaymentDate' => $date->toDateString(),
            'PaymentTime' => $time,
        ];
    }

    private function modifiersFor(string $menuItemId): array
    {
        $category = $this->menuItems[$menuItemId]['category'];
        $names = match ($category) {
            'Nasi Goreng', 'Bihun', 'Mee' => ['Tambah Telur Mata', 'Extra Pedas', 'Kurang Pedas', 'Tambah Ayam', 'Tambah Sayur', 'Tambah Udang'],
            'Minuman' => ['Less Ice', 'Less Sugar'],
            default => [],
        };

        $result = [];
        foreach ($names as $name) {
            if (isset($this->modifierIds[$name])) {
                $result[] = ['id' => $this->modifierIds[$name], 'price' => $this->modifierPrice($name)];
            }
        }

        return $result;
    }

    private function modifierPrice(string $name): float
    {
        return match ($name) {
            'Tambah Telur Mata' => 1.50,
            'Tambah Ayam' => 3.00,
            'Tambah Udang' => 4.00,
            'Tambah Sayur' => 1.00,
            default => 0.00,
        };
    }

    private function randomServiceTime(): string
    {
        // Weighted toward lunch (12-14) and dinner (18-21), with a lighter
        // spread across the rest of a mamak's operating hours.
        $bucket = random_int(1, 100);
        [$startHour, $endHour] = match (true) {
            $bucket <= 35 => [12, 14],
            $bucket <= 70 => [18, 21],
            $bucket <= 85 => [8, 11],
            default => [15, 23],
        };

        $hour = random_int($startHour, $endHour);
        $minute = random_int(0, 59);
        $second = random_int(0, 59);

        return sprintf('%02d:%02d:%02d', $hour, $minute, $second);
    }

    // ------------------------------------------------------------------
    // Stock history + waste
    // ------------------------------------------------------------------

    public function seedStockAndWaste(): void
    {
        $stockNext = $this->nextNumber('StockHistoryLog', 'StockLog_ID', 'SLG');
        $wasteNext = $this->nextNumber('WasteLog', 'WasteLog_ID', 'WST');

        $today = Carbon::today();
        $perishables = ['Tomato', 'Onion', 'Chicken', 'Prawn', 'Cucumber', 'Bread', 'Egg'];
        $wasteReasons = ['Spoiled', 'Expired', 'Prep Waste', 'Dropped/Damaged'];

        // ING001 (Tomato) already has its own real 30-day dataset from
        // earlier testing — leave it untouched rather than layering a
        // second, disconnected simulation on top of the same dates.
        $ingredientBaselines = $this->ingredientBaselines;
        unset($ingredientBaselines['ING001']);

        $currentStock = [];
        $parLevel = [];
        foreach ($ingredientBaselines as $ingredientId => $baseline) {
            $parLevel[$ingredientId] = $baseline * 6; // ~a week of buffer stock
            $currentStock[$ingredientId] = $parLevel[$ingredientId];
        }

        $stockRows = [];
        $wasteRows = [];

        for ($dayOffset = self::DAYS - 1; $dayOffset >= 0; $dayOffset--) {
            $date = $today->copy()->subDays($dayOffset);
            $isWeekendBoost = in_array($date->dayOfWeekIso, [5, 6, 7], true);

            foreach ($ingredientBaselines as $ingredientId => $baseline) {
                $opening = $currentStock[$ingredientId];

                // Self-correcting restock: only tops back up to the par
                // level when stock has run low, instead of adding a fresh
                // flat amount every time — otherwise restocks compound
                // faster than consumption drains them and stock grows
                // unboundedly over 90 days.
                $restockAmount = 0.0;
                if ($opening < $baseline * 3) {
                    $restockAmount = round(max($parLevel[$ingredientId] - $opening, 0), 2);
                }

                $consumption = round($baseline * ($isWeekendBoost ? 1.3 : 1.0) * (random_int(80, 120) / 100), 2);
                $closing = max(round($opening + $restockAmount - $consumption, 2), 0.0);
                $currentStock[$ingredientId] = $closing;

                $stockRows[] = [
                    'StockLog_ID' => 'SLG'.str_pad((string) $stockNext++, 5, '0', STR_PAD_LEFT),
                    'Ingredient_ID' => $ingredientId,
                    'LogDate' => $date->toDateString(),
                    'LogTime' => '08:00:00',
                    'LogType' => 'Opening',
                    'Quantity' => round($opening, 2),
                ];

                if ($restockAmount > 0) {
                    $stockRows[] = [
                        'StockLog_ID' => 'SLG'.str_pad((string) $stockNext++, 5, '0', STR_PAD_LEFT),
                        'Ingredient_ID' => $ingredientId,
                        'LogDate' => $date->toDateString(),
                        'LogTime' => '10:30:00',
                        'LogType' => 'Restock',
                        'Quantity' => $restockAmount,
                    ];
                }

                $stockRows[] = [
                    'StockLog_ID' => 'SLG'.str_pad((string) $stockNext++, 5, '0', STR_PAD_LEFT),
                    'Ingredient_ID' => $ingredientId,
                    'LogDate' => $date->toDateString(),
                    'LogTime' => '23:00:00',
                    'LogType' => 'Closing',
                    'Quantity' => $closing,
                ];
            }

            // A few waste entries a week among perishables.
            if (random_int(1, 100) <= 40) {
                $wasteCount = random_int(1, 2);
                for ($w = 0; $w < $wasteCount; $w++) {
                    $ingredientName = $perishables[array_rand($perishables)];
                    $ingredientId = $this->ingredientIds[$ingredientName];
                    $wasteRows[] = [
                        'WasteLog_ID' => 'WST'.str_pad((string) $wasteNext++, 5, '0', STR_PAD_LEFT),
                        'KitchenStaff_User_ID' => random_int(0, 1) === 0 ? 'K001' : 'K002',
                        'Ingredient_ID' => $ingredientId,
                        'QuantityWaste' => round(($this->ingredientBaselines[$ingredientId] ?? 2.0) * (random_int(5, 20) / 100), 2),
                        'Reason' => $wasteReasons[array_rand($wasteReasons)],
                        'LogDate' => $date->toDateString(),
                    ];
                }
            }

            $this->flush('StockHistoryLog', $stockRows);
            $this->flush('WasteLog', $wasteRows);
        }
    }

    /**
     * Fills in stock history for one ingredient over an explicit date
     * range, using the same self-correcting restock logic as
     * seedStockAndWaste() — used to extend an ingredient's existing
     * (shorter) real history out to the full 90-day window without
     * touching its existing rows.
     */
    public function fillIngredientGap(string $ingredientId, float $baseline, Carbon $from, Carbon $to, float $startingStock): float
    {
        $stockNext = $this->nextNumber('StockHistoryLog', 'StockLog_ID', 'SLG');
        $parLevel = $baseline * 6;
        $stock = $startingStock;
        $rows = [];

        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $isWeekendBoost = in_array($date->dayOfWeekIso, [5, 6, 7], true);
            $opening = $stock;

            $restockAmount = 0.0;
            if ($opening < $baseline * 3) {
                $restockAmount = round(max($parLevel - $opening, 0), 2);
            }

            $consumption = round($baseline * ($isWeekendBoost ? 1.3 : 1.0) * (random_int(80, 120) / 100), 2);
            $closing = max(round($opening + $restockAmount - $consumption, 2), 0.0);
            $stock = $closing;

            $rows[] = [
                'StockLog_ID' => 'SLG'.str_pad((string) $stockNext++, 5, '0', STR_PAD_LEFT),
                'Ingredient_ID' => $ingredientId,
                'LogDate' => $date->toDateString(),
                'LogTime' => '08:00:00',
                'LogType' => 'Opening',
                'Quantity' => round($opening, 2),
            ];
            if ($restockAmount > 0) {
                $rows[] = [
                    'StockLog_ID' => 'SLG'.str_pad((string) $stockNext++, 5, '0', STR_PAD_LEFT),
                    'Ingredient_ID' => $ingredientId,
                    'LogDate' => $date->toDateString(),
                    'LogTime' => '10:30:00',
                    'LogType' => 'Restock',
                    'Quantity' => $restockAmount,
                ];
            }
            $rows[] = [
                'StockLog_ID' => 'SLG'.str_pad((string) $stockNext++, 5, '0', STR_PAD_LEFT),
                'Ingredient_ID' => $ingredientId,
                'LogDate' => $date->toDateString(),
                'LogTime' => '23:00:00',
                'LogType' => 'Closing',
                'Quantity' => $closing,
            ];
        }

        $this->flush('StockHistoryLog', $rows);

        return $stock;
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function nextNumber(string $table, string $column, string $prefix): int
    {
        $last = DB::table($table)->where($column, 'like', "{$prefix}%")->orderByDesc($column)->value($column);

        return $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
    }

    /** Inserts in chunks and empties the passed-by-reference buffer. */
    private function flush(string $table, array &$rows): void
    {
        if (empty($rows)) {
            return;
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }
        $rows = [];
    }
}
