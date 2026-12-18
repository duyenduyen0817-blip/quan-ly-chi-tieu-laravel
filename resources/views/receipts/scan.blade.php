<x-app-layout>
    @php
        $extracted = session('extracted', []);
        $notes = is_array($extracted['notes'] ?? null) ? $extracted['notes'] : [];
        $draft = session('ocr_transaction_draft');
        $maxMb = round(((int) config('services.ocr.max_kb', 1024)) / 1024, 1);
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="h-11 w-11 rounded-xl bg-gradient-to-br from-blue-600 via-indigo-600 to-violet-600 text-white flex items-center justify-center shadow-md">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-extrabold text-xl text-gray-900 leading-tight">
                        Quét hóa đơn bằng OCR
                    </h2>
                    <p class="text-sm text-gray-500">
                        Tải ảnh hóa đơn, bóc tách tự động và lưu trực tiếp thành giao dịch
                    </p>
                </div>
            </div>

            <a href="{{ route('transactions.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition">
                <span>Danh sách giao dịch →</span>
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm font-medium text-emerald-800 shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-4 text-sm font-medium text-amber-900 shadow-sm">
                    {{ session('warning') }}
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

            @if (!empty($notes))
                <div class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-4 text-sm text-amber-900 shadow-sm">
                    <div class="font-bold mb-1">Lưu ý bóc tách OCR:</div>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($notes as $note)
                            <li>{{ $note }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (is_array($draft))
                <div class="rounded-2xl bg-gradient-to-r from-sky-50 to-indigo-50 border border-sky-200 px-5 py-4 text-sm text-sky-950 shadow-sm space-y-1">
                    <div class="font-bold text-sky-900">
                        Dữ liệu nháp giao dịch đã lưu trong session (ocr_transaction_draft):
                    </div>
                    <div>Loại giao dịch (type): <strong>{{ $draft['type'] ?? 'expense' }}</strong></div>
                    <div>Số tiền (amount): <strong class="text-rose-600">{{ number_format((int) ($draft['amount'] ?? 0), 0, ',', '.') }} đ</strong></div>
                    <div>Ngày giao dịch (transaction_date): <strong>{{ $draft['transaction_date'] ?? '' }}</strong></div>
                    <div>Ghi chú (note): <strong>{{ $draft['note'] ?? '' }}</strong></div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Bước 1: Tải ảnh hóa đơn -->
                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-md overflow-hidden flex flex-col">
                    <div class="h-2 bg-gradient-to-r from-blue-500 to-cyan-500"></div>
                    <div class="p-6 sm:p-7 flex-1">
                        <div class="flex items-center gap-2.5 mb-1">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-blue-100 text-blue-700 text-xs font-extrabold">
                                1
                            </span>
                            <h3 class="text-lg font-bold text-gray-900">Tải ảnh hóa đơn</h3>
                        </div>
                        <p class="text-sm text-gray-500 mb-5">
                            Hỗ trợ JPG, JPEG, PNG, WEBP — dung lượng tối đa <strong class="text-gray-700">{{ $maxMb }} MB</strong>.
                        </p>

                        <form action="{{ route('receipts.scan.process') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf

                            <div>
                                <label for="receipt" class="block text-sm font-bold text-gray-700 mb-2">
                                    Chọn ảnh hóa đơn
                                </label>
                                <input
                                    id="receipt"
                                    name="receipt"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    required
                                    class="block w-full text-sm text-gray-700 border border-gray-300 rounded-xl p-2.5 bg-blue-50/40 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer"
                                >
                            </div>

                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700 text-white text-sm font-bold shadow-md transition cursor-pointer">
                                Quét hóa đơn
                            </button>
                        </form>

                        @if (session('image_url'))
                            <div class="mt-6 pt-5 border-t border-gray-100">
                                <p class="text-sm font-bold text-gray-700 mb-2.5">Ảnh hóa đơn đã tải lên:</p>
                                <img src="{{ session('image_url') }}" alt="Ảnh hóa đơn"
                                     class="max-h-80 max-w-full rounded-xl border border-gray-200 shadow-sm object-contain">
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Bước 2: Kiểm tra & lưu giao dịch trực tiếp -->
                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-md overflow-hidden flex flex-col">
                    <div class="h-2 bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500"></div>
                    <div class="p-6 sm:p-7 flex-1">
                        <div class="flex items-center gap-2.5 mb-1">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-indigo-100 text-indigo-700 text-xs font-extrabold">
                                2
                            </span>
                            <h3 class="text-lg font-bold text-gray-900">Kiểm tra &amp; lưu giao dịch</h3>
                        </div>
                        <p class="text-sm text-gray-500 mb-5">
                            Dữ liệu dưới đây được bóc tách tự động bằng OCR (hoặc bạn có thể chỉnh sửa trước khi lưu thẳng).
                        </p>

                        <form method="POST" action="{{ route('receipts.store-transaction') }}" class="space-y-4">
                            @csrf

                            <div>
                                <label for="type" class="block text-sm font-bold text-gray-700 mb-1.5">
                                    Loại giao dịch
                                </label>
                                <select
                                    id="type"
                                    name="type"
                                    class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 px-3.5 shadow-sm"
                                >
                                    <option value="expense" @selected(old('type', $extracted['type'] ?? 'expense') === 'expense')>
                                        Chi tiêu (expense)
                                    </option>
                                    <option value="income" @selected(old('type', $extracted['type'] ?? 'expense') === 'income')>
                                        Thu nhập (income)
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label for="amount" class="block text-sm font-bold text-gray-700 mb-1.5">
                                    Tổng số tiền (VND)
                                </label>
                                <input
                                    id="amount"
                                    name="amount"
                                    type="number"
                                    min="1"
                                    step="1"
                                    required
                                    value="{{ old('amount', $extracted['amount'] ?? '') }}"
                                    placeholder="Ví dụ: 125000"
                                    class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 px-3.5 shadow-sm font-semibold"
                                >
                            </div>

                            <div>
                                <label for="transaction_date" class="block text-sm font-bold text-gray-700 mb-1.5">
                                    Ngày giao dịch
                                </label>
                                <input
                                    id="transaction_date"
                                    name="transaction_date"
                                    type="date"
                                    required
                                    value="{{ old('transaction_date', $extracted['transaction_date'] ?? now('Asia/Ho_Chi_Minh')->toDateString()) }}"
                                    class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 px-3.5 shadow-sm"
                                >
                            </div>

                            <div>
                                <label for="description" class="block text-sm font-bold text-gray-700 mb-1.5">
                                    Nội dung hóa đơn / Ghi chú
                                </label>
                                <input
                                    id="description"
                                    name="description"
                                    type="text"
                                    maxlength="255"
                                    value="{{ old('description', $extracted['description'] ?? '') }}"
                                    placeholder="Nhập nội dung chi tiêu"
                                    class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 px-3.5 shadow-sm"
                                >
                            </div>

                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <button type="submit"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-sm font-bold shadow-md transition cursor-pointer">
                                    Lưu giao dịch ngay
                                </button>

                                <a href="{{ route('transactions.index') }}"
                                   class="inline-flex items-center px-4 py-2.5 rounded-xl border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition">
                                    Xem danh sách giao dịch
                                </a>
                            </div>
                        </form>

                        @if (session('raw_text'))
                            <div class="mt-6 pt-5 border-t border-gray-100">
                                <label for="raw_text" class="block text-sm font-bold text-gray-700 mb-1.5">
                                    Văn bản thô OCR đọc được
                                </label>
                                <textarea id="raw_text" rows="6" readonly
                                          class="w-full rounded-xl border-gray-300 bg-slate-50 text-gray-800 font-mono text-xs p-3 shadow-inner">{{ session('raw_text') }}</textarea>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
