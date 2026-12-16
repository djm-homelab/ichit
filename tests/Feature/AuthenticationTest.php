<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_signup_pages_are_available_to_guests(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
        $this->get('/register')->assertOk()->assertSee('Create your account');
    }

    public function test_member_table_is_the_single_authentication_identity(): void
    {
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasColumn('members', 'username'));
        $this->assertTrue(Schema::hasColumn('members', 'email'));
        $this->assertTrue(Schema::hasColumn('members', 'password'));
        $this->assertTrue(Schema::hasColumn('journal', 'actor_member_id'));
    }

    public function test_registration_creates_a_member_login_and_hashes_password(): void
    {
        Livewire::test(Register::class)
            ->set('firstName', 'Jamie')
            ->set('lastName', 'Smith')
            ->set('email', 'jamie@example.com')
            ->set('username', 'jamie_smith')
            ->set('password', 'Correct-Horse-Battery!')
            ->set('passwordConfirmation', 'Correct-Horse-Battery!')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('sales'));

        $member = Member::where('username', 'jamie_smith')->firstOrFail();
        $this->assertAuthenticatedAs($member);
        $this->assertSame('Jamie', $member->first_name);
        $this->assertSame('Smith', $member->last_name);
        $this->assertSame('jamie@example.com', $member->email);
        $this->assertNotSame('Correct-Horse-Battery!', $member->password);
        $this->assertTrue(Hash::check('Correct-Horse-Battery!', $member->password));
        $this->assertDatabaseCount('members', 1);
    }

    public function test_sign_in_uses_username_and_password(): void
    {
        $member = Member::factory()->create(['username' => 'ledger.user', 'password' => 'Correct-Horse-Battery!']);

        Livewire::test(Login::class)
            ->set('username', 'ledger.user')
            ->set('password', 'Correct-Horse-Battery!')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('sales'));

        $this->assertAuthenticatedAs($member);
    }

    public function test_admin_sign_in_opens_the_administrator_overview(): void
    {
        $admin = Member::factory()->admin()->create([
            'username' => 'club.admin',
            'password' => 'Correct-Horse-Battery!',
        ]);

        Livewire::test(Login::class)
            ->set('username', 'club.admin')
            ->set('password', 'Correct-Horse-Battery!')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_sign_in_does_not_accept_email_in_place_of_username(): void
    {
        Member::factory()->create([
            'username' => 'ledger.user',
            'email' => 'ledger@example.com',
            'password' => 'Correct-Horse-Battery!',
        ]);

        Livewire::test(Login::class)
            ->set('username', 'ledger@example.com')
            ->set('password', 'Correct-Horse-Battery!')
            ->call('authenticate')
            ->assertHasErrors('username');

        $this->assertGuest();
    }

    public function test_admin_seed_creates_a_default_admin_without_exposing_plaintext_password(): void
    {
        $this->seed();

        $admin = Member::where('username', 'admin')->firstOrFail();

        $this->assertTrue($admin->is_admin);
        $this->assertSame('System', $admin->first_name);
        $this->assertSame('Administrator', $admin->last_name);
        $this->assertTrue(Hash::check('ChangeMe123!', $admin->password));
        $this->assertNotSame('ChangeMe123!', $admin->password);

        $admin->forceFill(['password' => 'MyOwn-Secret-Password!'])->save();
        $this->seed();
        $this->assertTrue(Hash::check('MyOwn-Secret-Password!', $admin->fresh()->password));
    }

    public function test_authenticated_users_can_sign_out(): void
    {
        $user = Member::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }
}
