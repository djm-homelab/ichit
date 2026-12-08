<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_registration_stores_user_details_and_hashes_password(): void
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
            ->assertRedirect(route('home'));

        $user = User::where('username', 'jamie_smith')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Jamie', $user->first_name);
        $this->assertSame('Smith', $user->last_name);
        $this->assertSame('jamie@example.com', $user->email);
        $this->assertNotSame('Correct-Horse-Battery!', $user->password);
        $this->assertTrue(Hash::check('Correct-Horse-Battery!', $user->password));
        $this->assertDatabaseHas('members', [
            'user_id' => $user->id,
            'first_name' => 'Jamie',
            'last_name' => 'Smith',
        ]);
    }

    public function test_sign_in_uses_username_and_password(): void
    {
        $user = User::factory()->create(['username' => 'ledger.user', 'password' => 'Correct-Horse-Battery!']);

        Livewire::test(Login::class)
            ->set('username', 'ledger.user')
            ->set('password', 'Correct-Horse-Battery!')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_sign_in_does_not_accept_email_in_place_of_username(): void
    {
        User::factory()->create([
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

        $admin = User::where('username', 'admin')->firstOrFail();

        $this->assertTrue($admin->is_admin);
        $this->assertSame('System', $admin->first_name);
        $this->assertSame('Administrator', $admin->last_name);
        $this->assertSame('System Administrator', $admin->name);
        $this->assertTrue(Hash::check('ChangeMe123!', $admin->password));
        $this->assertNotSame('ChangeMe123!', $admin->password);

        $admin->forceFill(['password' => 'MyOwn-Secret-Password!'])->save();
        $this->seed();
        $this->assertTrue(Hash::check('MyOwn-Secret-Password!', $admin->fresh()->password));
    }

    public function test_authenticated_users_can_sign_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }
}
