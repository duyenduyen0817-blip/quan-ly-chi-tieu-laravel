<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Quét hóa đơn bằng OCR') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="p-4 rounded-lg bg-yellow-50 border border-yellow-300 text-yellow-900 text-sm">
                    {{ session('warning') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                    <ul class="list-disc ps-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $extracted = session('extracted', []);
                $notes = $extracted['notes'] ?? [];
                $draft = session('ocr_transaction_draft');
            @endphp

            @if (!empty($notes))
                <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                    <ul class="list-disc ps-5 space-y-1">
                        @foreach ($notes as $note)
                            <li>{{ $note }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (is_array($draft))
                <div class="p-4 rounded-lg bg-blue-50 border border-blue-200 text-blue-900 text-sm space-y-1">
                    <div class="font-semibold">Dữ liệu nháp giao dịch đã lưu trong session (`ocr_transaction_draft`):</div>
                    <div>Loại giao dịch (`type`): <strong>{{ $draft['type'] ?? 'expense' }}</strong></div>
                    <div>Số tiền (`amount`): <strong>{{ number_format((int) ($draft['amount'] ?? 0), 0, ',', '.') }}</strong></div>
                    <div>Ngày giao dịch (`transaction_date`): <strong>{{ $draft['transaction_date'] ?? '' }}</strong></div>
                    <div>Ghi chú (`note`): <strong>{{ $draft['note'] ?? '' }}</strong></div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Cột 1: Form tải ảnh & nút Quét hóa đơn -->
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900">1. Tải ảnh hóa đơn</h3>
                    <p class="text-sm text-gray-600 mt-1">
                        Hỗ trợ JPG, JPEG, PNG, WEBP — dung lượng tối đa 5MB.
                    </p>

                    <form action="{{ route('receipts.scan.process') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf

                        <div>
                            <label for="receipt" class="block text-sm font-medium text-gray-700 mb-1">
                                Chọn ảnh hóa đơn
                            </label>
                            <input
                                id="receipt"
                                name="receipt"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                required
                                class="block w-full text-sm text-gray-700 border border-gray-300 rounded-md p-2"
                            >
                        </div>

                        <div>
                            <button
                                type="submit"
                                style="background-color: #2563eb; color: #ffffff; padding: 10px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center;"
                            >
                                Quét hóa đơn
                            </button>
                        </div>
                    </form>

                    @if (session('image_url'))
                        <div class="mt-6">
                            <p class="text-sm font-medium text-gray-700 mb-2">Ảnh hóa đơn đã tải lên:</p>
                            <img src="{{ session('image_url') }}" alt="Ảnh hóa đơn" class="max-h-80 rounded-md border border-gray-200">
                        </div>
                    @endif
                </div>

                <!-- Cột 2: Form kiểm tra & chỉnh sửa -->
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-900">2. Kiểm tra & chỉnh sửa thông tin giao dịch</h3>
                    <p class="text-sm text-gray-600 mt-1">
                        Dữ liệu dưới đây được bóc tách tự động bằng Regex (hoặc bạn có thể nhập tay trực tiếp nếu OCR chưa chuẩn).
                    </p>

                    <form method="POST" action="{{ route('receipts.prepare-transaction') }}">
                        @csrf
                        <div class="mt-4 space-y-4">
                            <div>
                                <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">
                                    Tổng số tiền (VNĐ)
                                </label>
                                <input
                                    id="amount"
                                    name="amount"
                                    type="number"
                                    value="{{ old('amount', $extracted['amount'] ?? '') }}"
                                    placeholder="Ví dụ: 125000"
                                    class="block w-full border-gray-300 rounded-md shadow-sm"
                                >
                            </div>

                            <div>
                                <label for="transaction_date" class="block text-sm font-medium text-gray-700 mb-1">
                                    Ngày giao dịch
                                </label>
                                <input
                                    id="transaction_date"
                                    name="transaction_date"
                                    type="date"
                                    value="{{ old('transaction_date', $extracted['transaction_date'] ?? now('Asia/Ho_Chi_Minh')->toDateString()) }}"
                                    class="block w-full border-gray-300 rounded-md shadow-sm"
                                >
                            </div>

                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                                    Nội dung hóa đơn / Ghi chú
                                </label>
                                <input
                                    id="description"
                                    name="description"
                                    type="text"
                                    value="{{ old('description', $extracted['description'] ?? '') }}"
                                    placeholder="Nhập nội dung chi tiêu"
                                    class="block w-full border-gray-300 rounded-md shadow-sm"
                                >
                            </div>

                            <div class="pt-2">
                                <button
                                    type="submit"
                                    style="background-color: #4f46e5; color: #ffffff; padding: 10px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center;"
                                >
                                    Chuẩn bị dữ liệu giao dịch
                                </button>
                            </div>
                        </div>
                    </form>

                    @if (session('raw_text'))
                        <div class="mt-6">
                            <p class="text-sm font-medium text-gray-700 mb-1">Văn bản thô OCR đọc được:</p>
                            <textarea rows="6" readonly class="block w-full text-xs bg-gray-50 border-gray-300 rounded-md">{{ session('raw_text') }}</textarea>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>