<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('members') || ! Schema::hasTable('users')) {
            return;
        }

        if (! Schema::hasColumn('members', 'user_id')) {
            Schema::table('members', function (Blueprint $table): void {
                $table->unsignedBigInteger('user_id')->nullable()->unique();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        $otherTitleId = DB::table('titles')->where('title_name', 'Other')->value('title_id');

        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            if (DB::table('members')->where('user_id', $user->id)->exists()) {
                continue;
            }

            $member = DB::table('members')
                ->whereNull('user_id')
                ->where('first_name', $user->first_name)
                ->where('last_name', $user->last_name)
                ->first();

            if ($member) {
                DB::table('members')->where('m_id', $member->m_id)->update([
                    'user_id' => $user->id,
                    'title_id' => $member->title_id ?? $otherTitleId,
                ]);

                continue;
            }

            $duplicateName = DB::table('members')
                ->where('first_name', $user->first_name)
                ->where('last_name', $user->last_name)
                ->exists();

            if ($duplicateName) {
                throw new RuntimeException(
                    "Cannot create a member for user {$user->id}: a member with the same name is already linked to another user."
                );
            }

            DB::table('members')->insert([
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'title_id' => $otherTitleId,
                'user_id' => $user->id,
                'ara' => true,
                'active' => true,
                'balance' => 0,
            ]);
        }
    }

    public function down(): void
    {
        // Retain links and generated member records; rolling back must not delete user or ledger data.
    }
};
