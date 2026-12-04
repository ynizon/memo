<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('category_parent')->nullable()->after('category');
        });

        // Amounts imported with a thousands separator ("-1 250.00") were stored as text
        DB::statement("UPDATE transactions SET amount = CAST(REPLACE(REPLACE(REPLACE(amount, ' ', ''), char(160), ''), char(8239), '') AS REAL)
            WHERE typeof(amount) = 'text'");
        DB::table('accounts')->update(['needrefresh' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('category_parent');
        });
    }
};
