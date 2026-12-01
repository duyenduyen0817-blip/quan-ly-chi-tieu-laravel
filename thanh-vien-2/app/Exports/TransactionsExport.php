<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TransactionsExport implements FromQuery, WithHeadings, WithMapping
{
    use Exportable;

    public function __construct(protected int $userId, protected array $filters = []) {}

    /** Query dùng chung cho cả báo cáo (luôn giới hạn theo user_id, bỏ giao dịch chuyển tiền). */
    public static function baseQuery(int $userId, array $f)
    {
        return DB::table('transactions')
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->join('wallets', 'wallets.id', '=', 'transactions.wallet_id')
            ->where('transactions.user_id', $userId)
            ->whereIn('transactions.type', ['income', 'expense'])
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('transactions.transaction_date', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('transactions.transaction_date', '<=', $v))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('transactions.type', $v))
            ->when($f['category_id'] ?? null, fn ($q, $v) => $q->where('transactions.category_id', $v))
            ->when($f['wallet_id'] ?? null, fn ($q, $v) => $q->where('transactions.wallet_id', $v));
    }

    public function query()
    {
        return static::baseQuery($this->userId, $this->filters)
            ->select('transactions.id', 'transactions.transaction_date', 'transactions.type',
                     'categories.name as category', 'wallets.name as wallet',
                     'transactions.amount', 'transactions.note')
            ->orderByDesc('transactions.transaction_date')
            ->orderByDesc('transactions.id');
    }

    public function headings(): array
    {
        return ['Ngày', 'Loại', 'Danh mục', 'Ví', 'Số tiền', 'Ghi chú'];
    }

    public function map($row): array
    {
        return [
            date('d/m/Y', strtotime($row->transaction_date)),
            $row->type === 'income' ? 'Thu' : 'Chi',
            $row->category,
            $row->wallet,
            (float) $row->amount,
            $row->note,
        ];
    }
}
