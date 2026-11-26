<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rank')) {
            Schema::create('rank', function (Blueprint $table): void {
                $table->increments('rank_id');
                $table->string('rank_abbrev', 8);
                $table->string('rank_full', 32);
            });
        }

        if (! Schema::hasTable('category')) {
            Schema::create('category', function (Blueprint $table): void {
                $table->increments('cat_id');
                $table->string('cat_name', 32);
                $table->decimal('default_price', 5, 2);
            });
        }

        if (! Schema::hasTable('members')) {
            Schema::create('members', function (Blueprint $table): void {
                $table->increments('m_id');
                $table->string('last_name', 32);
                $table->string('first_name', 32);
                $table->unsignedInteger('rank_id')->nullable();
                $table->boolean('ara')->default(true);
                $table->boolean('active')->default(true);
                $table->decimal('balance', 5, 2)->default(0);
                $table->unique(['last_name', 'first_name']);
                $table->foreign('rank_id')->references('rank_id')->on('rank')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('item')) {
            Schema::create('item', function (Blueprint $table): void {
                $table->increments('prod_id');
                $table->string('name', 32)->unique();
                $table->unsignedInteger('category');
                $table->boolean('active')->default(true);
                $table->decimal('price', 5, 2);
                $table->integer('stock')->default(0);
                $table->boolean('stocktaken')->default(true);
                $table->foreign('category')->references('cat_id')->on('category')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('event_types')) {
            Schema::create('event_types', function (Blueprint $table): void {
                $table->integer('event_type')->primary();
                $table->string('event_description', 64);
            });
        }

        if (! Schema::hasTable('journal')) {
            Schema::create('journal', function (Blueprint $table): void {
                $table->increments('event_id');
                $table->timestamp('timestamp')->useCurrent();
                $table->integer('event_type');
                $table->integer('member_id')->nullable();
                $table->integer('product_id')->nullable();
                $table->string('comment', 128)->nullable();
                $table->index(['event_type', 'timestamp']);
                $table->index(['member_id', 'timestamp']);
            });
        }

        if (! Schema::hasTable('purchase')) {
            Schema::create('purchase', function (Blueprint $table): void {
                $table->unsignedInteger('prod_id');
                $table->unsignedInteger('m_id');
                $table->timestamp('dtg')->useCurrent();
                $table->primary(['prod_id', 'm_id', 'dtg']);
                $table->foreign('prod_id')->references('prod_id')->on('item')->cascadeOnDelete();
                $table->foreign('m_id')->references('m_id')->on('members')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('payment')) {
            Schema::create('payment', function (Blueprint $table): void {
                $table->unsignedInteger('m_id');
                $table->timestamp('dtg')->useCurrent();
                $table->decimal('amount', 5, 2);
                $table->string('method', 10)->nullable();
                $table->primary(['m_id', 'dtg']);
                $table->foreign('m_id')->references('m_id')->on('members')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('restock')) {
            Schema::create('restock', function (Blueprint $table): void {
                $table->unsignedInteger('prod_id');
                $table->decimal('price', 5, 2);
                $table->integer('qty');
                $table->timestamp('dtg')->useCurrent();
                $table->primary(['prod_id', 'dtg']);
                $table->foreign('prod_id')->references('prod_id')->on('item')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table): void {
                $table->string('title', 32)->primary();
                $table->decimal('value', 5, 2);
            });
        }

        if (! Schema::hasTable('unit_name')) {
            Schema::create('unit_name', function (Blueprint $table): void {
                $table->string('name', 32);
            });
        }
    }

    public function down(): void
    {
        // This migration is intentionally non-destructive for existing installations.
    }
};
