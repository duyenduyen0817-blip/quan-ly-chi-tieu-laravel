<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Budget extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'month',
        'amount',
    ];

    /**
     * Tiến độ chi tiêu của các ngân sách trong một tháng (YYYY-MM).
     */
    public static function progress(int $userId, string $month): array
    {
        if (! Schema::hasTable('budgets')) {
            return [];
        }

        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth()->toDateString();
        $end   = Carbon::createFromFormat('Y-m-d', $month . '-01')->endOfMonth()->toDateString();

        $budgets = static::where('user_id', $userId)->where('month', $month)->orderBy('category_id')->get();

        $names = [];
        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'name')) {
            $names = DB::table('categories')
                ->whereIn('id', $budgets->pluck('category_id')->filter()->all())
                ->pluck('name', 'id')
                ->all();
        }

        $items = [];
        foreach ($budgets as $b) {
            $query = Transaction::where('user_id', $userId)
                ->where('type', 'expense')
                ->whereBetween('transaction_date', [$start, $end]);

            if ($b->category_id) {
                $query->where('category_id', $b->category_id);
            }

            $spent   = (float) $query->sum('amount');
            $amount  = (float) $b->amount;
            $percent = $amount > 0 ? (int) round($spent / $amount * 100) : 0;

            $items[] = [
                'id'        => $b->id,
                'label'     => $b->category_id
                    ? ($names[$b->category_id] ?? 'Danh mục #' . $b->category_id)
                    : 'Tổng chi tiêu cả tháng',
                'amount'    => $amount,
                'spent'     => $spent,
                'remaining' => $amount - $spent,
                'percent'   => $percent,
                'status'    => $percent >= 100 ? 'over' : ($percent >= 80 ? 'warn' : 'ok'),
            ];
        }

        return $items;
    }
}
