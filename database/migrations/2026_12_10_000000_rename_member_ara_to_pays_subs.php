<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('members')
            && Schema::hasColumn('members', 'ara')
            && ! Schema::hasColumn('members', 'pays_subs')) {
            Schema::table('members', function (Blueprint $table): void {
                $table->renameColumn('ara', 'pays_subs');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('members')
            && Schema::hasColumn('members', 'pays_subs')
            && ! Schema::hasColumn('members', 'ara')) {
            Schema::table('members', function (Blueprint $table): void {
                $table->renameColumn('pays_subs', 'ara');
            });
        }
    }
};
