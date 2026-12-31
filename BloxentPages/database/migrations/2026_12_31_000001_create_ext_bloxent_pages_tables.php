<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10)->default('page');
            $table->string('slug', 150);
            $table->string('language', 12)->default('');
            $table->string('title');
            $table->string('lead', 500)->nullable();
            $table->string('picture')->nullable();
            $table->string('topic', 120)->nullable();
            $table->json('blocks');
            $table->text('words')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_text', 300)->nullable();
            $table->boolean('hidden')->default(false);
            $table->string('for', 12)->default('all');
            $table->boolean('is_active')->default(false);
            $table->boolean('on_home')->default(false);
            $table->dateTime('published_at')->nullable();
            $table->integer('sort')->default(0);
            $table->unsignedInteger('yes')->default(0);
            $table->unsignedInteger('no')->default(0);
            $table->timestamps();
            $table->unique(['kind', 'slug', 'language']);
        });
        Schema::create('ext_bloxent_pages_links', function (Blueprint $table): void {
            $table->id();
            $table->string('place', 10)->default('top');
            $table->string('name', 120);
            $table->foreignId('page_id')->nullable()->constrained('ext_bloxent_pages')->cascadeOnDelete();
            $table->string('url', 500)->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('ext_bloxent_pages_links')->cascadeOnDelete();
            $table->string('icon', 60)->nullable();
            $table->string('language', 12)->default('');
            $table->string('for', 12)->default('all');
            $table->boolean('new_tab')->default(false);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_pages_detours', function (Blueprint $table): void {
            $table->id();
            $table->string('from', 190)->unique();
            $table->string('to', 500);
            $table->boolean('forever')->default(true);
            $table->unsignedInteger('used')->default(0);
            $table->dateTime('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_pages_detours');
        Schema::dropIfExists('ext_bloxent_pages_links');
        Schema::dropIfExists('ext_bloxent_pages');
    }
};
