<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identity_number', 50)
                ->nullable()
                ->unique()
                ->after('email');
            $table->string('study_program', 120)
                ->nullable()
                ->after('identity_number');
            $table->string('phone', 30)
                ->nullable()
                ->after('study_program');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['identity_number']);
            $table->dropColumn([
                'identity_number',
                'study_program',
                'phone',
            ]);
        });
    }
};
