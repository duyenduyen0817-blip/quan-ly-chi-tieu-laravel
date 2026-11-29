<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringTransactionController extends Controller
{
    public function index()
    {
        $items = RecurringTransaction::with(['category', 'wallet'])
            ->where('user_id', auth()->id())
            ->orderByDesc('is_active')->orderBy('next_run_date')
            ->get();

        return view('recurring.index', compact('items'));
    }

    public function create()
    {
        return view('recurring.form', $this->formData(new RecurringTransaction([
            'start_date' => today(), 'type' => 'expense', 'frequency' => 'monthly',
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        RecurringTransaction::create($data + [
            'user_id'       => auth()->id(),
            'next_run_date' => $data['start_date'],
            'is_active'     => true,
        ]);

        return redirect()->route('recurring.index')->with('success', 'Đã thêm giao dịch định kỳ.');
    }

    public function edit(RecurringTransaction $recurring)
    {
        $this->authorizeOwner($recurring);
        return view('recurring.form', $this->formData($recurring));
    }

    public function update(Request $request, RecurringTransaction $recurring)
    {
        $this->authorizeOwner($recurring);
        $data = $this->validated($request);

        // chưa chạy lần nào thì dời luôn ngày chạy kế tiếp theo ngày bắt đầu mới
        if (! $recurring->last_run_date) {
            $data['next_run_date'] = $data['start_date'];
        }
        $recurring->update($data);

        return redirect()->route('recurring.index')->with('success', 'Đã cập nhật.');
    }

    public function toggle(RecurringTransaction $recurring)
    {
        $this->authorizeOwner($recurring);
        $recurring->update(['is_active' => ! $recurring->is_active]);

        return back()->with('success', $recurring->is_active ? 'Đã kích hoạt lại.' : 'Đã tạm dừng.');
    }

    public function destroy(RecurringTransaction $recurring)
    {
        $this->authorizeOwner($recurring);
        $recurring->delete(); // các giao dịch đã sinh ra vẫn được giữ nguyên

        return back()->with('success', 'Đã xóa lịch định kỳ.');
    }

    private function validated(Request $request): array
    {
        $userId = auth()->id();
        $owned  = fn ($table) => Rule::exists($table, 'id')->where('user_id', $userId);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'type'        => ['required', Rule::in(['income', 'expense'])],
            'amount'      => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'category_id' => ['required', $owned('categories')],
            'wallet_id'   => ['required', $owned('wallets')],
            'frequency'   => ['required', Rule::in(array_keys(RecurringTransaction::FREQUENCIES))],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        // danh mục phải cùng loại với giao dịch
        $ok = Category::where('user_id', $userId)->where('id', $data['category_id'])->where('type', $data['type'])->exists();
        abort_unless($ok, 422, 'Danh mục không khớp với loại giao dịch.');

        return $data;
    }

    private function formData(RecurringTransaction $item): array
    {
        return [
            'item'       => $item,
            'categories' => Category::where('user_id', auth()->id())->orderBy('name')->get(),
            'wallets'    => Wallet::where('user_id', auth()->id())->orderBy('name')->get(),
        ];
    }

    private function authorizeOwner(RecurringTransaction $r): void
    {
        abort_unless($r->user_id === auth()->id(), 403);
    }
}
