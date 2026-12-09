<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Sổ thu chi của {{ Auth::user()->name }}</h2>
                <p class="text-sm text-gray-500">Theo dõi thu nhập, chi tiêu và báo cáo theo tháng</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard.export.xlsx', ['month' => $month->format('Y-m')]) }}"
                   class="inline-flex items-center rounded-full bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100 transition">
                    ⬇ Excel (.xlsx)
                </a>
                <a href="{{ route('dashboard.export', ['month' => $month->format('Y-m')]) }}"
                   class="hidden sm:inline-flex items-center rounded-full bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-200 transition">
                    CSV
                </a>
                <a href="{{ url('/receipts/scan') }}"
                   class="hidden sm:inline-flex items-center rounded-full bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                    📷 Quét hóa đơn
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $fmt = fn ($n) => number_format((float) $n, 0, ',', '.') . ' ₫';
        $balance = $totalIncome - $totalExpense;
    @endphp

    <div class="min-h-screen bg-gradient-to-br from-orange-50 via-white to-indigo-50 py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="mb-1 font-semibold">Vui lòng kiểm tra lại thông tin:</p>
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{-- Chọn tháng --}}
            <div class="flex items-center justify-between rounded-2xl bg-white p-3 shadow-sm ring-1 ring-gray-100">
                <a href="{{ route('dashboard', ['month' => $prevMonth, 'range' => $range]) }}"
                   class="rounded-xl px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100">← Tháng trước</a>
                <div class="text-center">
                    <p class="text-xs uppercase tracking-wide text-gray-400">Đang xem</p>
                    <p class="text-lg font-bold text-gray-800">Tháng {{ $month->format('m/Y') }}</p>
                </div>
                <a href="{{ route('dashboard', ['month' => $nextMonth, 'range' => $range]) }}"
                   class="rounded-xl px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100">Tháng sau →</a>
            </div>

            {{-- Thu / Chi / Chênh lệch --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 p-5 text-white shadow-lg">
                    <p class="text-sm opacity-90">Thu</p>
                    <p class="mt-2 text-2xl font-bold">{{ $fmt($totalIncome) }}</p>
                </div>
                <div class="rounded-2xl bg-gradient-to-br from-rose-400 to-rose-600 p-5 text-white shadow-lg">
                    <p class="text-sm opacity-90">Chi</p>
                    <p class="mt-2 text-2xl font-bold">{{ $fmt($totalExpense) }}</p>
                </div>
                <div class="rounded-2xl bg-gradient-to-br from-orange-400 to-orange-600 p-5 text-white shadow-lg">
                    <p class="text-sm opacity-90">Chênh lệch</p>
                    <p class="mt-2 text-2xl font-bold">{{ $balance >= 0 ? '+' : '-' }}{{ $fmt(abs($balance)) }}</p>
                </div>
            </div>

            {{-- Ngân sách tháng --}}
            <div class="rounded-2xl bg-white p-6 shadow-md ring-1 ring-gray-100">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-800">🎯 Ngân sách tháng {{ $month->format('m/Y') }}</h3>
                    <a href="{{ route('budgets.index', ['month' => $month->format('Y-m')]) }}"
                       class="text-sm font-semibold text-indigo-600 hover:text-indigo-500">Quản lý ngân sách →</a>
                </div>

                @forelse ($budgets as $b)
                    <div class="mb-4 last:mb-0">
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="font-semibold text-gray-700">{{ $b['label'] }}</span>
                            <span class="{{ $b['status'] === 'over' ? 'text-rose-600' : 'text-gray-500' }}">
                                {{ $fmt($b['spent']) }} / {{ $fmt($b['amount']) }} ({{ $b['percent'] }}%)
                            </span>
                        </div>
                        <div class="h-3 w-full overflow-hidden rounded-full bg-gray-100">
                            <div class="h-3 rounded-full {{ $b['status'] === 'over' ? 'bg-rose-500' : ($b['status'] === 'warn' ? 'bg-orange-400' : 'bg-emerald-500') }}"
                                 style="width: {{ min(100, $b['percent']) }}%"></div>
                        </div>
                        @if ($b['status'] === 'over')
                            <p class="mt-1 text-xs font-semibold text-rose-600">⚠ Đã vượt ngân sách {{ $fmt(abs($b['remaining'])) }}</p>
                        @elseif ($b['status'] === 'warn')
                            <p class="mt-1 text-xs font-semibold text-orange-500">Sắp hết ngân sách, còn {{ $fmt($b['remaining']) }}</p>
                        @endif
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-gray-400">Chưa đặt ngân sách cho tháng này.</p>
                @endforelse
            </div>

            {{-- Báo cáo --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                <div class="rounded-2xl bg-white p-6 shadow-md ring-1 ring-gray-100 lg:col-span-3">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-gray-800">📊 Báo cáo Thu - Chi</h3>
                        <div class="flex gap-1 rounded-lg bg-gray-100 p-1 text-xs font-semibold">
                            @foreach ([6, 12] as $r)
                                <a href="{{ route('dashboard', ['month' => $month->format('Y-m'), 'range' => $r]) }}"
                                   class="rounded-md px-3 py-1 {{ $range === $r ? 'bg-white text-indigo-600 shadow' : 'text-gray-500' }}">
                                    {{ $r }} tháng
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <div class="h-72"><canvas id="trendChart"></canvas></div>
                </div>

                <div class="rounded-2xl bg-white p-6 shadow-md ring-1 ring-gray-100 lg:col-span-2">
                    <h3 class="mb-4 text-lg font-bold text-gray-800">🧩 Chi tiêu theo danh mục</h3>
                    @if (count($categoryData))
                        <div class="h-56"><canvas id="categoryChart"></canvas></div>
                    @else
                        <div class="py-12 text-center text-sm text-gray-400">Tháng này chưa có khoản chi nào.</div>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">

                {{-- FORM NHẬP (giữ nguyên route và tên trường của bạn) --}}
                <div class="lg:col-span-2">
                    <div class="rounded-2xl bg-white p-6 shadow-md ring-1 ring-gray-100">
                        <h3 class="mb-4 text-lg font-bold text-gray-800">➕ Thêm giao dịch mới</h3>

                        <form action="{{ route('transactions.store') }}" method="POST" class="space-y-4">
                            @csrf
                            <input type="hidden" name="redirect_to" value="dashboard">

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
                                <input id="amount" name="amount" type="number" step="1" min="1" required value="{{ old('amount') }}" placeholder="VD: 50000"
                                       class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="transaction_date" class="mb-1 block text-sm font-medium text-gray-700">Ngày giao dịch</label>
                                <input id="transaction_date" name="transaction_date" type="date" required
                                       value="{{ old('transaction_date', now('Asia/Ho_Chi_Minh')->toDateString()) }}"
                                       class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="note" class="mb-1 block text-sm font-medium text-gray-700">Ghi chú</label>
                                <input id="note" name="note" type="text" value="{{ old('note') }}" placeholder="VD: Ăn trưa, đổ xăng..."
                                       class="w-full rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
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
                                Lưu giao dịch
                            </button>
                        </form>
                    </div>
                </div>

                {{-- DANH SÁCH GIAO DỊCH TRONG THÁNG --}}
                <div class="lg:col-span-3">
                    <div class="rounded-2xl bg-white p-6 shadow-md ring-1 ring-gray-100">
                        <h3 class="mb-4 text-lg font-bold text-gray-800">🧾 Giao dịch tháng {{ $month->format('m/Y') }}</h3>

                        @forelse ($transactions as $t)
                            <div class="flex items-center justify-between border-b border-gray-100 py-3 last:border-0">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full text-lg {{ $t->type === 'income' ? 'bg-emerald-100' : 'bg-rose-100' }}">
                                        {{ $t->type === 'income' ? '⬆️' : '⬇️' }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-800">{{ $t->note ?: 'Không có ghi chú' }}</p>
                                        <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($t->transaction_date)->format('d/m/Y') }}</p>
                                    </div>
                                </div>
                                <p class="text-sm font-bold {{ $t->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $t->type === 'income' ? '+' : '-' }}{{ $fmt($t->amount) }}
                                </p>
                            </div>
                        @empty
                            <div class="py-12 text-center text-gray-400">
                                <p class="text-4xl">📭</p>
                                <p class="mt-2 text-sm">Tháng này chưa có giao dịch. Hãy thêm giao dịch đầu tiên!</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const chartData = @json($chart);
        const categoryData = @json($categoryData);
        const vnd = (v) => new Intl.NumberFormat('vi-VN').format(v) + ' ₫';

        new Chart(document.getElementById('trendChart'), {
            type: 'bar',
            data: {
                labels: chartData.labels,
                datasets: [
                    { label: 'Thu', data: chartData.income, backgroundColor: '#10b981', borderRadius: 6 },
                    { label: 'Chi', data: chartData.expense, backgroundColor: '#f43f5e', borderRadius: 6 },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { tooltip: { callbacks: { label: (c) => c.dataset.label + ': ' + vnd(c.parsed.y) } } },
                scales: { y: { beginAtZero: true, ticks: { callback: (v) => new Intl.NumberFormat('vi-VN').format(v) } } },
            },
        });

        const catEl = document.getElementById('categoryChart');
        if (catEl && categoryData.length) {
            new Chart(catEl, {
                type: 'doughnut',
                data: {
                    labels: categoryData.map((c) => c.label),
                    datasets: [{
                        data: categoryData.map((c) => c.total),
                        backgroundColor: ['#f97316', '#6366f1', '#10b981', '#f43f5e', '#eab308', '#06b6d4', '#a855f7', '#84cc16'],
                    }],
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { callbacks: { label: (c) => c.label + ': ' + vnd(c.parsed) } },
                    },
                },
            });
        }
    </script>
</x-app-layout>
