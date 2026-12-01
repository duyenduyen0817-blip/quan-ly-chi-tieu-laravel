<?php

namespace App\Http\Controllers;

use App\Exports\MonthlyReportExport;
use App\Exports\TransactionsExport;
use App\Models\Category;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function index()
    {
        return view('export.index', [
            'categories' => Category::where('user_id', auth()->id())->orderBy('name')->get(),
            'wallets'    => Wallet::where('user_id', auth()->id())->orderBy('name')->get(),
        ]);
    }

    public function transactions(Request $request)
    {
        $filters = $this->filters($request);
        $format  = $request->input('format') === 'csv' ? 'csv' : 'xlsx';

        return Excel::download(
            new TransactionsExport(auth()->id(), $filters),
            'giao-dich-' . now()->format('Ymd_His') . '.' . $format,
            $format === 'csv' ? ExcelWriter::CSV : ExcelWriter::XLSX
        );
    }

    public function report(Request $request)
    {
        return Excel::download(
            new MonthlyReportExport(auth()->id(), $this->filters($request)),
            'bao-cao-thu-chi-' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'from'        => ['nullable', 'date'],
            'to'          => ['nullable', 'date', 'after_or_equal:from'],
            'type'        => ['nullable', 'in:income,expense'],
            'category_id' => ['nullable', 'integer'],
            'wallet_id'   => ['nullable', 'integer'],
        ]);
    }
}
