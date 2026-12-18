<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="h-11 w-11 rounded-xl bg-gradient-to-br from-orange-500 via-rose-500 to-indigo-600 text-white flex items-center justify-center shadow-md">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-extrabold text-xl text-gray-900 leading-tight">
                        Lịch sử giao dịch
                    </h2>
                    <p class="text-sm text-gray-500">
                        Theo dõi toàn bộ khoản thu, chi và chuyển tiền theo thời gian
                    </p>
                </div>
            </div>

            <a href="{{ route('transactions.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-orange-500 via-rose-500 to-indigo-600 hover:opacity-95 shadow-md transition">
                + Thêm giao dịch
            </a>
        </div>
    </x-slot>

    <div class="py-8 min-h-screen bg-gradient-to-br from-amber-50/70 via-orange-50/40 to-rose-50/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success') || session('status'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm font-medium text-emerald-800 shadow-sm">
                    {{ session('success') ?? session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm font-medium text-rose-800 shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm text-rose-800 shadow-sm">
                    <div class="font-bold mb-1">Vui lòng kiểm tra lại:</div>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white rounded-2xl border border-orange-100 shadow-md overflow-hidden">
                <div class="h-1.5 bg-gradient-to-r from-orange-500 via-rose-500 to-indigo-600"></div>

                <div class="p-6">
                    <div class="flex items-center justify-between gap-4 mb-4">
                        <h3 class="text-lg font-extrabold text-gray-900">Danh sách giao dịch</h3>
                        <span class="text-xs font-semibold px-3 py-1 rounded-full bg-orange-50 text-orange-700 border border-orange-200">
                            {{ $transactions->count() }} giao dịch
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 bg-amber-50/50 text-xs uppercase tracking-wider text-gray-600">
                                    <th class="py-3 px-4 rounded-tl-xl">Ngày</th>
                                    <th class="py-3 px-4">Loại</th>
                                    <th class="py-3 px-4">Ví</th>
                                    <th class="py-3 px-4">Số tiền</th>
                                    <th class="py-3 px-4 rounded-tr-xl">Ghi chú</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 text-sm">
                                @forelse ($transactions as $transaction)
                                    <tr class="hover:bg-orange-50/30 transition">
                                        <td class="py-3.5 px-4 text-gray-700 whitespace-nowrap">
                                            {{ $transaction->transaction_date->format('d/m/Y') }}
                                        </td>

                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            @if ($transaction->type === 'income')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    Thu nhập
                                                </span>
                                            @elseif ($transaction->type === 'expense')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                    Chi tiêu
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                    Chuyển tiền
                                                </span>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 text-gray-800 whitespace-nowrap">
                                            {{ $transaction->wallet->name ?? 'Không có' }}
                                            @if ($transaction->toWallet)
                                                <span class="text-gray-400 mx-1">→</span>
                                                {{ $transaction->toWallet->name }}
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 font-bold whitespace-nowrap {{ $transaction->type === 'income' ? 'text-emerald-600' : ($transaction->type === 'expense' ? 'text-rose-600' : 'text-amber-600') }}">
                                            {{ $transaction->type === 'income' ? '+' : ($transaction->type === 'expense' ? '-' : '') }}{{ number_format($transaction->amount, 0, ',', '.') }} VND
                                        </td>

                                        <td class="py-3.5 px-4 text-gray-600">
                                            {{ $transaction->note ?: '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 px-4 text-center text-gray-500">
                                            Chưa có giao dịch nào.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
