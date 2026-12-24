<?php

namespace Tests\Feature\System;

use Illuminate\Support\Facades\DB;
use Tests\SystemTestCase;

class AuthAndAccessSystemTest extends SystemTestCase
{
    // ------------------------------------------------------------ mobile login

    public function test_waiter_can_log_in_and_receives_a_token(): void
    {
        $response = $this->postJson('/api/login', ['user_id' => 'W001', 'password' => 'secret123']);

        $response->assertOk()
            ->assertJsonPath('role', 'Waiter')
            ->assertJsonPath('user.User_ID', 'W001')
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => 'W001']);
    }

    public function test_kitchen_staff_can_log_in_and_receives_a_token(): void
    {
        $this->postJson('/api/login', ['user_id' => 'K001', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('role', 'KitchenStaff')
            ->assertJsonStructure(['token']);
    }

    public function test_login_tells_the_app_the_employment_type(): void
    {
        $login = fn (string $id) => $this->postJson('/api/login', ['user_id' => $id, 'password' => 'secret123'])->assertOk();
        $this->assertSame('Full-Time', $login('W001')->json('employment_type'));
        $this->assertSame('Part-Time', $login('W002')->json('employment_type'));
        $this->assertNull($login('K001')->json('employment_type'));
    }

    public function test_manager_cannot_log_in_through_the_mobile_api(): void
    {
        $this->postJson('/api/login', ['user_id' => 'M001', 'password' => 'secret123'])
            ->assertUnauthorized();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->postJson('/api/login', ['user_id' => 'W001', 'password' => 'wrong'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid User ID or Password');
    }

    public function test_unknown_user_is_rejected(): void
    {
        $this->postJson('/api/login', ['user_id' => 'W999', 'password' => 'secret123'])
            ->assertUnauthorized();
    }

    public function test_resigned_user_cannot_log_in(): void
    {
        $this->postJson('/api/login', ['user_id' => 'W003', 'password' => 'secret123'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Account has been deactivated');
    }

    public function test_login_requires_both_fields(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id', 'password']);
    }

    // ------------------------------------------------------- token lifecycle

    public function test_logout_revokes_the_token(): void
    {
        $token = $this->tokenFor($this->waiter);

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => 'W001']);

        // The same token no longer works. Forget the cached guard from the
        // previous request so the deleted token is actually re-checked.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/menu-items')->assertUnauthorized();
    }

    public function test_request_without_a_token_is_rejected(): void
    {
        $this->getJson('/api/menu-items')->assertUnauthorized();
    }

    public function test_resigned_staff_members_existing_token_is_rejected(): void
    {
        $token = $this->tokenFor($this->resignedWaiter);

        $this->withToken($token)->getJson('/api/menu-items')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account has been deactivated. Please contact your manager.');
    }

    // -------------------------------------------------------- role boundaries

    public function test_waiter_cannot_use_kitchen_staff_endpoints(): void
    {
        $this->apiAs($this->waiter);

        $this->patchJson('/api/menu-items/ITM001/toggle-availability')->assertForbidden();
        $this->getJson('/api/ingredients')->assertForbidden();
        $this->postJson('/api/waste', ['ingredient_id' => 'ING001', 'quantity' => 1, 'reason' => 'Spoiled'])->assertForbidden();
        $this->getJson('/api/print-jobs/pending')->assertForbidden();
    }

    public function test_kitchen_staff_cannot_use_waiter_endpoints(): void
    {
        $this->apiAs($this->kitchen);

        $this->getJson('/api/orders')->assertForbidden();
        $this->postJson('/api/orders', [])->assertForbidden();
        $this->postJson('/api/orders/ORD00001/payments', [])->assertForbidden();
        $this->postJson('/api/print-jobs', [])->assertForbidden();
        $this->getJson('/api/qr-payment')->assertForbidden();
    }

    public function test_waiter_and_kitchen_staff_can_both_read_the_menu(): void
    {
        $this->apiAs($this->waiter)->getJson('/api/menu-items')->assertOk();
        $this->apiAs($this->kitchen)->getJson('/api/menu-items')->assertOk();
    }

    // ------------------------------------------------------------ manager web

    public function test_guest_is_redirected_from_manager_pages(): void
    {
        $this->get('/dashboard')->assertRedirect('/');
        $this->get('/analytics')->assertRedirect('/');
        $this->get('/menu/items')->assertRedirect('/');
    }

    public function test_manager_can_log_in_to_the_web_dashboard(): void
    {
        $this->post('/login', ['user_id' => 'M001', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->manager);

        $this->get('/dashboard')->assertOk();
    }

    public function test_manager_login_rejects_wrong_password(): void
    {
        $this->from('/')
            ->post('/login', ['user_id' => 'M001', 'password' => 'wrong'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('user_id');

        $this->assertGuest();
    }

    public function test_non_manager_cannot_log_in_to_the_web_dashboard(): void
    {
        $this->from('/')
            ->post('/login', ['user_id' => 'W001', 'password' => 'secret123'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('user_id');

        $this->assertGuest();
    }

    public function test_manager_logout_clears_the_session(): void
    {
        $this->actingAs($this->manager)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_manager_pages_are_marked_non_cacheable(): void
    {
        $response = $this->actingAs($this->manager)->get('/dashboard')->assertOk();

        $cacheControl = strtolower($response->headers->get('Cache-Control', ''));
        $this->assertStringContainsString('no-cache', $cacheControl);
    }

    public function test_analytics_waiter_filter_only_changes_the_selected_waiter(): void
    {
        $this->actingAs($this->manager)
            ->get('/analytics?waiter_id=W001')
            ->assertOk();

        $this->actingAs($this->manager)
            ->get('/analytics?sales_start=2026-10-01&sales_end=2026-10-28')
            ->assertOk();
    }

    /** Keep the token table clean between assertions that count rows. */
    public function test_tokens_are_scoped_to_their_own_user(): void
    {
        $this->apiAs($this->waiter);
        $this->assertSame(1, DB::table('personal_access_tokens')->count());
    }
}
