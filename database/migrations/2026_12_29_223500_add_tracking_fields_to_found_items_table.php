<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('found_items', function (Blueprint $table) {
            $table->string('item_code', 32)
                ->nullable()
                ->unique()
                ->after('id');
            $table->string('found_location', 255)
                ->nullable()
                ->after('description');
            $table->foreignId('security_post_id')
                ->nullable()
                ->after('category_id')
                ->constrained('security_posts')
                ->nullOnDelete();
            $table->foreignId('reported_by')
                ->nullable()
                ->after('security_post_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('archive_reason')
                ->nullable()
                ->after('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('found_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reported_by');
            $table->dropConstrainedForeignId('security_post_id');
            $table->dropUnique(['item_code']);
            $table->dropColumn([
                'item_code',
                'found_location',
                'archive_reason',
            ]);
        });
    }
};
