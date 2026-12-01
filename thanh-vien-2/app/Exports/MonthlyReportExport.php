<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Báo cáo gồm 3 sheet: Tổng quan, Thống kê theo danh mục, Chi tiết giao dịch. */
class MonthlyReportExport implements WithMultipleSheets
{
    use Exportable;

    public function __construct(private int $userId, private array $filters = []) {}

    public function sheets(): array
    {
        $rows = TransactionsExport::baseQuery($this->userId, $this->filters);

        $income  = (float) (clone $rows)->where('transactions.type', 'income')->sum('transactions.amount');
        $expense = (float) (clone $rows)->where('transactions.type', 'expense')->sum('transactions.amount');

        $byCategory = (clone $rows)
            ->groupBy('categories.name', 'transactions.type')
            ->orderBy('transactions.type')
            ->orderByDesc(DB::raw('SUM(transactions.amount)'))
            ->get(['categories.name', 'transactions.type', DB::raw('SUM(transactions.amount) AS total'), DB::raw('COUNT(*) AS cnt')])
            ->map(fn ($r) => [$r->name, $r->type === 'income' ? 'Thu' : 'Chi', (float) $r->total, (int) $r->cnt])
            ->all();

        return [
            new ArraySheet('Tổng quan', ['Chỉ tiêu', 'Giá trị'], [
                ['Từ ngày', $this->filters['from'] ?? 'Tất cả'],
                ['Đến ngày', $this->filters['to'] ?? 'Tất cả'],
                ['Tổng thu nhập', $income],
                ['Tổng chi tiêu', $expense],
                ['Số dư ròng', $income - $expense],
            ]),
            new ArraySheet('Theo danh mục', ['Danh mục', 'Loại', 'Tổng tiền', 'Số giao dịch'], $byCategory),
            new TransactionsSheet($this->userId, $this->filters),
        ];
    }
}

class ArraySheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(private string $title, private array $headings, private array $data) {}

    public function array(): array    { return $this->data; }
    public function headings(): array { return $this->headings; }
    public function title(): string   { return $this->title; }
}

class TransactionsSheet extends TransactionsExport implements WithTitle
{
    public function title(): string { return 'Chi tiết giao dịch'; }
}
