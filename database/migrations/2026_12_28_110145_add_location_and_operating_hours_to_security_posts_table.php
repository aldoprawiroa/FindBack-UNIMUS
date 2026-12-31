<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security_posts', function (Blueprint $table) {
            $table->string('location', 255)->nullable();
            $table->string('operating_hours', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('security_posts', function (Blueprint $table) {
            $table->dropColumn(['location', 'operating_hours']);
        });
    }
};
