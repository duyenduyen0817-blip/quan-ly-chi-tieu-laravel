<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">🔁 Giao dịch định kỳ</h2>
                <p class="text-sm text-gray-500">Khoản thu, chi lặp lại (tiền nhà, lương, internet...) được tự tạo khi đến hạn</p>
            </div>
            <form action="{{ route('recurring.run') }}" method="POST">
                @csrf
                <button class="rounded-full bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                    ▶ Chạy các khoản đến hạn
                </button>
            </form>
        </div>
    </x-slot>

    @php $fmt = fn ($n) => number_format((float) $n, 0, ',', '.') . ' ₫'; @endphp

    <div class="min-h-screen bg-gradient-to-br from-orange-50 via-white to-indigo-50 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">

                {{-- Form thêm --}}
                <div class="lg:col-span-2">
                    <div class="rounded-2xl bg-white p-6 shadow-md ring-1 ring-gray-100">
                        <h3 class="mb-4 text-lg font-bold text-gray-800">➕ Thêm giao dịch định kỳ</h3>

                        <form action="{{ route('recurring.store') }}" method="POST" class="space-y-4">
                            @csrf

                            <div class="grid grid-cols-2 gap-2 rounded-xl bg-gray-100 p-1">
                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="expense" class="peer sr-only" @checked(old('type', 'expense') === 'expense')>
                                    <div class="rounded-lg py-2 text-center text-sm font-semibold text-gray-600 transition peer-checked:bg-rose-500 peer-checked:text-white peer-checked:shadow">Chi tiêu</div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="income" class="peer sr-only" @checked(old('type') === 'income')>
                                    <div class="rounded-lg py-2 text-center text-sm font-semibold text-gray-600 transition peer-checked:bg-emerald-500 peer-checked:text-white peer-checked:shadow">Thu nhập</div>
                                </label>
                            </div>

                            <div>
                                <label for="amount" class="mb-1 block text-sm font-medium text-gray-700">Số tiền (₫)</label>
                                <input id="amount" name="amount" type="number" min="1" step="1" required value="{{ old('amount') }}" placeholder="VD: 2000000"
                                       class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="note" class="mb-1 block text-sm font-medium text-gray-700">Ghi chú</label>
                                <input id="note" name="note" type="text" value="{{ old('note') }}" placeholder="VD: Tiền trọ, Lương..."
                                       class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="frequency" class="mb-1 block text-sm font-medium text-gray-700">Lặp lại</label>
                                <select id="frequency" name="frequency" required
                                        class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($frequencies as $key => $label)
                                        <option value="{{ $key }}" @selected(old('frequency', 'monthly') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="start_date" class="mb-1 block text-sm font-medium text-gray-700">Bắt đầu</label>
                                    <input id="start_date" name="start_date" type="date" required
                                           value="{{ old('start_date', now('Asia/Ho_Chi_Minh')->toDateString()) }}"
                                           class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label for="end_date" class="mb-1 block text-sm font-medium text-gray-700">Kết thúc (tùy chọn)</label>
                                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}"
                                           class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="wallet_id" class="mb-1 block text-sm font-medium text-gray-700">Ví (ID)</label>
                                    <input id="wallet_id" name="wallet_id" type="number" min="1" value="{{ old('wallet_id') }}"
                                           class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label for="category_id" class="mb-1 block text-sm font-medium text-gray-700">Danh mục (ID)</label>
                                    <input id="category_id" name="category_id" type="number" min="1" value="{{ old('category_id') }}"
                                           class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                            </div>

                            <button type="submit"
                                    class="w-full rounded-xl bg-gradient-to-r from-orange-500 to-rose-500 py-3 text-sm font-bold text-white shadow-lg transition hover:opacity-90">
                                Lưu giao dịch định kỳ
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Danh sách --}}
                <div class="space-y-4 lg:col-span-3">
                    @forelse ($items as $r)
                        <div class="rounded-2xl bg-white p-5 shadow-md ring-1 ring-gray-100 {{ $r->is_active ? '' : 'opacity-60' }}">
                            <div class="flex items-start justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full text-lg {{ $r->type === 'income' ? 'bg-emerald-100' : 'bg-rose-100' }}">
                                        {{ $r->type === 'income' ? '⬆️' : '⬇️' }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-800">{{ $r->note ?: 'Không có ghi chú' }}</p>
                                        <p class="text-xs text-gray-500">{{ $frequencies[$r->frequency] ?? $r->frequency }}</p>
                                    </div>
                                </div>
                                <p class="text-base font-bold {{ $r->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $r->type === 'income' ? '+' : '-' }}{{ $fmt($r->amount) }}
                                </p>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-2 text-xs">
                                <div class="rounded-lg bg-gray-50 p-2"><p class="text-gray-400">Bắt đầu</p><p class="font-semibold text-gray-700">{{ $r->start_date->format('d/m/Y') }}</p></div>
                                <div class="rounded-lg bg-indigo-50 p-2"><p class="text-indigo-400">Lần tới</p><p class="font-semibold text-indigo-700">{{ $r->is_active ? $r->next_run_date->format('d/m/Y') : '—' }}</p></div>
                                <div class="rounded-lg bg-gray-50 p-2"><p class="text-gray-400">Kết thúc</p><p class="font-semibold text-gray-700">{{ $r->end_date ? $r->end_date->format('d/m/Y') : 'Không' }}</p></div>
                            </div>

                            <div class="mt-3 flex items-center justify-between">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $r->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $r->is_active ? 'Đang chạy' : 'Tạm dừng / Đã kết thúc' }}
                                </span>
                                <div class="flex gap-2">
                                    <form action="{{ route('recurring.toggle', $r->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-lg bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-600 hover:bg-indigo-100">
                                            {{ $r->is_active ? 'Tạm dừng' : 'Bật lại' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('recurring.destroy', $r->id) }}" method="POST"
                                          onsubmit="return confirm('Xóa giao dịch định kỳ này? Các giao dịch đã tạo vẫn được giữ lại.');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-100">Xóa</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl bg-white py-16 text-center text-gray-400 shadow-md ring-1 ring-gray-100">
                            <p class="text-4xl">🔁</p>
                            <p class="mt-2 text-sm">Chưa có giao dịch định kỳ nào.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
