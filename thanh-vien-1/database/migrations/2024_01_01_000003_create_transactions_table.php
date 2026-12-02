
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            // Ma nguoi dung thuc hien giao dich
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Vi nguon
            $table->foreignId('wallet_id')
                  ->constrained('wallets')
                  ->cascadeOnDelete();

            // Vi nhan tien khi chuyen khoan
            $table->foreignId('to_wallet_id')
                  ->nullable()
                  ->constrained('wallets')
                  ->nullOnDelete();

            // Danh muc thu chi
            $table->foreignId('category_id')
                  ->nullable()
                  ->constrained('categories')
                  ->nullOnDelete();

            // Loai giao dich
            $table->enum('type', [
                'income',
                'expense',
                'transfer'
            ]);

            // So tien giao dich
            $table->decimal('amount', 15, 2);

            // Ngay giao dich
            $table->date('transaction_date');

            // Ghi chu
            $table->text('note')->nullable();

            $table->timestamps();

            // Ho tro tim kiem giao dich
            $table->index(['user_id', 'transaction_date']);
            $table->index(['wallet_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
