<?php

namespace Tests\Feature;

use App\Livewire\Admin\MemberManagement;
use App\Livewire\ClubApp;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_administration_is_forbidden_to_regular_members(): void
    {
        $this->actingAs(Member::factory()->create())
            ->get('/admin/members')
            ->assertForbidden();
    }

    public function test_administrator_creates_a_single_member_with_login_credentials(): void
    {
        $this->actingAs(Member::factory()->admin()->create());
        $titleId = (int) DB::table('titles')->where('title_name', 'Mx')->value('title_id');

        Livewire::test(MemberManagement::class)
            ->set('firstName', 'Morgan')
            ->set('lastName', 'River')
            ->set('email', 'morgan@example.com')
            ->set('username', 'morgan_river')
            ->set('titleId', $titleId)
            ->set('password', 'Another-Long-Password!')
            ->set('passwordConfirmation', 'Another-Long-Password!')
            ->call('saveMember')
            ->assertHasNoErrors();

        $member = Member::where('username', 'morgan_river')->firstOrFail();
        $this->assertSame('Morgan', $member->first_name);
        $this->assertSame($titleId, (int) $member->title_id);
        $this->assertTrue(Hash::check('Another-Long-Password!', $member->password));
        $this->assertDatabaseCount('members', 2);
        $this->assertDatabaseMissing('members', ['email' => 'morgan@example.com', 'is_admin' => true]);
    }

    public function test_admin_can_edit_member_details_and_reset_password(): void
    {
        $this->actingAs(Member::factory()->admin()->create());
        $member = Member::factory()->create([
            'first_name' => 'Before',
            'last_name' => 'Example',
        ]);
        $missTitleId = (int) DB::table('titles')->where('title_name', 'Miss')->value('title_id');

        Livewire::test(MemberManagement::class)
            ->call('editMember', $member->m_id)
            ->set('firstName', 'After')
            ->set('email', 'after@example.com')
            ->set('username', 'after_example')
            ->set('titleId', $missTitleId)
            ->call('saveMember')
            ->assertHasNoErrors()
            ->set('resetPasswordValue', 'Replacement-Password!')
            ->set('resetPasswordConfirmation', 'Replacement-Password!')
            ->call('resetMemberPassword', $member->m_id)
            ->assertHasNoErrors();

        $this->assertSame('After', $member->fresh()->first_name);
        $this->assertSame('after@example.com', $member->fresh()->email);
        $this->assertSame($missTitleId, (int) $member->fresh()->title_id);
        $this->assertTrue(Hash::check('Replacement-Password!', $member->fresh()->password));
    }

    public function test_member_purchase_is_always_charged_to_the_authenticated_member(): void
    {
        $member = Member::factory()->create(['balance' => 0]);
        $otherMember = Member::factory()->create(['balance' => 0]);
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 2,
            'stocktaken' => true,
        ], 'prod_id');
        $this->actingAs($member);

        Livewire::test(ClubApp::class)
            ->set('saleMode', 'cash')
            ->set('memberId', $otherMember->m_id)
            ->call('sell', $productId)
            ->assertHasNoErrors();

        $this->assertSame(4.5, (float) $member->fresh()->balance);
        $this->assertSame(0.0, (float) $otherMember->fresh()->balance);
        $this->assertDatabaseHas('purchase', [
            'm_id' => $member->m_id,
            'prod_id' => $productId,
            'actor_member_id' => $member->m_id,
        ]);
        $this->assertDatabaseMissing('purchase', ['m_id' => $otherMember->m_id, 'prod_id' => $productId]);
    }

    public function test_regular_member_can_change_only_their_own_profile_and_view_their_bill(): void
    {
        $member = Member::factory()->create([
            'first_name' => 'Jordan',
            'last_name' => 'Example',
            'password' => 'Original-Password!',
        ]);
        $otherMember = Member::factory()->create();
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Test products',
            'default_price' => 1,
        ], 'cat_id');
        $ownProductId = (int) DB::table('item')->insertGetId([
            'name' => 'Jordan purchase',
            'category' => $categoryId,
            'active' => true,
            'price' => 1,
            'stock' => 1,
            'stocktaken' => true,
        ], 'prod_id');
        $otherProductId = (int) DB::table('item')->insertGetId([
            'name' => 'Private other purchase',
            'category' => $categoryId,
            'active' => true,
            'price' => 1,
            'stock' => 1,
            'stocktaken' => true,
        ], 'prod_id');
        DB::table('purchase')->insert([
            ['m_id' => $member->m_id, 'prod_id' => $ownProductId, 'dtg' => now()->subMinute()],
            ['m_id' => $otherMember->m_id, 'prod_id' => $otherProductId, 'dtg' => now()],
        ]);
        $this->actingAs($member);

        $this->get('/account')
            ->assertOk()
            ->assertSee('Your purchases')
            ->assertSee('Jordan purchase')
            ->assertDontSee('Private other purchase');

        Livewire::test(ClubApp::class, ['section' => 'profile'])
            ->set('profileFirstName', 'Jordan Lee')
            ->set('profileEmail', 'jordan.lee@example.com')
            ->set('profileUsername', 'jordan_lee')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->set('currentPassword', 'Original-Password!')
            ->set('newPassword', 'Changed-Password-123!')
            ->set('newPasswordConfirmation', 'Changed-Password-123!')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertSame('Jordan Lee', $member->fresh()->first_name);
        $this->assertSame('jordan.lee@example.com', $member->fresh()->email);
        $this->assertTrue(Hash::check('Changed-Password-123!', $member->fresh()->password));
    }
}
