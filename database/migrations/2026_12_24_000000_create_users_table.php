<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            // Empty until the user sets it, and for those who only use Google
            $table->string('password')->nullable();
            $table->timestamps();
        });

        // The website's role only reads, except for the password that a user sets
        DB::connection($this->getConnection())->statement('GRANT SELECT, UPDATE ("password", "updated_at") ON users TO api');
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
