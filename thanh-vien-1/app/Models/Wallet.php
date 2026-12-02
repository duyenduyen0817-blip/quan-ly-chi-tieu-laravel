
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'type',
        'balance',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    // Vi thuoc ve nguoi dung
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Cac giao dich xuat phat tu vi nay
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Cac giao dich chuyen tien vao vi nay
    public function receivedTransfers(): HasMany
    {
        return $this->hasMany(
            Transaction::class,
            'to_wallet_id'
        );
    }
}
