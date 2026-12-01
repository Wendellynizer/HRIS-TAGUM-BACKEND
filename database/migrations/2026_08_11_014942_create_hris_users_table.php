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
        Schema::create('tblHrisUser', function (Blueprint $table) {
            $table->id();
            $table->string('control_no')->unique();
            $table->string('firstname');
            $table->string('lastname');
            $table->string('username')->unique();
            $table->string('password');
            $table->string('role')->default(UserType::Admin->value);
            $table->string('status')->default(UserStatus::Active->value);
            $table->string('profile_pic')->nullable();
            $table->string('user_position')->nullable();
            $table->timestamp('last_login_at')->nullable();
            // $table->boolean('must_change_password')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        // Schema::create('password_reset_tokens', function (Blueprint $table) {
        //     $table->string('email')->primary();
        //     $table->string('token');
        //     $table->timestamp('created_at')->nullable();
        // });

        Schema::create('hris_sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tblHrisUser');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('hris_sessions');
    }
};
