<?php

namespace App\Livewire;

use App\Livewire\Concerns\InventoryActions;
use App\Livewire\Concerns\LedgerActions;
use App\Livewire\Concerns\MemberActions;
use App\Livewire\Concerns\ProfileActions;
use App\Livewire\Concerns\ReportActions;
use App\Livewire\Concerns\SalesActions;
use App\Livewire\Concerns\SettingsActions;
use App\Livewire\Concerns\SubscriptionActions;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ClubApp extends Component
{
    use InventoryActions, LedgerActions, MemberActions, ProfileActions, ReportActions, SalesActions, SettingsActions, SubscriptionActions;

    #[Locked]
    public string $section = 'overview';

    public string $search = '';

    public string $saleMode = 'member';

    public array $cashSaleCart = [];

    public ?int $memberId = null;

    public ?int $editingMemberId = null;

    public ?int $editingProductId = null;

    public string $firstName = '';

    public string $lastName = '';

    public string $memberEmail = '';

    public string $memberUsername = '';

    public string $memberPassword = '';

    public string $memberPasswordConfirmation = '';

    public ?int $titleId = null;

    public bool $paysSubs = true;

    public bool $active = true;

    public string $paymentAmount = '';

    public string $paymentMethod = 'Cash';

    public string $paymentComment = '';

    public string $chargeAmount = '';

    public string $chargeComment = '';

    public string $categoryName = '';

    public string $categoryPrice = '';

    public ?int $editingCategoryId = null;

    public string $productName = '';

    public ?int $categoryId = null;

    public string $productPrice = '';

    public bool $productActive = true;

    public bool $stockTaken = true;

    public ?int $stockProductId = null;

    public string $stockQuantity = '';

    public string $stockCostMode = 'unit';

    public string $stockCost = '';

    public string $stockComment = '';

    public string $writeOffQuantity = '';

    public string $countedStock = '';

    public string $shoutAmount = '';

    public string $unitName = '';

    public array $settings = [];

    public string $profileFirstName = '';

    public string $profileLastName = '';

    public string $profileEmail = '';

    public string $profileUsername = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(string $section = 'overview'): void
    {
        abort_unless(in_array($section, ['overview', 'sales', 'members', 'stock', 'reports', 'settings', 'profile'], true), 404);
        if (! auth()->user()->is_admin && $section === 'overview') {
            $section = 'sales';
        }
        abort_unless(auth()->user()->is_admin || in_array($section, ['sales', 'profile'], true), 403);

        $this->section = $section;
        $this->memberId = auth()->id();
        if (! auth()->user()->is_admin) {
            $this->saleMode = 'member';
        }
        $this->unitName = (string) (DB::table('unit_name')->value('name') ?? 'Social Club');
        $this->settings = DB::table('settings')->pluck('value', 'title')->all();
        $this->profileFirstName = auth()->user()->first_name;
        $this->profileLastName = auth()->user()->last_name;
        $this->profileEmail = auth()->user()->email;
        $this->profileUsername = auth()->user()->username;
    }

    public function render()
    {
        $products = fn () => DB::table('item')
            ->join('category', 'item.category', '=', 'category.cat_id')
            ->orderBy('category.cat_name')
            ->orderBy('item.name')
            ->select('item.*', 'category.cat_name')
            ->get();
        $activeMembers = fn () => DB::table('members')
            ->leftJoin('titles', 'members.title_id', '=', 'titles.title_id')
            ->where('members.active', true)
            ->orderBy('members.last_name')
            ->select('members.*', 'titles.title_name')
            ->get();
        $journal = fn () => DB::table('journal')
            ->leftJoin('event_types', 'journal.event_type', '=', 'event_types.event_type')
            ->leftJoin('members', 'journal.member_id', '=', 'members.m_id')
            ->leftJoin('item', 'journal.product_id', '=', 'item.prod_id')
            ->leftJoin('members as actors', 'journal.actor_member_id', '=', 'actors.m_id')
            ->orderByDesc('journal.timestamp')
            ->limit(40)
            ->select('journal.*', 'event_types.event_description', 'members.first_name', 'members.last_name', 'item.name as product_name', 'actors.username as actor_username')
            ->get();
        $stats = fn () => [
            'member_count' => DB::table('members')->where('active', true)->count(),
            'outstanding' => DB::table('members')->sum('balance'),
            'product_count' => DB::table('item')->where('active', true)->count(),
            'stock_value' => DB::table('item')->selectRaw('COALESCE(SUM(stock * price), 0) as value')->value('value'),
            'shout_balance' => DB::table('settings')->where('title', 'shout')->value('value') ?? 0,
        ];
        $cashSaleCart = $this->cashSaleCartData();
        $data = match ($this->section) {
            'overview' => ['journal' => $journal(), 'stats' => $stats()],
            'sales' => [
                'activeMembers' => $activeMembers(),
                'categories' => DB::table('category')->orderBy('cat_name')->get(),
                'products' => $products()
                    ->filter(fn ($product): bool => ! $product->stocktaken || (int) $product->stock > 0)
                    ->values(),
                'stats' => array_merge($stats(), [
                    'member_balance' => DB::table('members')->where('m_id', auth()->id())->value('balance') ?? 0,
                ]),
                'cashSaleCartItems' => $cashSaleCart['items'],
                'cashSaleTotal' => $cashSaleCart['total'],
            ],
            'members' => [
                'members' => DB::table('members')
                    ->leftJoin('titles', 'members.title_id', '=', 'titles.title_id')
                    ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                        $query->where('first_name', 'like', '%'.$this->search.'%')
                            ->orWhere('last_name', 'like', '%'.$this->search.'%');
                    }))
                    ->orderBy('titles.title_name')
                    ->orderBy('last_name')
                    ->select('members.*', 'titles.title_name')
                    ->get(),
                'activeMembers' => $activeMembers(),
                'titles' => DB::table('titles')
                    ->orderByRaw("CASE title_name WHEN 'Mr' THEN 1 WHEN 'Mrs' THEN 2 WHEN 'Miss' THEN 3 WHEN 'Mx' THEN 4 WHEN 'Other' THEN 5 ELSE 6 END")
                    ->get(),
            ],
            'stock' => [
                'categories' => DB::table('category')->orderBy('cat_name')->get(),
                'products' => $products(),
                'stats' => $stats(),
            ],
            'reports' => [
                ...$this->reportPageData(),
                'lastBill' => DB::table('journal')->where('event_type', 700)->max('timestamp'),
            ],
            'profile' => [
                'memberAccount' => DB::table('members')
                    ->leftJoin('titles', 'members.title_id', '=', 'titles.title_id')
                    ->where('members.m_id', auth()->id())
                    ->select('members.*', 'titles.title_name')
                    ->firstOrFail(),
                'purchaseHistory' => DB::table('purchase')
                    ->join('item', 'purchase.prod_id', '=', 'item.prod_id')
                    ->where('purchase.m_id', auth()->id())
                    ->orderByDesc('purchase.dtg')
                    ->limit(100)
                    ->select('purchase.dtg', 'item.name as product_name', 'item.price')
                    ->get(),
                'accountHistory' => DB::table('journal')
                    ->leftJoin('event_types', 'journal.event_type', '=', 'event_types.event_type')
                    ->where('journal.member_id', auth()->id())
                    ->whereIn('journal.event_type', [500, 600, 601, 700, 701])
                    ->orderByDesc('journal.timestamp')
                    ->limit(100)
                    ->select('journal.timestamp', 'journal.comment', 'event_types.event_description')
                    ->get(),
            ],
            default => [],
        };

        return view('livewire.club-app', $data)
            ->layout('components.layouts.club', ['unitName' => $this->unitName]);
    }
}
