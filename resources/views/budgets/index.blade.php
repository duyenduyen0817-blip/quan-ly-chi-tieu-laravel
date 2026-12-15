<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">🎯 Ngân sách</h2>
            <p class="text-sm text-gray-500">Đặt hạn mức chi tiêu theo tháng và theo dõi mức đã dùng</p>
        </div>
    </x-slot>

    @php
        $fmt = fn ($n) => number_format((float) $n, 0, ',', '.') . ' VND';

        // ===== Lấy danh mục Chi đang dùng (đọc thẳng bảng, có bắt lỗi) =====
        $categories = collect();
        $nameCol = 'name';
        try {
            $cols = \Illuminate\Support\Facades\Schema::getColumnListing('categories');
            $nameCol = collect(['name', 'title', 'ten', 'label'])->first(fn ($c) => in_array($c, $cols)) ?? 'name';

            $q = \Illuminate\Support\Facades\DB::table('categories');

            if (in_array('user_id', $cols)) {
                $q->where(function ($w) {
                    $w->where('user_id', auth()->id())->orWhereNull('user_id');
                });
            }

            $typeCol = collect(['type', 'kind'])->first(fn ($c) => in_array($c, $cols));
            if ($typeCol) {
                $refType = \Illuminate\Support\Facades\DB::table('categories')
                    ->where($nameCol, 'Ăn uống')->value($typeCol);
                if ($refType !== null) {
                    $q->where($typeCol, $refType);
                }
            }

            foreach (['is_active', 'active'] as $c) {
                if (in_array($c, $cols)) { $q->where($c, 1); break; }
            }

            foreach (['sort_order', 'position', 'order'] as $c) {
                if (in_array($c, $cols)) { $q->orderBy($c); break; }
            }

            $categories = $q->orderBy($nameCol)->get();
        } catch (\Throwable $e) {
            $categories = collect();
            \Illuminate\Support\Facades\Log::warning('Budget categories load failed: ' . $e->getMessage());
        }
    @endphp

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

            {{-- Chọn tháng --}}
            <div class="flex items-center justify-between rounded-2xl bg-white p-3 shadow-sm ring-1 ring-gray-100">
                <a href="{{ route('budgets.index', ['month' => $prevMonth]) }}"
                   class="rounded-xl px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100">← Tháng trước</a>
                <div class="text-center">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Đang xem</p>
                    <p class="text-lg font-bold text-gray-800">Tháng {{ $month->format('m/Y') }}</p>
                </div>
                <a href="{{ route('budgets.index', ['month' => $nextMonth]) }}"
                   class="rounded-xl px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100">Tháng sau →</a>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">

                {{-- Form đặt ngân sách --}}
                <div class="lg:col-span-2">
                    <div class="rounded-2xl bg-white p-6 shadow-md ring-1 ring-gray-100">
                        <h3 class="mb-4 text-lg font-bold text-gray-800">➕ Đặt ngân sách</h3>
                        <form id="budget-form" action="{{ route('budgets.store') }}" method="POST" class="space-y-4">
                            @csrf
                            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">

                            <div>
                                <label for="category_id" class="mb-1 block text-sm font-medium text-gray-700">Danh mục</label>
                                <select id="category_id" name="category_id"
                                        class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Tổng chi tiêu (tất cả danh mục)</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->{$nameCol} }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-400">Đặt lại cùng danh mục sẽ cập nhật số tiền cũ.</p>
                            </div>

                            <div>
                                <label for="amount" class="mb-1 block text-sm font-medium text-gray-700">Hạn mức (VND)</label>
                                <input id="amount" name="amount" type="text" inputmode="numeric" autocomplete="off" required
                                       value="{{ old('amount') }}"
                                       placeholder="Nhập số tiền, VD: 3000000"
                                       class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <button type="submit"
                                    class="w-full rounded-xl bg-gradient-to-r from-orange-500 to-rose-500 py-3 text-sm font-bold text-white shadow-lg transition hover:opacity-90">
                                Lưu ngân sách
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Danh sách --}}
                <div class="space-y-4 lg:col-span-3">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 p-4 text-white shadow-lg">
                            <p class="text-xs opacity-90">Tổng ngân sách</p>
                            <p class="mt-1 text-xl font-bold">{{ $fmt($totalBudget) }}</p>
                        </div>
                        <div class="rounded-2xl bg-gradient-to-br from-rose-400 to-rose-600 p-4 text-white shadow-lg">
                            <p class="text-xs opacity-90">Đã chi</p>
                            <p class="mt-1 text-xl font-bold">{{ $fmt($totalSpent) }}</p>
                        </div>
                    </div>

                    @forelse ($items as $b)
                        <div class="rounded-2xl bg-white p-5 shadow-md ring-1 ring-gray-100">
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-lg font-bold text-gray-800">{{ $b['label'] }}</p>
                                    <p class="text-sm text-gray-500">
                                        Đã chi {{ $fmt($b['spent']) }} / {{ $fmt($b['amount']) }}
                                    </p>
                                </div>
                                <form action="{{ route('budgets.destroy', $b['id']) }}" method="POST"
                                      onsubmit="return confirm('Xóa ngân sách này?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-100">Xóa</button>
                                </form>
                            </div>

                            <div class="mt-3 h-3 w-full overflow-hidden rounded-full bg-gray-100">
                                <div class="h-3 rounded-full {{ $b['status'] === 'over' ? 'bg-rose-500' : ($b['status'] === 'warn' ? 'bg-orange-400' : 'bg-emerald-500') }}"
                                     style="width: {{ min(100, $b['percent']) }}%"></div>
                            </div>

                            <div class="mt-2 flex items-center justify-between text-xs">
                                <span class="font-semibold text-gray-500">{{ $b['percent'] }}%</span>
                                @if ($b['status'] === 'over')
                                    <span class="font-semibold text-rose-600">⚠ Vượt {{ $fmt(abs($b['remaining'])) }}</span>
                                @elseif ($b['status'] === 'warn')
                                    <span class="font-semibold text-orange-500">Sắp hết, còn {{ $fmt($b['remaining']) }}</span>
                                @else
                                    <span class="font-semibold text-emerald-600">Còn {{ $fmt($b['remaining']) }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl bg-white py-16 text-center text-gray-400 shadow-md ring-1 ring-gray-100">
                            <p class="text-4xl">🎯</p>
                            <p class="mt-2 text-sm">Tháng này chưa có ngân sách. Hãy đặt ngân sách đầu tiên!</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var form = document.getElementById('budget-form');
            var amount = document.getElementById('amount');

            function format(v) {
                var digits = v.replace(/\D/g, '');
                return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
            }

            amount.value = format(amount.value);
            amount.addEventListener('input', function () {
                amount.value = format(amount.value);
            });

            // Bỏ dấu chấm trước khi gửi để server nhận số thuần
            form.addEventListener('submit', function () {
                amount.value = amount.value.replace(/\D/g, '');
            });
        })();
    </script>
</x-app-layout>