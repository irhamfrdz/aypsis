<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coa_transactions', function (Blueprint $table) {
            $table->foreignId('paired_transaction_id')->nullable()->unique()
                ->constrained('coa_transactions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('coa_transactions', function (Blueprint $table) {
            $table->dropForeign(['paired_transaction_id']);
            $table->dropUnique(['paired_transaction_id']);
            $table->dropColumn('paired_transaction_id');
        });
    }
};
