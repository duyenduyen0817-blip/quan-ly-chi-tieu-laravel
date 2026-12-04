<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Tạo giao dịch
            </h2>
            <a href="{{ url('/receipts/scan') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                Quét hóa đơn OCR
            </a>
        </div>
    </x-slot>

    @php
        $draftData = is_array($draft ?? null) ? $draft : [];
        $defaultType = old('type', $draftData['type'] ?? 'expense');
        $defaultAmount = old('amount', $draftData['amount'] ?? '');
        $defaultDate = old('transaction_date', $draftData['transaction_date'] ?? now('Asia/Ho_Chi_Minh')->toDateString());
        $defaultNote = old('note', $draftData['note'] ?? '');
        $defaultWalletId = old('wallet_id', '');
        $defaultCategoryId = old('category_id', '');
    @endphp

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-lg bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-700">
                    <p class="font-semibold mb-1">Vui lòng kiểm tra lại thông tin:</p>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('transactions.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-1">
                            Loại giao dịch
                        </label>
                        <select id="type" name="type" required
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option value="expense" @selected($defaultType === 'expense')>Chi tiêu (expense)</option>
                            <option value="income" @selected($defaultType === 'income')>Thu nhập (income)</option>
                        </select>
                    </div>

                    <div>
                        <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">
                            Số tiền
                        </label>
                        <input id="amount" name="amount" type="number" step="any" min="1"
                            value="{{ $defaultAmount }}" required
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <label for="transaction_date" class="block text-sm font-medium text-gray-700 mb-1">
                            Ngày giao dịch
                        </label>
                        <input id="transaction_date" name="transaction_date" type="date"
                            value="{{ $defaultDate }}" required
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <label for="note" class="block text-sm font-medium text-gray-700 mb-1">
                            Ghi chú
                        </label>
                        <input id="note" name="note" type="text"
                            value="{{ $defaultNote }}"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="wallet_id" class="block text-sm font-medium text-gray-700 mb-1">
                                Ví (wallet_id)
                            </label>
                            <input id="wallet_id" name="wallet_id" type="number" min="1"
                                value="{{ $defaultWalletId }}"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        </div>

                        <div>
                            <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1">
                                Danh mục (category_id)
                            </label>
                            
                            <input id="category_id" name="category_id" type="number" min="1"
                                value="{{ $defaultCategoryId }}"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-3">
                        <button type="submit"
                            class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                            Lưu giao dịch
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>