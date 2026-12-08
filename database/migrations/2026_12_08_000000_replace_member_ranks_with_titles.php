<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('titles')) {
            Schema::create('titles', function (Blueprint $table): void {
                $table->increments('title_id');
                $table->string('title_name', 16)->unique();
            });
        }

        foreach (['Mr', 'Mrs', 'Miss', 'Mx', 'Other'] as $title) {
            DB::table('titles')->insertOrIgnore(['title_name' => $title]);
        }

        if (! Schema::hasTable('members')) {
            return;
        }

        if (! Schema::hasColumn('members', 'title_id')) {
            Schema::table('members', function (Blueprint $table): void {
                $table->unsignedInteger('title_id')->nullable();
            });
        }

        $otherTitleId = DB::table('titles')->where('title_name', 'Other')->value('title_id');
        DB::table('members')->whereNull('title_id')->update(['title_id' => $otherTitleId]);

        $hasTitleForeignKey = collect(Schema::getForeignKeys('members'))->contains(
            fn (array $foreignKey): bool => in_array('title_id', $foreignKey['columns'], true)
        );

        if (! $hasTitleForeignKey) {
            Schema::table('members', function (Blueprint $table): void {
                $table->foreign('title_id')->references('title_id')->on('titles')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Keep member data and legacy rank_id values intact during rollback.
    }
};
