<?php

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
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_proof_path')->nullable()->after('delivery_option');
            $table->string('payment_proof_status', 30)->nullable()->after('payment_proof_path');
            $table->string('payment_proof_notes', 255)->nullable()->after('payment_proof_status');
            $table->string('payment_proof_rejection_reason', 255)->nullable()->after('payment_proof_notes');
            $table->timestamp('payment_proof_uploaded_at')->nullable()->after('payment_proof_rejection_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'payment_proof_path',
                'payment_proof_status',
                'payment_proof_notes',
                'payment_proof_rejection_reason',
                'payment_proof_uploaded_at',
            ]);
        });
    }
};
