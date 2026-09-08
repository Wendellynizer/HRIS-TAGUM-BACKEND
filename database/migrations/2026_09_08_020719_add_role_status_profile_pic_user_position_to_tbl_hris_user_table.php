<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tblHrisUser', function (Blueprint $table) {
            $table->string('username')->unique();
            $table->string('role')->default(UserType::Admin->value);
            $table->string('status')->default(UserStatus::Active->value);
            $table->string('profile_pic')->nullable();
            $table->string('user_position')->nullable();
            $table->timestamp('last_login_at')->nullable();

            $table->dropUnique(['email']);
            $table->dropColumn(['email', 'email_verified_at', 'designation']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tblHrisUser', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'role', 'status', 'profile_pic', 'user_position']);

            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('designation')->nullable();
        });
    }
};
