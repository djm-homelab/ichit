<?php

namespace Tests\Feature;

use App\Livewire\Admin\UserManagement;
use App\Livewire\ClubApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_page_is_forbidden_to_regular_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_administrator_can_create_user_and_linked_member_together(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $titleId = (int) DB::table('titles')->where('title_name', 'Mx')->value('title_id');

        Livewire::test(UserManagement::class)
            ->set('firstName', 'Morgan')
            ->set('lastName', 'River')
            ->set('email', 'morgan@example.com')
            ->set('username', 'morgan_river')
            ->set('titleId', $titleId)
            ->set('password', 'Another-Long-Password!')
            ->set('passwordConfirmation', 'Another-Long-Password!')
            ->call('saveUser')
            ->assertHasNoErrors();

        $user = User::where('username', 'morgan_river')->firstOrFail();
        $member = DB::table('members')->where('user_id', $user->id)->first();

        $this->assertNotNull($member);
        $this->assertSame('Morgan', $member->first_name);
        $this->assertSame($titleId, (int) $member->title_id);
        $this->assertTrue(Hash::check('Another-Long-Password!', $user->password));
        $this->assertDatabaseCount('members', 2);
    }

    public function test_administrator_can_attach_an_account_to_an_existing_member(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $titleId = (int) DB::table('titles')->where('title_name', 'Mrs')->value('title_id');
        $memberId = (int) DB::table('members')->insertGetId([
            'first_name' => 'Taylor',
            'last_name' => 'Example',
            'title_id' => $titleId,
            'pays_subs' => true,
            'active' => true,
            'balance' => 12,
        ], 'm_id');

        Livewire::test(UserManagement::class)
            ->set('selectedMemberId', $memberId)
            ->set('email', 'taylor@example.com')
            ->set('username', 'taylor_example')
            ->set('password', 'Another-Long-Password!')
            ->set('passwordConfirmation', 'Another-Long-Password!')
            ->call('saveUser')
            ->assertHasNoErrors();

        $user = User::where('username', 'taylor_example')->firstOrFail();
        $this->assertSame(1, DB::table('members')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('members')->where('m_id', $memberId)->count());
        $this->assertEquals(12, (float) DB::table('members')->where('m_id', $memberId)->value('balance'));
    }

    public function test_admin_can_edit_member_details_and_reset_password(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $user = User::factory()->create([
            'first_name' => 'Before',
            'last_name' => 'Example',
            'name' => 'Before Example',
        ]);
        $missTitleId = (int) DB::table('titles')->where('title_name', 'Miss')->value('title_id');

        Livewire::test(UserManagement::class)
            ->call('editUser', $user->id)
            ->set('firstName', 'After')
            ->set('email', 'after@example.com')
            ->set('username', 'after_example')
            ->set('titleId', $missTitleId)
            ->call('saveUser')
            ->assertHasNoErrors()
            ->set('resetPasswordValue', 'Replacement-Password!')
            ->set('resetPasswordConfirmation', 'Replacement-Password!')
            ->call('resetUserPassword', $user->id)
            ->assertHasNoErrors();

        $this->assertSame('After', $user->fresh()->first_name);
        $this->assertDatabaseHas('members', [
            'user_id' => $user->id,
            'first_name' => 'After',
            'title_id' => $missTitleId,
        ]);
        $this->assertTrue(Hash::check('Replacement-Password!', $user->fresh()->password));
    }

    public function test_user_can_update_their_profile_and_change_password_with_current_password(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Jordan',
            'last_name' => 'Example',
            'name' => 'Jordan Example',
            'password' => 'Original-Password!',
        ]);
        $this->actingAs($user);

        Livewire::test(ClubApp::class)
            ->call('selectSection', 'profile')
            ->set('profileFirstName', 'Jordan Lee')
            ->set('profileEmail', 'jordan.lee@example.com')
            ->set('profileUsername', 'jordan_lee')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->set('currentPassword', 'wrong-password')
            ->set('newPassword', 'Changed-Password-123!')
            ->set('newPasswordConfirmation', 'Changed-Password-123!')
            ->call('changePassword')
            ->assertHasErrors('currentPassword')
            ->set('currentPassword', 'Original-Password!')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertSame('Jordan Lee', $user->fresh()->first_name);
        $this->assertDatabaseHas('members', ['user_id' => $user->id, 'first_name' => 'Jordan Lee']);
        $this->assertTrue(Hash::check('Changed-Password-123!', $user->fresh()->password));
    }
}
