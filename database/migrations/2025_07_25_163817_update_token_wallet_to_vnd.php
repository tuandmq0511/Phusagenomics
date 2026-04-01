<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Chuyển đổi dữ liệu từ token sang VNĐ (nhân 1000)
        
        // Cập nhật bảng token_wallets
        DB::table('token_wallets')->update([
            'balance' => DB::raw('balance * 1000'),
            'total_deposited' => DB::raw('total_deposited * 1000'),
            'total_spent' => DB::raw('total_spent * 1000'),
            'total_bonus' => DB::raw('total_bonus * 1000')
        ]);

        // Cập nhật bảng token_transactions
        DB::table('token_transactions')->update([
            'amount' => DB::raw('amount * 1000'),
            'token_amount' => DB::raw('token_amount * 1000'),
            'balance_before' => DB::raw('balance_before * 1000'),
            'balance_after' => DB::raw('balance_after * 1000')
        ]);

        // Cập nhật bảng token_promotion_usage
        DB::table('token_promotion_usage')->update([
            'discount_amount' => DB::raw('discount_amount * 1000'),
            'bonus_tokens' => DB::raw('bonus_tokens * 1000')
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rollback: chuyển đổi từ VNĐ về token (chia 1000)
        
        // Cập nhật bảng token_wallets
        DB::table('token_wallets')->update([
            'balance' => DB::raw('balance / 1000'),
            'total_deposited' => DB::raw('total_deposited / 1000'),
            'total_spent' => DB::raw('total_spent / 1000'),
            'total_bonus' => DB::raw('total_bonus / 1000')
        ]);

        // Cập nhật bảng token_transactions
        DB::table('token_transactions')->update([
            'amount' => DB::raw('amount / 1000'),
            'token_amount' => DB::raw('token_amount / 1000'),
            'balance_before' => DB::raw('balance_before / 1000'),
            'balance_after' => DB::raw('balance_after / 1000')
        ]);

        // Cập nhật bảng token_promotion_usage
        DB::table('token_promotion_usage')->update([
            'discount_amount' => DB::raw('discount_amount / 1000'),
            'bonus_tokens' => DB::raw('bonus_tokens / 1000')
        ]);
    }
};
