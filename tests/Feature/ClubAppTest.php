<?php

namespace Tests\Feature;

use App\Livewire\ClubApp;
use App\Models\Member;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ClubAppTest extends TestCase
{
    use RefreshDatabase;

    private Member $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->actor = Member::factory()->admin()->create();
        $this->actingAs($this->actor);
    }

    public function test_dashboard_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('Overview')->assertSee('MySQL connected');
    }

    public function test_workspace_pages_have_dedicated_authenticated_routes(): void
    {
        $this->get('/sales')->assertOk()->assertSee('Make a sale');
        $this->get('/members')->assertOk()->assertSee('Manage membership details');
        $this->get('/inventory')->assertOk()->assertSee('Manage products');
        $this->get('/reports')->assertOk()->assertSee('Outstanding member balances');
        $this->get('/account')->assertOk()->assertSee('Change password');
        $this->get('/settings')->assertOk();
    }

    public function test_journal_report_filters_by_product_actor_and_date_range(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Filtered soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 3,
            'stocktaken' => true,
        ], 'prod_id');
        $otherProductId = (int) DB::table('item')->insertGetId([
            'name' => 'Other soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 3,
            'stocktaken' => true,
        ], 'prod_id');
        $otherActor = Member::factory()->create();
        $subjectMember = Member::factory()->create();
        $otherSubjectMember = Member::factory()->create();

        DB::table('journal')->insert([
            ['timestamp' => '2026-12-26 12:00:00', 'event_type' => 400, 'member_id' => $subjectMember->m_id, 'product_id' => $productId, 'comment' => 'Matching journal row', 'actor_member_id' => $this->actor->m_id],
            ['timestamp' => '2026-12-26 12:00:00', 'event_type' => 400, 'member_id' => $subjectMember->m_id, 'product_id' => $otherProductId, 'comment' => 'Wrong product row', 'actor_member_id' => $this->actor->m_id],
            ['timestamp' => '2026-12-26 12:00:00', 'event_type' => 400, 'member_id' => $subjectMember->m_id, 'product_id' => $productId, 'comment' => 'Wrong actor row', 'actor_member_id' => $otherActor->m_id],
            ['timestamp' => '2026-12-26 12:00:00', 'event_type' => 400, 'member_id' => $otherSubjectMember->m_id, 'product_id' => $productId, 'comment' => 'Wrong subject member row', 'actor_member_id' => $this->actor->m_id],
            ['timestamp' => '2026-12-19 12:00:00', 'event_type' => 400, 'member_id' => $subjectMember->m_id, 'product_id' => $productId, 'comment' => 'Outside date row', 'actor_member_id' => $this->actor->m_id],
        ]);

        Livewire::test(ClubApp::class, ['section' => 'reports'])
            ->set('reportProductId', $productId)
            ->set('reportActorId', $this->actor->m_id)
            ->set('reportMemberId', $subjectMember->m_id)
            ->set('reportFrom', '2026-12-20')
            ->set('reportTo', '2026-12-27')
            ->assertSee('Matching journal row')
            ->assertDontSee('Wrong product row')
            ->assertDontSee('Wrong actor row')
            ->assertDontSee('Wrong subject member row')
            ->assertDontSee('Outside date row');
    }

    public function test_margin_report_uses_weighted_restock_cost_and_current_sale_value(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Margin soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 5,
            'stock' => 4,
            'stocktaken' => true,
        ], 'prod_id');
        DB::table('restock')->insert([
            'prod_id' => $productId,
            'price' => 2,
            'qty' => 10,
            'dtg' => '2026-12-01 12:00:00',
            'actor_member_id' => $this->actor->m_id,
        ]);

        Livewire::test(ClubApp::class, ['section' => 'reports'])
            ->set('reportType', 'margins')
            ->assertSee('Margin soda')
            ->assertSee('$2.00')
            ->assertSee('$3.00')
            ->assertSee('60.0%')
            ->assertSee('$8.00')
            ->assertSee('$20.00')
            ->assertSee('$12.00');
    }

    public function test_all_report_types_can_be_exported_as_pdfs(): void
    {
        foreach (['journal', 'balances', 'stock', 'margins'] as $reportType) {
            Livewire::test(ClubApp::class, ['section' => 'reports'])
                ->set('reportType', $reportType)
                ->call('exportReport')
                ->assertFileDownloaded(null, null, 'application/pdf');
        }
    }

    public function test_regular_members_are_restricted_to_sales_and_their_own_account(): void
    {
        $member = Member::factory()->create();
        $this->actingAs($member);

        $this->get('/sales')->assertOk()->assertSee('Make a sale');
        $this->get('/account')->assertOk()->assertSee('Your purchases');
        $this->get('/')->assertForbidden();
        $this->get('/members')->assertForbidden();
        $this->get('/inventory')->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->get('/settings')->assertForbidden();
        $this->get('/admin/members')->assertForbidden();
    }

    public function test_sales_view_hides_out_of_stock_products_but_shows_untracked_items(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        DB::table('item')->insert([
            ['name' => 'Sold out', 'category' => $categoryId, 'active' => true, 'price' => 4.50, 'stock' => 0, 'stocktaken' => true],
            ['name' => 'Available', 'category' => $categoryId, 'active' => true, 'price' => 4.50, 'stock' => 2, 'stocktaken' => true],
            ['name' => 'Untracked', 'category' => $categoryId, 'active' => true, 'price' => 4.50, 'stock' => 0, 'stocktaken' => false],
        ]);

        Livewire::test(ClubApp::class, ['section' => 'sales'])
            ->assertDontSee('Sold out')
            ->assertSee('Available')
            ->assertSee('Untracked');
    }

    public function test_cash_sale_cart_can_add_remove_and_commit_multiple_products(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $firstProductId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 2.50,
            'stock' => 3,
            'stocktaken' => true,
        ], 'prod_id');
        $secondProductId = (int) DB::table('item')->insertGetId([
            'name' => 'Juice',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.75,
            'stock' => 5,
            'stocktaken' => true,
        ], 'prod_id');

        Livewire::test(ClubApp::class, ['section' => 'sales'])
            ->set('saleMode', 'cash')
            ->call('sell', $firstProductId)
            ->call('sell', $secondProductId)
            ->call('sell', $firstProductId)
            ->assertSet('cashSaleCart', [$firstProductId => 2, $secondProductId => 1])
            ->assertSee('$9.75')
            ->call('removeCashSaleItem', $secondProductId)
            ->assertSet('cashSaleCart', [$firstProductId => 2])
            ->call('completeCashSale')
            ->assertHasNoErrors()
            ->assertDispatched('sale-recorded', message: 'Cash sale completed: $5.00.');

        $this->assertSame(1, (int) DB::table('item')->where('prod_id', $firstProductId)->value('stock'));
        $this->assertSame(5, (int) DB::table('item')->where('prod_id', $secondProductId)->value('stock'));
        $this->assertDatabaseHas('journal', [
            'event_type' => 501,
            'product_id' => $firstProductId,
            'actor_member_id' => $this->actor->m_id,
            'comment' => 'Cash sale: 2 x $2.50 = $5.00',
        ]);
        $this->assertDatabaseMissing('journal', ['event_type' => 501, 'product_id' => $secondProductId]);
    }

    public function test_cash_sale_stock_is_revalidated_and_checkout_is_atomic(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $firstProductId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 2.50,
            'stock' => 3,
            'stocktaken' => true,
        ], 'prod_id');
        $secondProductId = (int) DB::table('item')->insertGetId([
            'name' => 'Juice',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.75,
            'stock' => 1,
            'stocktaken' => true,
        ], 'prod_id');
        $cashSale = Livewire::test(ClubApp::class, ['section' => 'sales'])
            ->set('saleMode', 'cash')
            ->call('sell', $firstProductId)
            ->call('sell', $secondProductId);

        DB::table('item')->where('prod_id', $secondProductId)->update(['stock' => 0]);

        $cashSale->call('completeCashSale')->assertHasErrors('cashSaleCart');

        $this->assertSame(3, (int) DB::table('item')->where('prod_id', $firstProductId)->value('stock'));
        $this->assertDatabaseMissing('journal', ['event_type' => 501]);
    }

    public function test_regular_member_sales_page_shows_their_member_balance(): void
    {
        $member = Member::factory()->create(['balance' => 17.50]);
        $this->actingAs($member);

        $this->get('/sales')
            ->assertOk()
            ->assertSee('Your member balance')
            ->assertSee('$17.50')
            ->assertDontSee('Shout balance');
    }

    public function test_member_titles_are_seeded_and_saved(): void
    {
        $this->assertSame(
            ['Mr', 'Mrs', 'Miss', 'Mx', 'Other'],
            DB::table('titles')
                ->orderByRaw("CASE title_name WHEN 'Mr' THEN 1 WHEN 'Mrs' THEN 2 WHEN 'Miss' THEN 3 WHEN 'Mx' THEN 4 WHEN 'Other' THEN 5 ELSE 6 END")
                ->pluck('title_name')
                ->all(),
        );

        $missTitleId = (int) DB::table('titles')->where('title_name', 'Miss')->value('title_id');

        Livewire::test(ClubApp::class)
            ->set('firstName', 'Jamie')
            ->set('lastName', 'Example')
            ->set('memberEmail', 'jamie@example.com')
            ->set('memberUsername', 'jamie_example')
            ->set('memberPassword', 'Jamie-Test-Password!')
            ->set('memberPasswordConfirmation', 'Jamie-Test-Password!')
            ->set('titleId', $missTitleId)
            ->set('paysSubs', false)
            ->call('saveMember')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('members', [
            'first_name' => 'Jamie',
            'last_name' => 'Example',
            'title_id' => $missTitleId,
            'pays_subs' => false,
        ]);
    }

    public function test_seeding_preserves_existing_database_settings(): void
    {
        DB::table('settings')->where('title', 'shout')->update(['value' => 28.50]);
        DB::table('settings')->where('title', 'member_warning')->update(['value' => 175]);

        app(DatabaseSeeder::class)->run();

        $this->assertEquals(28.5, (float) DB::table('settings')->where('title', 'shout')->value('value'));
        $this->assertEquals(175, (float) DB::table('settings')->where('title', 'member_warning')->value('value'));
    }

    public function test_member_sale_updates_balance_stock_purchase_and_journal_atomically(): void
    {
        $memberId = (int) DB::table('members')->insertGetId([
            'first_name' => 'Avery',
            'last_name' => 'Example',
            'title_id' => DB::table('titles')->where('title_name', 'Other')->value('title_id'),
            'pays_subs' => true,
            'active' => true,
            'balance' => 0,
        ], 'm_id');
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 3,
            'stocktaken' => true,
        ], 'prod_id');

        Livewire::test(ClubApp::class)
            ->set('memberId', $memberId)
            ->call('sell', $productId)
            ->call('sell', $productId)
            ->assertHasNoErrors()
            ->assertDispatched('sale-recorded', message: 'Soda sale recorded.');

        $this->assertEquals(9, (float) DB::table('members')->where('m_id', $memberId)->value('balance'));
        $this->assertSame(1, (int) DB::table('item')->where('prod_id', $productId)->value('stock'));
        $this->assertSame(2, DB::table('purchase')->where('m_id', $memberId)->where('prod_id', $productId)->count());
        $this->assertDatabaseHas('purchase', ['m_id' => $memberId, 'prod_id' => $productId, 'actor_member_id' => $this->actor->m_id]);
        $this->assertDatabaseHas('journal', ['event_type' => 400, 'member_id' => $memberId, 'product_id' => $productId, 'actor_member_id' => $this->actor->m_id]);
    }

    public function test_payment_and_manual_charge_update_the_member_ledger(): void
    {
        $memberId = (int) DB::table('members')->insertGetId([
            'first_name' => 'Avery',
            'last_name' => 'Example',
            'title_id' => DB::table('titles')->where('title_name', 'Other')->value('title_id'),
            'pays_subs' => true,
            'active' => true,
            'balance' => 10,
        ], 'm_id');

        Livewire::test(ClubApp::class)
            ->set('memberId', $memberId)
            ->set('paymentAmount', '3.25')
            ->set('paymentMethod', 'EFT')
            ->call('recordPayment')
            ->set('chargeAmount', '2.00')
            ->set('chargeComment', 'Club supplies')
            ->call('addCharge')
            ->assertHasNoErrors();

        $this->assertEquals(8.75, (float) DB::table('members')->where('m_id', $memberId)->value('balance'));
        $this->assertDatabaseHas('payment', ['m_id' => $memberId, 'amount' => 3.25, 'method' => 'EFT', 'actor_member_id' => $this->actor->m_id]);
        $this->assertDatabaseHas('journal', ['event_type' => 500, 'member_id' => $memberId, 'actor_member_id' => $this->actor->m_id]);
        $this->assertDatabaseHas('journal', ['event_type' => 601, 'member_id' => $memberId, 'comment' => 'Club supplies', 'actor_member_id' => $this->actor->m_id]);
    }

    public function test_subscription_is_added_only_to_active_members_who_pay_subscriptions(): void
    {
        $this->actingAs(Member::factory()->admin()->create());

        $activeId = (int) DB::table('members')->insertGetId([
            'first_name' => 'Active',
            'last_name' => 'Member',
            'title_id' => DB::table('titles')->where('title_name', 'Other')->value('title_id'),
            'pays_subs' => true,
            'active' => true,
            'balance' => 0,
        ], 'm_id');
        $inactiveId = (int) DB::table('members')->insertGetId([
            'first_name' => 'Inactive',
            'last_name' => 'Member',
            'title_id' => DB::table('titles')->where('title_name', 'Other')->value('title_id'),
            'pays_subs' => true,
            'active' => false,
            'balance' => 0,
        ], 'm_id');
        $exemptId = (int) DB::table('members')->insertGetId([
            'first_name' => 'Exempt',
            'last_name' => 'Member',
            'title_id' => DB::table('titles')->where('title_name', 'Other')->value('title_id'),
            'pays_subs' => false,
            'active' => true,
            'balance' => 0,
        ], 'm_id');

        Livewire::test(ClubApp::class)
            ->call('addSubscriptions')
            ->assertHasNoErrors();

        $this->assertEquals(5, (float) DB::table('members')->where('m_id', $activeId)->value('balance'));
        $this->assertEquals(0, (float) DB::table('members')->where('m_id', $inactiveId)->value('balance'));
        $this->assertEquals(0, (float) DB::table('members')->where('m_id', $exemptId)->value('balance'));
        $this->assertDatabaseHas('journal', ['event_type' => 600, 'member_id' => $activeId]);
        $this->assertDatabaseMissing('journal', ['event_type' => 600, 'member_id' => $inactiveId]);
        $this->assertDatabaseMissing('journal', ['event_type' => 600, 'member_id' => $exemptId]);
    }

    public function test_stock_receipt_writeoff_and_count_are_journaled(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 3,
            'stocktaken' => true,
        ], 'prod_id');

        Livewire::test(ClubApp::class)
            ->set('stockProductId', $productId)
            ->set('stockQuantity', '5')
            ->set('stockCost', '2.00')
            ->call('adjustStock')
            ->set('writeOffQuantity', '2')
            ->set('stockComment', 'Damaged')
            ->call('writeOffStock')
            ->set('countedStock', '4')
            ->call('recordStockCount')
            ->assertHasNoErrors();

        $this->assertSame(4, (int) DB::table('item')->where('prod_id', $productId)->value('stock'));
        $this->assertDatabaseHas('restock', ['prod_id' => $productId, 'qty' => 5]);
        $this->assertDatabaseHas('restock', ['prod_id' => $productId, 'qty' => 5, 'actor_member_id' => $this->actor->m_id]);
        $this->assertDatabaseHas('journal', ['event_type' => 402, 'product_id' => $productId, 'actor_member_id' => $this->actor->m_id]);
        $this->assertDatabaseHas('journal', ['event_type' => 401, 'product_id' => $productId, 'actor_member_id' => $this->actor->m_id]);
        $this->assertDatabaseHas('journal', ['event_type' => 404, 'product_id' => $productId, 'actor_member_id' => $this->actor->m_id]);
    }

    public function test_total_stock_cost_is_converted_to_unit_cost_when_receiving_stock(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 1,
            'stocktaken' => true,
        ], 'prod_id');

        Livewire::test(ClubApp::class, ['section' => 'stock'])
            ->call('editProduct', $productId)
            ->set('stockQuantity', '4')
            ->set('stockCostMode', 'total')
            ->set('stockCost', '12.00')
            ->assertSee('Calculated unit cost: $3.00')
            ->call('adjustStock')
            ->assertHasNoErrors();

        $this->assertSame(5, (int) DB::table('item')->where('prod_id', $productId)->value('stock'));
        $this->assertDatabaseHas('restock', [
            'prod_id' => $productId,
            'qty' => 4,
            'price' => 3.00,
        ]);
    }

    public function test_category_can_be_created_and_renamed(): void
    {
        Livewire::test(ClubApp::class)
            ->set('categoryName', 'Drinks')
            ->set('categoryPrice', '4.50')
            ->call('saveCategory')
            ->assertHasNoErrors()
            ->assertSet('categoryName', '');

        $categoryId = (int) DB::table('category')->value('cat_id');

        Livewire::test(ClubApp::class)
            ->call('editCategory', $categoryId)
            ->set('categoryName', 'Cold drinks')
            ->call('saveCategory')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('category', ['cat_id' => $categoryId, 'cat_name' => 'Cold drinks']);
        $this->assertDatabaseHas('journal', ['event_type' => 301, 'comment' => 'Category modified: Cold drinks']);
    }

    public function test_category_default_price_is_shown_and_used_when_new_product_price_is_blank(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');

        Livewire::test(ClubApp::class, ['section' => 'stock'])
            ->set('categoryId', $categoryId)
            ->assertSet('productPrice', '4.5')
            ->set('productName', 'Soda')
            ->set('productPrice', '')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('item', [
            'name' => 'Soda',
            'category' => $categoryId,
            'price' => 4.50,
        ]);
    }

    public function test_stock_controls_appear_for_the_selected_product(): void
    {
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 3,
            'stocktaken' => true,
        ], 'prod_id');

        Livewire::test(ClubApp::class, ['section' => 'stock'])
            ->assertSee('Add a product')
            ->assertDontSee('Manage stock')
            ->call('editProduct', $productId)
            ->assertSee('Edit product')
            ->assertSee('Manage stock')
            ->assertSee('Soda')
            ->assertSet('stockProductId', $productId);
    }

    public function test_stock_tracked_sale_cannot_oversell(): void
    {
        $memberId = (int) DB::table('members')->insertGetId([
            'first_name' => 'Avery',
            'last_name' => 'Example',
            'title_id' => DB::table('titles')->where('title_name', 'Other')->value('title_id'),
            'pays_subs' => true,
            'active' => true,
            'balance' => 0,
        ], 'm_id');
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 0,
            'stocktaken' => true,
        ], 'prod_id');

        Livewire::test(ClubApp::class)
            ->set('memberId', $memberId)
            ->call('sell', $productId)
            ->assertHasErrors('sale');

        $this->assertEquals(0, (float) DB::table('members')->where('m_id', $memberId)->value('balance'));
        $this->assertDatabaseMissing('purchase', ['m_id' => $memberId, 'prod_id' => $productId]);
        $this->assertDatabaseMissing('journal', ['event_type' => 400, 'member_id' => $memberId, 'product_id' => $productId]);
    }

    public function test_shout_sale_debits_the_shared_balance_and_stock(): void
    {
        DB::table('settings')->where('title', 'shout')->update(['value' => 8]);
        $categoryId = (int) DB::table('category')->insertGetId([
            'cat_name' => 'Drinks',
            'default_price' => 4.50,
        ], 'cat_id');
        $productId = (int) DB::table('item')->insertGetId([
            'name' => 'Soda',
            'category' => $categoryId,
            'active' => true,
            'price' => 4.50,
            'stock' => 1,
            'stocktaken' => true,
        ], 'prod_id');

        Livewire::test(ClubApp::class)
            ->set('saleMode', 'shout')
            ->call('sell', $productId)
            ->assertHasNoErrors();

        $this->assertEquals(3.5, (float) DB::table('settings')->where('title', 'shout')->value('value'));
        $this->assertSame(0, (int) DB::table('item')->where('prod_id', $productId)->value('stock'));
        $this->assertDatabaseHas('journal', ['event_type' => 502, 'product_id' => $productId, 'actor_member_id' => $this->actor->m_id]);
    }
}
