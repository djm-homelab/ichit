<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

trait LedgerActions
{
    private function journal(int $eventType, ?int $memberId, ?int $productId, ?string $comment): void
    {
        DB::table('journal')->insert([
            'event_type' => $eventType,
            'member_id' => $memberId,
            'product_id' => $productId,
            'comment' => $comment,
            'actor_member_id' => auth()->id(),
        ]);
    }

    private function nextTimestamp(string $table, array $where): Carbon
    {
        $databaseNow = DB::selectOne('SELECT CURRENT_TIMESTAMP AS database_now')->database_now;
        $timestamp = Carbon::parse($databaseNow);
        $latest = DB::table($table)->where($where)->max('dtg');

        if ($latest && $timestamp->format('Y-m-d H:i:s') <= $latest) {
            return Carbon::parse($latest)->addSecond();
        }

        return $timestamp;
    }
}
