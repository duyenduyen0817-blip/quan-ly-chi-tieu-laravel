<x-app-layout>
    @php
        $draftData = is_array($draft ?? null) ? $draft : [];
        $defaultType = old('type', $draftData['type'] ?? 'expense');
        $defaultAmount = old('amount', $draftData['amount'] ?? '');
        $defaultDate = old('transaction_date', $draftData['transaction_date'] ?? now('Asia/Ho_Chi_Minh')->toDateString());
        $defaultNote = old('note', $draftData['note'] ?? '');
        $defaultWalletId = old('wallet_id', '');
        $defaultCategoryId = old('category_id', '');
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="h-11 w-11 rounded-xl bg-gradient-to-br from-orange-500 via-rose-500 to-indigo-600 text-white flex items-center justify-center shadow-md">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-extrabold text-xl text-gray-900 leading-tight">
                        Thêm giao dịch
                    </h2>
                    <p class="text-sm text-gray-500">
                        Ghi nhận khoản thu hoặc chi, cập nhật nhanh từ dữ liệu quét hóa đơn OCR
                    </p>
                </div>
            </div>

            <a href="{{ route('receipts.scan') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition">
                <span>← Quét hóa đơn OCR</span>
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (!empty($draftData))
                <div class="rounded-2xl bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200 px-5 py-3.5 text-sm text-amber-900 flex items-center justify-between gap-3 shadow-sm">
                    <span>✨ Đã điền sẵn dữ liệu nháp từ hóa đơn OCR. Kiểm tra lại trước khi lưu.</span>
                </div>
            @endif

            @if (session('status'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm font-medium text-emerald-800 shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm text-rose-800 shadow-sm">
                    <div class="font-bold mb-1">Vui lòng kiểm tra lại thông tin:</div>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-md overflow-hidden">
                <div class="h-2 bg-gradient-to-r from-orange-500 via-rose-500 to-indigo-600"></div>

                <form action="{{ route('transactions.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label for="type" class="block text-sm font-bold text-gray-700 mb-2">
                                Loại giao dịch
                            </label>
                            <select id="type" name="type" required
                                    class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                                <option value="expense" @selected($defaultType === 'expense')>Chi tiêu (expense)</option>
                                <option value="income" @selected($defaultType === 'income')>Thu nhập (income)</option>
                            </select>
                        </div>

                        <div>
                            <label for="amount" class="block text-sm font-bold text-gray-700 mb-2">
                                Số tiền (VNĐ)
                            </label>
                            <input id="amount" name="amount" type="number" step="any" min="1"
                                   value="{{ $defaultAmount }}" placeholder="Ví dụ: 125000" required
                                   class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm font-semibold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label for="transaction_date" class="block text-sm font-bold text-gray-700 mb-2">
                                Ngày giao dịch
                            </label>
                            <input id="transaction_date" name="transaction_date" type="date"
                                   value="{{ $defaultDate }}" required
                                   class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                        </div>

                        <div>
                            <label for="note" class="block text-sm font-bold text-gray-700 mb-2">
                                Ghi chú
                            </label>
                            <input id="note" name="note" type="text"
                                   value="{{ $defaultNote }}" placeholder="Nhập nội dung thu/chi..."
                                   class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-2 border-t border-gray-100">
                        <div>
                            <label for="wallet_id" class="block text-sm font-bold text-gray-700 mb-2">
                                Ví (wallet_id)
                            </label>
                            @if (!empty($wallets))
                                <select id="wallet_id" name="wallet_id"
                                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                                    <option value="">-- Chọn ví --</option>
                                    @foreach ($wallets as $wallet)
                                        <option value="{{ $wallet->id }}" @selected((string) $defaultWalletId === (string) $wallet->id)>
                                            {{ $wallet->name }} (#{{ $wallet->id }})
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input id="wallet_id" name="wallet_id" type="number" min="1"
                                       value="{{ $defaultWalletId }}" placeholder="Nhập ID ví"
                                       class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                            @endif
                        </div>

                        <div>
                            <label for="category_id" class="block text-sm font-bold text-gray-700 mb-2">
                                Danh mục (category_id)
                            </label>
                            @if (!empty($categories))
                                <select id="category_id" name="category_id"
                                        class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                                    <option value="">-- Chọn danh mục --</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) $defaultCategoryId === (string) $category->id)>
                                            {{ $category->name }} (#{{ $category->id }})
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input id="category_id" name="category_id" type="number" min="1"
                                       value="{{ $defaultCategoryId }}" placeholder="Nhập ID danh mục"
                                       class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                            @endif
                        </div>
                    </div>

                    <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-gray-100">
                        <a href="{{ route('receipts.scan') }}"
                           class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-sm font-semibold transition">
                            Quét lại
                        </a>

                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-sm font-bold shadow-md transition cursor-pointer">
                            Lưu giao dịch
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
