<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Quản lý giao dịch
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3 bg-red-100 text-red-700 rounded">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="bg-white p-6 shadow-sm rounded-lg">
                <h3 class="text-lg font-bold mb-4">Thêm giao dịch mới</h3>

                <form action="{{ route('transactions.store') }}"
                      method="POST"
                      class="space-y-4">
                    @csrf

                    <div>
                        <label class="block font-medium mb-1">Loại giao dịch</label>
                        <select name="type" id="type"
                                class="w-full border-gray-300 rounded-md"
                                required>
                            <option value="income">Thu nhập</option>
                            <option value="expense">Chi tiêu</option>
                            <option value="transfer">Chuyển tiền</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium mb-1">Ví gửi / Ví sử dụng</label>
                        <select name="wallet_id"
                                class="w-full border-gray-300 rounded-md"
                                required>
                            <option value="">-- Chọn ví --</option>
                            @foreach ($wallets as $wallet)
                                <option value="{{ $wallet->id }}">
                                    {{ $wallet->name }} -
                                    {{ number_format($wallet->balance, 0, ',', '.') }} đ
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="to-wallet-field" class="hidden">
                        <label class="block font-medium mb-1">Ví nhận tiền</label>
                        <select name="to_wallet_id"
                                class="w-full border-gray-300 rounded-md">
                            <option value="">-- Chọn ví nhận --</option>
                            @foreach ($wallets as $wallet)
                                <option value="{{ $wallet->id }}">
                                    {{ $wallet->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="category-field">
                        <label class="block font-medium mb-1">Danh mục</label>
                        <select name="category_id"
                                class="w-full border-gray-300 rounded-md">
                            <option value="">-- Chọn danh mục --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-medium mb-1">Số tiền (VNĐ)</label>
                        <input type="number" name="amount"
                               min="0.01" step="0.01"
                               class="w-full border-gray-300 rounded-md"
                               required>
                    </div>

                    <div>
                        <label class="block font-medium mb-1">Ngày giao dịch</label>
                        <input type="date" name="transaction_date"
                               value="{{ date('Y-m-d') }}"
                               class="w-full border-gray-300 rounded-md"
                               required>
                    </div>

                    <div>
                        <label class="block font-medium mb-1">Ghi chú</label>
                        <textarea name="note"
                                  class="w-full border-gray-300 rounded-md"></textarea>
                    </div>

                    <button type="submit"
                            style="background-color: #2563eb; color: white; padding: 10px 20px; border-radius: 6px; border: none; cursor: pointer; margin-top: 15px;"> Lưu giao dịch
                    </button>

   
                </form>
            </div>

            <div class="bg-white p-6 shadow-sm rounded-lg">
                <h3 class="text-lg font-bold mb-4">Lịch sử giao dịch</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b">
                                <th class="p-3">Ngày</th>
                                <th class="p-3">Loại</th>
                                <th class="p-3">Ví</th>
                                <th class="p-3">Danh mục</th>
                                <th class="p-3">Số tiền</th>
                                <th class="p-3">Ghi chú</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($transactions as $transaction)
                                <tr class="border-b">
                                    <td class="p-3">
                                        {{ $transaction->transaction_date->format('d/m/Y') }}
                                    </td>

                                    <td class="p-3">
                                        @if ($transaction->type === 'income')
                                            Thu nhập
                                        @elseif ($transaction->type === 'expense')
                                            Chi tiêu
                                        @else
                                            Chuyển tiền
                                        @endif
                                    </td>

                                    <td class="p-3">
                                        {{ $transaction->wallet->name ?? 'Không có' }}

                                        @if ($transaction->toWallet)
                                            → {{ $transaction->toWallet->name }}
                                        @endif
                                    </td>

                                    <td class="p-3">
                                        {{ $transaction->category->name ?? 'Không có' }}
                                    </td>

                                    <td class="p-3 font-semibold">
                                        {{ number_format($transaction->amount, 0, ',', '.') }} đ
                                    </td>

                                    <td class="p-3">
                                        {{ $transaction->note }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-4 text-center text-gray-500">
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

    <script>
        const typeSelect = document.getElementById('type');
        const toWalletField = document.getElementById('to-wallet-field');
        const categoryField = document.getElementById('category-field');

        function updateFields() {
            const isTransfer = typeSelect.value === 'transfer';

            toWalletField.classList.toggle('hidden', !isTransfer);
            categoryField.classList.toggle('hidden', isTransfer);
        }

        typeSelect.addEventListener('change', updateFields);
        updateFields();
    </script>
</x-app-layout>