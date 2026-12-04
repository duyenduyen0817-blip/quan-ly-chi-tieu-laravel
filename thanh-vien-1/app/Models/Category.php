
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'type',
        'icon',
        'color',
    ];

    // Danh muc thuoc ve nguoi dung
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Cac giao dich thu chi thuoc danh muc nay
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
