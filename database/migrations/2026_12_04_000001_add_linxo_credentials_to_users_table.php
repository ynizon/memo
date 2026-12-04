<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('linxo_login')->nullable();
            // Encrypted with APP_KEY (cast "encrypted" in the User model)
            $table->text('linxo_password')->nullable();
            $table->text('linxo_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['linxo_login', 'linxo_password', 'linxo_error']);
        });
    }
};
