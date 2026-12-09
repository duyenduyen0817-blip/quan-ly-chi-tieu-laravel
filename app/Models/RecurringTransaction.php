<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class RecurringTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'note',
        'wallet_id',
        'category_id',
        'frequency',
        'start_date',
        'next_run_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'start_date'    => 'date',
        'next_run_date' => 'date',
        'end_date'      => 'date',
        'is_active'     => 'boolean',
    ];

    public const FREQUENCIES = [
        'daily'   => 'Hằng ngày',
        'weekly'  => 'Hằng tuần',
        'monthly' => 'Hằng tháng',
    ];

    public function nextDate(Carbon $date): Carbon
    {
        $date = $date->copy();

        return match ($this->frequency) {
            'daily'  => $date->addDay(),
            'weekly' => $date->addWeek(),
            default  => $date->addMonthNoOverflow(),
        };
    }

    /**
     * Tạo các giao dịch đã đến hạn. Trả về số giao dịch vừa tạo.
     */
    public static function runDue(?int $userId = null): int
    {
        if (! Schema::hasTable('recurring_transactions')) {
            return 0;
        }

        $today = now('Asia/Ho_Chi_Minh')->startOfDay();

        $query = static::where('is_active', true)
            ->whereDate('next_run_date', '<=', $today->toDateString());

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $created = 0;

        foreach ($query->get() as $item) {
            $guard = 0;

            while ($item->next_run_date->lte($today) && $guard++ < 366) {
                if ($item->end_date && $item->next_run_date->gt($item->end_date)) {
                    break;
                }

                $payload = [
                    'user_id'          => $item->user_id,
                    'type'             => $item->type,
                    'amount'           => (int) $item->amount,
                    'transaction_date' => $item->next_run_date->toDateString(),
                    'note'             => $item->note,
                ];

                if ($item->wallet_id && Schema::hasColumn('transactions', 'wallet_id')) {
                    $payload['wallet_id'] = $item->wallet_id;
                }
                if ($item->category_id && Schema::hasColumn('transactions', 'category_id')) {
                    $payload['category_id'] = $item->category_id;
                }

                Transaction::create($payload);
                $created++;

                $item->next_run_date = $item->nextDate($item->next_run_date);
            }

            if ($item->end_date && $item->next_run_date->gt($item->end_date)) {
                $item->is_active = false;
            }

            $item->save();
        }

        return $created;
    }
}
