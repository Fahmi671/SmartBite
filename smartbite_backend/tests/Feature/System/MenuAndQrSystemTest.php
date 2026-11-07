<?php

namespace Tests\Feature\System;

use Illuminate\Support\Facades\DB;
use Tests\SystemTestCase;

class MenuAndQrSystemTest extends SystemTestCase
{
    // ---------------------------------------------------------------- menu API

    public function test_waiter_sees_the_menu_with_category_and_modifiers_embedded(): void
    {
        $items = $this->apiAs($this->waiter)->getJson('/api/menu-items')->assertOk()->json();

        $this->assertCount(3, $items);

        $nasi = collect($items)->firstWhere('MenuItem_ID', 'ITM001');
        $this->assertSame('Nasi Goreng', $nasi['ItemName']);
        $this->assertSame('Main', $nasi['Category']);
        $this->assertTrue($nasi['IsAvailable']);
        $this->assertSame(['MOD001', 'MOD002'], collect($nasi['Modifiers'])->pluck('Modifier_ID')->all());

        $soup = collect($items)->firstWhere('MenuItem_ID', 'ITM003');
        $this->assertFalse($soup['IsAvailable']);
        $this->assertSame([], $soup['Modifiers']);
    }

    public function test_kitchen_staff_can_toggle_availability_both_ways(): void
    {
        $first = $this->apiAs($this->kitchen)
            ->patchJson('/api/menu-items/ITM001/toggle-availability')
            ->assertOk();

        $this->assertFalse($first->json('IsAvailable'));
        $this->assertDatabaseHas('MenuItem', ['MenuItem_ID' => 'ITM001', 'IsAvailable' => false]);

        $second = $this->apiAs($this->kitchen)
            ->patchJson('/api/menu-items/ITM001/toggle-availability')
            ->assertOk();

        $this->assertTrue($second->json('IsAvailable'));
        $this->assertDatabaseHas('MenuItem', ['MenuItem_ID' => 'ITM001', 'IsAvailable' => true]);
    }

    public function test_toggling_an_unknown_menu_item_returns_not_found(): void
    {
        $this->apiAs($this->kitchen)
            ->patchJson('/api/menu-items/ITM999/toggle-availability')
            ->assertNotFound();
    }

    // ------------------------------------------------------------ waiter QR

    public function test_waiter_gets_no_qr_image_until_a_manager_uploads_one(): void
    {
        $this->apiAs($this->waiter)
            ->getJson('/api/qr-payment')
            ->assertOk()
            ->assertJsonPath('QRImage', null);
    }

    public function test_waiter_gets_the_uploaded_qr_image(): void
    {
        DB::table('QRPayment')->insert([
            'QR_ID' => 'QR0001',
            'Manager_User_ID' => 'M001',
            'QRImage' => '/storage/qr-codes/counter-qr.png',
        ]);

        $this->apiAs($this->waiter)
            ->getJson('/api/qr-payment')
            ->assertOk()
            ->assertJsonPath('QRImage', '/storage/qr-codes/counter-qr.png');
    }
}
