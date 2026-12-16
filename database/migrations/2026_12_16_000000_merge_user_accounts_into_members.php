<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('members')) {
            return;
        }

        Schema::table('members', function (Blueprint $table): void {
            foreach ([
                'username' => fn () => $table->string('username')->nullable(),
                'email' => fn () => $table->string('email')->nullable(),
                'password' => fn () => $table->string('password')->nullable(),
                'is_admin' => fn () => $table->boolean('is_admin')->default(false),
                'remember_token' => fn () => $table->rememberToken(),
            ] as $column => $addColumn) {
                if (! Schema::hasColumn('members', $column)) {
                    $addColumn();
                }
            }
        });

        $userToMember = [];
        if (Schema::hasTable('users')) {
            foreach (DB::table('users')->orderBy('id')->get() as $user) {
                $member = Schema::hasColumn('members', 'user_id')
                    ? DB::table('members')->where('user_id', $user->id)->first()
                    : null;

                $member ??= DB::table('members')
                    ->where('first_name', $user->first_name)
                    ->where('last_name', $user->last_name)
                    ->first();

                if (! $member) {
                    throw new RuntimeException("Cannot merge account {$user->id}: no matching member record exists.");
                }

                $userToMember[$user->id] = $member->m_id;
                DB::table('members')->where('m_id', $member->m_id)->update([
                    'username' => $user->username,
                    'email' => $user->email,
                    'password' => $user->password,
                    'is_admin' => $user->is_admin,
                    'remember_token' => $user->remember_token,
                ]);
            }
        }

        foreach (DB::table('members')->orderBy('m_id')->get() as $member) {
            $username = $member->username;
            if (! $username) {
                $base = Str::slug($member->first_name.'_'.$member->last_name, '_') ?: 'member';
                $username = $base.'_'.$member->m_id;
                $suffix = 1;
                while (DB::table('members')->where('username', $username)->where('m_id', '!=', $member->m_id)->exists()) {
                    $username = $base.'_'.$member->m_id.'_'.$suffix++;
                }
            }

            $email = $member->email ?: 'member-'.$member->m_id.'@members.invalid';
            $suffix = 1;
            while (DB::table('members')->where('email', $email)->where('m_id', '!=', $member->m_id)->exists()) {
                $email = 'member-'.$member->m_id.'-'.$suffix++.'@members.invalid';
            }

            DB::table('members')->where('m_id', $member->m_id)->update([
                'username' => $username,
                'email' => $email,
                'password' => $member->password ?: Hash::make(Str::random(64)),
            ]);
        }

        foreach (['journal', 'purchase', 'payment', 'restock'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'user_id')) {
                continue;
            }

            foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
                if (in_array('user_id', $foreignKey['columns'], true) && $foreignKey['foreign_table'] === 'users') {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropForeign(
                        DB::connection()->getDriverName() === 'sqlite' ? $foreignKey['columns'] : $foreignKey['name'],
                    ));
                }
            }

            if ($userToMember !== []) {
                $mapping = collect($userToMember)
                    ->map(fn (int $memberId, int|string $userId): string => 'WHEN '.(int) $userId.' THEN '.(int) $memberId)
                    ->implode(' ');
                DB::table($tableName)
                    ->whereIn('user_id', array_keys($userToMember))
                    ->update(['user_id' => DB::raw('CASE user_id '.$mapping.' ELSE user_id END')]);
            }
            DB::table($tableName)->whereNotNull('user_id')->whereNotIn('user_id', array_values($userToMember))->update(['user_id' => null]);

            Schema::table($tableName, function (Blueprint $table): void {
                $table->renameColumn('user_id', 'actor_member_id');
            });
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }

        if (Schema::hasColumn('members', 'user_id')) {
            foreach (Schema::getForeignKeys('members') as $foreignKey) {
                if (in_array('user_id', $foreignKey['columns'], true) && $foreignKey['foreign_table'] === 'users') {
                    Schema::table('members', fn (Blueprint $table) => $table->dropForeign(
                        DB::connection()->getDriverName() === 'sqlite' ? $foreignKey['columns'] : $foreignKey['name'],
                    ));
                }
            }
            foreach (Schema::getIndexes('members') as $index) {
                if ($index['columns'] === ['user_id'] && $index['unique']) {
                    Schema::table('members', fn (Blueprint $table) => $table->dropUnique($index['name']));
                }
            }
            Schema::table('members', fn (Blueprint $table) => $table->dropColumn('user_id'));
        }

        foreach (['username', 'email'] as $uniqueColumn) {
            $hasUniqueIndex = collect(Schema::getIndexes('members'))
                ->contains(fn (array $index): bool => $index['columns'] === [$uniqueColumn] && $index['unique']);
            if (! $hasUniqueIndex) {
                Schema::table('members', fn (Blueprint $table) => $table->unique($uniqueColumn));
            }
        }

        if (Schema::hasTable('users')) {
            Schema::drop('users');
        }
    }

    public function down(): void
    {
        // Account and audit data are consolidated; recreating separate identities would be lossy.
    }
};
