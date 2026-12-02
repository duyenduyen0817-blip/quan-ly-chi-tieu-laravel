
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();

            // Ma nguoi dung so huu danh muc
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Ten danh muc
            $table->string('name', 100);

            // Loai danh muc: thu nhap hoac chi tieu
            $table->enum('type', ['income', 'expense']);

            // Bieu tuong va mau sac
            $table->string('icon', 50)->nullable();
            $table->string('color', 50)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
