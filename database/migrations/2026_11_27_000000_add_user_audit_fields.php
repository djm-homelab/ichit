<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'name')) {
                    $table->string('name')->nullable();
                }
                if (! Schema::hasColumn('users', 'first_name')) {
                    $table->string('first_name')->nullable();
                }
                if (! Schema::hasColumn('users', 'last_name')) {
                    $table->string('last_name')->nullable();
                }
                if (! Schema::hasColumn('users', 'username')) {
                    $table->string('username')->nullable();
                }
                if (! Schema::hasColumn('users', 'is_admin')) {
                    $table->boolean('is_admin')->default(false);
                }
            });

            if (Schema::hasColumn('users', 'username')) {
                foreach (DB::table('users')->whereNull('username')->orderBy('id')->get() as $user) {
                    $legacyName = Schema::hasColumn('users', 'name') ? ($user->name ?? '') : '';
                    $parts = preg_split('/\s+/', trim((string) $legacyName), 2) ?: [];
                    $firstName = $parts[0] ?? Str::before((string) $user->email, '@');
                    $lastName = $parts[1] ?? '';
                    $base = Str::slug(Str::before((string) $user->email, '@'), '_');
                    $base = $base !== '' ? $base : 'user';
                    $username = $base;
                    $suffix = 1;
                    while (DB::table('users')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                        $username = $base.'_'.$suffix++;
                    }

                    DB::table('users')->where('id', $user->id)->update([
                        'first_name' => $user->first_name ?? $firstName,
                        'last_name' => $user->last_name ?? $lastName,
                        'username' => $username,
                    ]);
                }

                $indexName = 'users_username_unique';
                $indexes = collect(Schema::getIndexes('users'))->pluck('name');
                if (! $indexes->contains($indexName)) {
                    Schema::table('users', fn (Blueprint $table) => $table->unique('username', $indexName));
                }
            }
        }

        foreach (['journal', 'purchase', 'payment', 'restock'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'user_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        // Keep account and audit data intact when rolling back application code.
    }
};
