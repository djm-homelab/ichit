<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IdentityConsolidationMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_moves_existing_accounts_and_audit_attribution_onto_members(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        $unlinkedMember = Member::factory()->create();
        $firstLinkedMember = Member::factory()->create(['first_name' => 'First', 'last_name' => 'Account']);
        $secondLinkedMember = Member::factory()->create(['first_name' => 'Second', 'last_name' => 'Account']);
        $firstUserId = (int) DB::table('users')->insertGetId([
            'name' => 'First Account',
            'first_name' => 'First',
            'last_name' => 'Account',
            'username' => 'first.account',
            'email' => 'first@example.com',
            'password' => Hash::make('First-Account-Password!'),
            'is_admin' => true,
        ]);
        $secondUserId = (int) DB::table('users')->insertGetId([
            'name' => 'Second Account',
            'first_name' => 'Second',
            'last_name' => 'Account',
            'username' => 'second.account',
            'email' => 'second@example.com',
            'password' => Hash::make('Second-Account-Password!'),
            'is_admin' => false,
        ]);

        Schema::table('members', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->unique();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
        DB::table('members')->where('m_id', $firstLinkedMember->m_id)->update(['user_id' => $firstUserId]);
        DB::table('members')->where('m_id', $secondLinkedMember->m_id)->update(['user_id' => $secondUserId]);

        foreach (['journal', 'purchase', 'payment', 'restock'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('actor_member_id');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        DB::table('journal')->insert([
            ['event_type' => 999, 'user_id' => $firstUserId, 'comment' => 'first actor'],
            ['event_type' => 999, 'user_id' => $secondUserId, 'comment' => 'second actor'],
        ]);
        DB::table('sessions')->insert([
            'id' => 'legacy-session',
            'user_id' => $firstUserId,
            'payload' => 'legacy',
            'last_activity' => time(),
        ]);

        $migration = require base_path('database/migrations/2026_12_16_000000_merge_user_accounts_into_members.php');
        $migration->up();

        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasColumn('members', 'user_id'));
        $this->assertSame('first.account', $firstLinkedMember->fresh()->username);
        $this->assertSame('first@example.com', $firstLinkedMember->fresh()->email);
        $this->assertTrue($firstLinkedMember->fresh()->is_admin);
        $this->assertTrue(Hash::check('First-Account-Password!', $firstLinkedMember->fresh()->password));
        $this->assertNotNull($unlinkedMember->fresh()->username);
        $this->assertNotNull($unlinkedMember->fresh()->password);
        $this->assertSame(
            [$firstLinkedMember->m_id, $secondLinkedMember->m_id],
            DB::table('journal')->orderBy('event_id')->pluck('actor_member_id')->all(),
        );
        $this->assertSame(0, DB::table('sessions')->count());
        foreach (['journal', 'purchase', 'payment', 'restock'] as $tableName) {
            $this->assertTrue(Schema::hasColumn($tableName, 'actor_member_id'));
            $this->assertFalse(Schema::hasColumn($tableName, 'user_id'));
        }
    }
}
