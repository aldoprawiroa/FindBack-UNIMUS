<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_members', function (Blueprint $table) {
            $table->id();
            $table->string('identity_number', 50)->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('study_program', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('role', 30)->default(User::ROLE_MAHASISWA);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['role', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_members');
    }
};
