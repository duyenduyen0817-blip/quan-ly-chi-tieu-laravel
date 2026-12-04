
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();

            // Ma nguoi dung so huu vi
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Ten vi
            $table->string('name', 100);

            // Loai vi: tien mat, ngan hang, vi dien tu, khac
            $table->enum('type', [
                'cash',
                'bank',
                'e_wallet',
                'other'
            ]);

            // So du cua vi
            $table->decimal('balance', 15, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
