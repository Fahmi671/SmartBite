<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ManagerLogoutTest extends TestCase
{
    public function test_manager_logout_button_ends_the_session_and_protects_manager_pages(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::unprepared('
            CREATE TABLE "User" (
                "User_ID" TEXT PRIMARY KEY, "User_FullName" TEXT, "User_PhoneNumber" TEXT,
                "User_Password" TEXT, "User_Role" TEXT, "User_Status" TEXT
            );
            CREATE TABLE "Modifier" ("Modifier_ID" TEXT, "ModifierName" TEXT, "PriceChange" NUMERIC);
        ');
        $manager = User::create([
            'User_ID' => 'M001', 'User_FullName' => 'Manager',
            'User_PhoneNumber' => '0100000001', 'User_Password' => 'secret123',
            'User_Role' => 'Manager', 'User_Status' => 'Active',
        ]);

        $this->post('/login', ['user_id' => 'M001', 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($manager);
        $page = $this->withSession(['manager_draft' => 'private session data'])->get('/menu/listmodifiers')->assertOk();
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));

        $dom = new DOMDocument;
        @$dom->loadHTML($page->getContent());
        $xpath = new DOMXPath($dom);
        $form = $xpath->query('//form[.//button[contains(@class, "logout-btn")]]')->item(0);
        $this->assertNotNull($form, 'The header must submit logout through a form.');
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertSame('/logout', parse_url($form->getAttribute('action'), PHP_URL_PATH));
        $token = $xpath->query('.//input[@name="_token"]', $form)->item(0)->getAttribute('value');
        $this->assertNotEmpty($token);
        $sessionId = session()->getId();

        // Submit the form action and token rendered in the real manager header.
        $this->post($form->getAttribute('action'), ['_token' => $token])
            ->assertRedirect('/')->assertSessionMissing('manager_draft');
        $this->assertGuest();
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($token, csrf_token());
        $this->app['auth']->forgetGuards();
        foreach (['/dashboard', '/analytics', '/menu/listmenuitem', '/inventory/listinventory', '/staff/listofstaffaccount', '/prediction/demandprediction', '/qrimage'] as $path) {
            $this->get($path)->assertRedirect('/');
        }
        $this->get('/')->assertOk()->assertSee('Password');
    }
}
