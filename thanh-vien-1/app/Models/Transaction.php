
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'wallet_id',
        'to_wallet_id',
        'category_id',
        'type',
        'amount',
        'transaction_date',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    // Giao dich thuoc ve nguoi dung
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Vi nguon
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    // Vi nhan tien khi chuyen khoan
    public function toWallet(): BelongsTo
    {
        return $this->belongsTo(
            Wallet::class,
            'to_wallet_id'
        );
    }

    // Danh muc thu chi
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
