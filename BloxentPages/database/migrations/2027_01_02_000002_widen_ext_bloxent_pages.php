<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ext_bloxent_pages', function (Blueprint $table): void {
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->boolean('talk')->default(true);
        });
        // What stands in search engines and in shared links, for any address of the shop.
        Schema::create('ext_bloxent_pages_heads', function (Blueprint $table): void {
            $table->id();
            $table->string('path', 190);
            $table->string('language', 12)->default('');
            $table->string('title', 120)->nullable();
            $table->string('text', 300)->nullable();
            $table->string('picture')->nullable();
            $table->boolean('hidden')->default(false);
            $table->timestamps();
            $table->unique(['path', 'language']);
        });
        Schema::create('ext_bloxent_pages_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('ext_bloxent_pages')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->boolean('team')->default(false);
            $table->text('body');
            $table->string('state', 10)->default('wait');
            $table->timestamps();
            $table->index(['page_id', 'state']);
        });
        Schema::create('ext_bloxent_pages_shorts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('to', 500);
            $table->string('note', 120)->nullable();
            $table->string('password')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('most')->nullable();
            $table->unsignedInteger('used')->default(0);
            $table->dateTime('used_at')->nullable();
            $table->boolean('is_on')->default(true);
            $table->timestamps();
        });
        // Only how often, on which day and from which site. Nothing about people.
        Schema::create('ext_bloxent_pages_short_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('short_id')->constrained('ext_bloxent_pages_shorts')->cascadeOnDelete();
            $table->date('day');
            $table->string('source', 100)->default('');
            $table->unsignedInteger('used')->default(0);
            $table->unique(['short_id', 'day', 'source']);
        });
        Schema::create('ext_bloxent_pages_tours', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('path', 190)->default('dashboard');
            $table->string('language', 12)->default('');
            $table->string('for', 12)->default('customers');
            $table->json('steps');
            $table->boolean('is_on')->default(false);
            $table->unsignedInteger('done')->default(0);
            $table->unsignedInteger('left')->default(0);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_pages_toured', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_id')->constrained('ext_bloxent_pages_tours')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['tour_id', 'user_id']);
        });
        Schema::create('ext_bloxent_pages_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('ext_bloxent_pages')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('lead', 500)->nullable();
            $table->json('blocks');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['versions', 'toured', 'tours', 'short_days', 'shorts', 'comments', 'heads'] as $one) {
            Schema::dropIfExists("ext_bloxent_pages_$one");
        }
        if (Schema::hasColumn('ext_bloxent_pages', 'product_id')) {
            Schema::table('ext_bloxent_pages', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('product_id');
                $table->dropColumn('talk');
            });
        }
    }
};
