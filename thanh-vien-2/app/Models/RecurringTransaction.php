<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class RecurringTransaction extends Model
{
    public const FREQUENCIES = [
        'daily'   => 'Hàng ngày',
        'weekly'  => 'Hàng tuần',
        'monthly' => 'Hàng tháng',
        'yearly'  => 'Hàng năm',
    ];

    protected $fillable = [
        'user_id', 'wallet_id', 'category_id', 'name', 'type', 'amount',
        'frequency', 'start_date', 'end_date', 'next_run_date', 'last_run_date', 'is_active',
    ];

    protected $casts = [
        'amount'        => 'decimal:2',
        'start_date'    => 'date',
        'end_date'      => 'date',
        'next_run_date' => 'date',
        'last_run_date' => 'date',
        'is_active'     => 'boolean',
    ];

    public function user()     { return $this->belongsTo(User::class); }
    public function wallet()   { return $this->belongsTo(Wallet::class); }
    public function category() { return $this->belongsTo(Category::class); }

    /** Tính ngày thực hiện kế tiếp dựa trên chu kỳ. */
    public function computeNextDate(Carbon $from): Carbon
    {
        $from = $from->copy();

        return match ($this->frequency) {
            'daily'   => $from->addDay(),
            'weekly'  => $from->addWeek(),
            'monthly' => $from->addMonthNoOverflow(),
            'yearly'  => $from->addYearNoOverflow(),
        };
    }
}
