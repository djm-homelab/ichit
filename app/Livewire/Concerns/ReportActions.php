<?php

namespace App\Livewire\Concerns;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait ReportActions
{
    public string $reportType = 'journal';

    public ?int $reportProductId = null;

    public ?int $reportActorId = null;

    public ?int $reportMemberId = null;

    public string $reportFrom = '';

    public string $reportTo = '';

    public function applyReportFilters(): void
    {
        $this->authorizeReportAccess();
        $this->validate($this->reportRules());
    }

    public function exportReport(): mixed
    {
        $this->authorizeReportAccess();
        $this->validate($this->reportRules());

        $report = $this->buildReportData();

        $content = Pdf::loadView('reports.pdf', [
            'title' => $this->reportTitle(),
            'reportType' => $this->reportType,
            'rows' => $report['rows'],
            'totals' => $report['totals'],
            'filters' => $this->reportFilterDescription(),
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape')->output();

        return response()->streamDownload(
            static function () use ($content): void {
                echo $content;
            },
            'ichit-'.$this->reportType.'-'.now()->format('Ymd-His').'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function reportPageData(): array
    {
        $report = $this->buildReportData();

        return [
            'reportType' => $this->reportType,
            'reportTitle' => $this->reportTitle(),
            'reportRows' => $report['rows'],
            'reportTotals' => $report['totals'],
            'reportProducts' => DB::table('item')->orderBy('name')->get(['prod_id', 'name']),
            'reportMembers' => DB::table('members')->orderBy('last_name')->orderBy('first_name')
                ->get(['m_id', 'first_name', 'last_name', 'username']),
        ];
    }

    private function buildReportData(): array
    {
        $rows = match ($this->reportType) {
            'balances' => $this->balanceReportRows(),
            'stock' => $this->stockReportRows(),
            'margins' => $this->marginReportRows(),
            default => $this->journalReportRows(),
        };

        return [
            'rows' => $rows,
            'totals' => $this->reportType === 'margins' ? $this->marginReportTotals($rows) : [],
        ];
    }

    private function journalReportRows(): Collection
    {
        return DB::table('journal')
            ->leftJoin('event_types', 'journal.event_type', '=', 'event_types.event_type')
            ->leftJoin('members', 'journal.member_id', '=', 'members.m_id')
            ->leftJoin('item', 'journal.product_id', '=', 'item.prod_id')
            ->leftJoin('members as actors', 'journal.actor_member_id', '=', 'actors.m_id')
            ->when($this->reportProductId, fn ($query) => $query->where('journal.product_id', $this->reportProductId))
            ->when($this->reportActorId, fn ($query) => $query->where('journal.actor_member_id', $this->reportActorId))
            ->when($this->reportMemberId, fn ($query) => $query->where('journal.member_id', $this->reportMemberId))
            ->when($this->reportFrom !== '', fn ($query) => $query->whereDate('journal.timestamp', '>=', $this->reportFrom))
            ->when($this->reportTo !== '', fn ($query) => $query->whereDate('journal.timestamp', '<=', $this->reportTo))
            ->orderByDesc('journal.timestamp')
            ->orderByDesc('journal.event_id')
            ->select(
                'journal.*',
                'event_types.event_description',
                'members.first_name as subject_first_name',
                'members.last_name as subject_last_name',
                'item.name as product_name',
                'actors.first_name as actor_first_name',
                'actors.last_name as actor_last_name',
                'actors.username as actor_username',
            )
            ->get();
    }

    private function balanceReportRows(): Collection
    {
        return DB::table('members')
            ->leftJoin('titles', 'members.title_id', '=', 'titles.title_id')
            ->orderByDesc('members.balance')
            ->orderBy('members.last_name')
            ->select('members.*', 'titles.title_name')
            ->get();
    }

    private function stockReportRows(): Collection
    {
        return DB::table('item')
            ->join('category', 'item.category', '=', 'category.cat_id')
            ->orderBy('category.cat_name')
            ->orderBy('item.name')
            ->select('item.*', 'category.cat_name')
            ->get();
    }

    private function marginReportRows(): Collection
    {
        $averageCosts = DB::table('restock')
            ->where('qty', '>', 0)
            ->select('prod_id')
            ->selectRaw('SUM(price * qty) / NULLIF(SUM(qty), 0) as average_unit_cost')
            ->groupBy('prod_id');

        return DB::table('item')
            ->join('category', 'item.category', '=', 'category.cat_id')
            ->leftJoinSub($averageCosts, 'costs', 'item.prod_id', '=', 'costs.prod_id')
            ->orderBy('category.cat_name')
            ->orderBy('item.name')
            ->select(
                'item.prod_id',
                'item.name',
                'item.price as sale_price',
                'item.stock',
                'item.stocktaken',
                'category.cat_name',
                'costs.average_unit_cost',
            )
            ->get()
            ->map(function (object $product): object {
                $product->sale_price = (float) $product->sale_price;
                $product->average_unit_cost = $product->average_unit_cost === null
                    ? null
                    : (float) $product->average_unit_cost;
                $product->stock = (int) $product->stock;
                $product->unit_margin = $product->average_unit_cost === null
                    ? null
                    : $product->sale_price - $product->average_unit_cost;
                $product->margin_percent = $product->average_unit_cost === null || $product->sale_price <= 0
                    ? null
                    : ($product->unit_margin / $product->sale_price) * 100;
                $product->inventory_cost = ! $product->stocktaken || $product->average_unit_cost === null
                    ? null
                    : $product->stock * $product->average_unit_cost;
                $product->inventory_sale_value = ! $product->stocktaken
                    ? null
                    : $product->stock * $product->sale_price;
                $product->inventory_profit = $product->inventory_cost === null
                    ? null
                    : $product->inventory_sale_value - $product->inventory_cost;

                return $product;
            });
    }

    private function marginReportTotals(Collection $rows): array
    {
        $valuedRows = $rows->filter(fn (object $product): bool => $product->inventory_cost !== null);
        $inventoryCost = (float) $valuedRows->sum('inventory_cost');
        $saleValue = (float) $valuedRows->sum('inventory_sale_value');

        return [
            'products' => $rows->count(),
            'valued_products' => $valuedRows->count(),
            'inventory_cost' => $inventoryCost,
            'sale_value' => $saleValue,
            'gross_profit' => $saleValue - $inventoryCost,
            'margin_percent' => $saleValue > 0 ? (($saleValue - $inventoryCost) / $saleValue) * 100 : null,
        ];
    }

    private function reportTitle(): string
    {
        return match ($this->reportType) {
            'balances' => 'Outstanding member balances',
            'stock' => 'Stock levels',
            'margins' => 'Product profit margins',
            default => 'Journal activity',
        };
    }

    private function reportFilterDescription(): array
    {
        $filters = [];
        if ($this->reportType === 'journal') {
            if ($this->reportProductId) {
                $filters[] = 'Product: '.(DB::table('item')->where('prod_id', $this->reportProductId)->value('name') ?? 'Unknown');
            }
            if ($this->reportActorId) {
                $actor = DB::table('members')->where('m_id', $this->reportActorId)->first(['first_name', 'last_name', 'username']);
                if ($actor) {
                    $filters[] = 'Performed by: '.trim($actor->first_name.' '.$actor->last_name).' ('.$actor->username.')';
                }
            }
            if ($this->reportMemberId) {
                $member = DB::table('members')->where('m_id', $this->reportMemberId)->first(['first_name', 'last_name', 'username']);
                if ($member) {
                    $filters[] = 'Applies to member: '.trim($member->first_name.' '.$member->last_name).' ('.$member->username.')';
                }
            }
            if ($this->reportFrom !== '') {
                $filters[] = 'From: '.$this->reportFrom;
            }
            if ($this->reportTo !== '') {
                $filters[] = 'To: '.$this->reportTo;
            }
        }

        return $filters;
    }

    private function reportRules(): array
    {
        return [
            'reportType' => ['required', 'in:journal,balances,stock,margins'],
            'reportProductId' => ['nullable', 'integer', 'exists:item,prod_id'],
            'reportActorId' => ['nullable', 'integer', 'exists:members,m_id'],
            'reportMemberId' => ['nullable', 'integer', 'exists:members,m_id'],
            'reportFrom' => ['nullable', 'date_format:Y-m-d'],
            'reportTo' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:reportFrom'],
        ];
    }

    private function authorizeReportAccess(): void
    {
        abort_unless(auth()->user()->is_admin, 403);
    }
}
