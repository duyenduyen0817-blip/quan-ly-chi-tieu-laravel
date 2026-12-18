<x-app-layout>
    @php
        $draftData = is_array($draft ?? null) ? $draft : [];
        $defaultType = old('type', $draftData['type'] ?? 'expense');
        $defaultAmount = old('amount', $draftData['amount'] ?? '');
        $defaultDate = old('transaction_date', $draftData['transaction_date'] ?? now('Asia/Ho_Chi_Minh')->toDateString());
        $defaultNote = old('note', $draftData['note'] ?? '');
        $defaultWalletId = old('wallet_id', $draftData['wallet_id'] ?? '');
        $defaultCategoryId = old('category_id', $draftData['category_id'] ?? '');
        $hasWallets = count($wallets ?? []) > 0;
        $hasCategories = count($categories ?? []) > 0;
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
                        Ghi nhận khoản thu hoặc chi mới, hỗ trợ điền nhanh từ hóa đơn OCR
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('transactions.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-gray-700 bg-white hover:bg-gray-50 border border-gray-300 transition">
                    <span>← Danh sách giao dịch</span>
                </a>
                <a href="{{ route('receipts.scan') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition">
                    <span>Quét hóa đơn OCR</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="quickAdd()">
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
                                <option value="expense" @selected($defaultType === 'expense')>Chi tiêu</option>
                                <option value="income" @selected($defaultType === 'income')>Thu nhập</option>
                            </select>
                        </div>

                        <div>
                            <label for="amount" class="block text-sm font-bold text-gray-700 mb-2">
                                Số tiền (VND)
                            </label>
                            <input id="amount" name="amount" type="number" step="1" min="1"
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
                        {{-- Ví --}}
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="wallet_id" class="block text-sm font-bold text-gray-700">
                                    Ví
                                </label>
                                @if ($hasWallets)
                                    <button type="button" @click="openWallet()"
                                            class="text-xs font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                                        + Thêm ví
                                    </button>
                                @endif
                            </div>

                            <div x-ref="walletControl">
                                @if ($hasWallets)
                                    <select id="wallet_id" name="wallet_id"
                                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                                        <option value="">-- Chọn ví --</option>
                                        @foreach ($wallets as $wallet)
                                            <option value="{{ $wallet->id }}" @selected((string) $defaultWalletId === (string) $wallet->id)>
                                                {{ $wallet->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="hidden" id="wallet_id" name="wallet_id" value="{{ $defaultWalletId }}">
                                    <button type="button" @click="openWallet()"
                                            class="w-full rounded-xl border border-dashed border-indigo-300 bg-indigo-50/50 hover:bg-indigo-50 text-indigo-700 text-sm font-semibold py-3 px-3.5 text-left transition cursor-pointer">
                                        -- Chưa có ví, bấm để thêm --
                                    </button>
                                    <p class="mt-1.5 text-xs text-gray-500">
                                        Nếu giao dịch bắt buộc chọn ví, hãy bấm thêm ví trước khi lưu.
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- Danh mục --}}
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="category_id" class="block text-sm font-bold text-gray-700">
                                    Danh mục
                                </label>
                                @if ($hasCategories)
                                    <button type="button" @click="openCategory()"
                                            class="text-xs font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                                        + Thêm danh mục
                                    </button>
                                @endif
                            </div>

                            <div x-ref="categoryControl">
                                @if ($hasCategories)
                                    <select id="category_id" name="category_id"
                                            class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                                        <option value="">-- Chọn danh mục --</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}" @selected((string) $defaultCategoryId === (string) $category->id)>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="hidden" id="category_id" name="category_id" value="{{ $defaultCategoryId }}">
                                    <button type="button" @click="openCategory()"
                                            class="w-full rounded-xl border border-dashed border-indigo-300 bg-indigo-50/50 hover:bg-indigo-50 text-indigo-700 text-sm font-semibold py-3 px-3.5 text-left transition cursor-pointer">
                                        -- Chưa có danh mục, bấm để thêm --
                                    </button>
                                    <p class="mt-1.5 text-xs text-gray-500">
                                        Nếu giao dịch bắt buộc chọn danh mục, hãy bấm thêm danh mục trước khi lưu.
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-gray-100">
                        @if (!empty($draftData))
                            <a href="{{ route('receipts.scan') }}"
                               class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-sm font-semibold transition">
                                Quét lại
                            </a>
                        @else
                            <a href="{{ route('transactions.index') }}"
                               class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-sm font-semibold transition">
                                Hủy
                            </a>
                        @endif

                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-sm font-bold shadow-md transition cursor-pointer">
                            Lưu giao dịch
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Khung thêm ví nhanh --}}
        <div x-show="walletOpen" x-cloak @keydown.escape.window="walletOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div @click.outside="walletOpen = false" class="w-full max-w-md bg-white rounded-2xl shadow-xl p-6">
                <h3 class="text-lg font-extrabold text-gray-900 mb-4">Thêm ví mới</h3>

                <form @submit.prevent="saveWallet()" class="space-y-4">
                    <div>
                        <label for="quick_wallet_name" class="block text-sm font-bold text-gray-700 mb-2">Tên ví</label>
                        <input id="quick_wallet_name" type="text" x-model="walletName" x-ref="walletName"
                               maxlength="100" required placeholder="Ví dụ: Ví tiền mặt, MB Bank..."
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                    </div>

                    <div>
                        <label for="quick_wallet_type" class="block text-sm font-bold text-gray-700 mb-2">Loại ví</label>
                        <select id="quick_wallet_type" x-model="walletType"
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                            <option value="cash">Tiền mặt</option>
                            <option value="bank">Ngân hàng</option>
                            <option value="ewallet">Ví điện tử</option>
                        </select>
                    </div>

                    <div>
                        <label for="quick_wallet_balance" class="block text-sm font-bold text-gray-700 mb-2">Số dư ban đầu (VND)</label>
                        <input id="quick_wallet_balance" type="number" step="1" min="0"
                               x-model="walletBalance" placeholder="0"
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                    </div>

                    <p x-show="walletError" x-text="walletError" class="text-sm text-rose-600"></p>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="walletOpen = false"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50 cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit" :disabled="savingWallet"
                                class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold disabled:opacity-60 cursor-pointer">
                            <span x-text="savingWallet ? 'Đang lưu...' : 'Lưu ví'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Khung thêm danh mục nhanh --}}
        <div x-show="catOpen" x-cloak @keydown.escape.window="catOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div @click.outside="catOpen = false" class="w-full max-w-md bg-white rounded-2xl shadow-xl p-6">
                <h3 class="text-lg font-extrabold text-gray-900 mb-4">Thêm danh mục mới</h3>

                <form @submit.prevent="saveCategory()" class="space-y-4">
                    <div>
                        <label for="quick_cat_name" class="block text-sm font-bold text-gray-700 mb-2">Tên danh mục</label>
                        <input id="quick_cat_name" type="text" x-model="catName" x-ref="catName"
                               maxlength="100" required placeholder="Ví dụ: Ăn uống"
                               class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                    </div>

                    <div>
                        <label for="quick_cat_type" class="block text-sm font-bold text-gray-700 mb-2">Loại</label>
                        <select id="quick_cat_type" x-model="catType"
                                class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm">
                            <option value="expense">Chi tiêu</option>
                            <option value="income">Thu nhập</option>
                        </select>
                    </div>

                    <p x-show="catError" x-text="catError" class="text-sm text-rose-600"></p>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="catOpen = false"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50 cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit" :disabled="savingCategory"
                                class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold disabled:opacity-60 cursor-pointer">
                            <span x-text="savingCategory ? 'Đang lưu...' : 'Lưu danh mục'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('quickAdd', () => ({
                walletOpen: false,
                catOpen: false,
                savingWallet: false,
                savingCategory: false,
                walletName: '',
                walletType: 'cash',
                walletBalance: 0,
                walletError: '',
                catName: '',
                catType: 'expense',
                catError: '',
                csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
                walletStoreUrl: @json(route('wallets.store')),
                categoryStoreUrl: @json(route('categories.store')),

                ensureCsrf(setError) {
                    if (!this.csrf) {
                        setError('Thiếu CSRF token. Vui lòng tải lại trang.');
                        return false;
                    }
                    return true;
                },

                ensureSelect(container, id, name, placeholderText, selectedItem) {
                    let select = container.querySelector('select#' + id);
                    if (!select) {
                        select = document.createElement('select');
                        select.id = id;
                        select.name = name;
                        select.className = 'w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-3.5 shadow-sm';
                        select.add(new Option(placeholderText, ''));
                        container.innerHTML = '';
                        container.appendChild(select);
                    } else if (select.options.length > 0 && select.options[0].value === '') {
                        select.options[0].text = placeholderText;
                    }

                    const existing = [...select.options].find(o => String(o.value) === String(selectedItem.id));
                    if (!existing) {
                        select.add(new Option(selectedItem.name, selectedItem.id, true, true));
                    }
                    select.value = String(selectedItem.id);
                },

                openWallet() {
                    this.walletOpen = true;
                    this.walletError = '';
                    this.walletName = '';
                    this.walletType = 'cash';
                    this.walletBalance = 0;
                    this.$nextTick(() => this.$refs.walletName?.focus());
                },

                async saveWallet() {
                    if (!this.ensureCsrf((msg) => { this.walletError = msg; })) return;

                    this.savingWallet = true;
                    this.walletError = '';

                    const numericBalance = Number(this.walletBalance || 0);

                    try {
                        const res = await fetch(this.walletStoreUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrf
                            },
                            body: JSON.stringify({
                                name: this.walletName.trim(),
                                type: this.walletType,
                                balance: numericBalance,
                                initial_balance: numericBalance
                            })
                        });

                        if (res.status === 422) {
                            const j = await res.json();
                            this.walletError = Object.values(j.errors || {}).flat().join(' ') || 'Dữ liệu ví không hợp lệ.';
                            return;
                        }
                        if (!res.ok) throw new Error('save wallet failed');

                        const payload = await res.json();
                        const w = payload.data ?? payload.wallet ?? payload;

                        if (!w?.id || !w?.name) {
                            throw new Error('invalid wallet payload');
                        }

                        this.ensureSelect(this.$refs.walletControl, 'wallet_id', 'wallet_id', '-- Chọn ví --', w);
                        this.walletOpen = false;
                    } catch (e) {
                        this.walletError = 'Không thể thêm ví nhanh. Vui lòng kiểm tra lại hoặc thêm ở trang Quản lý ví.';
                    } finally {
                        this.savingWallet = false;
                    }
                },

                openCategory() {
                    this.catOpen = true;
                    this.catError = '';
                    this.catName = '';
                    this.catType = document.getElementById('type')?.value || 'expense';
                    this.$nextTick(() => this.$refs.catName?.focus());
                },

                async saveCategory() {
                    if (!this.ensureCsrf((msg) => { this.catError = msg; })) return;

                    this.savingCategory = true;
                    this.catError = '';

                    try {
                        const res = await fetch(this.categoryStoreUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrf
                            },
                            body: JSON.stringify({
                                name: this.catName.trim(),
                                type: this.catType
                            })
                        });

                        if (res.status === 422) {
                            const j = await res.json();
                            this.catError = Object.values(j.errors || {}).flat().join(' ') || 'Dữ liệu danh mục không hợp lệ.';
                            return;
                        }
                        if (!res.ok) throw new Error('save category failed');

                        const payload = await res.json();
                        const c = payload.data ?? payload.category ?? payload;

                        if (!c?.id || !c?.name) {
                            throw new Error('invalid category payload');
                        }

                        this.ensureSelect(this.$refs.categoryControl, 'category_id', 'category_id', '-- Chọn danh mục --', c);
                        this.catOpen = false;
                    } catch (e) {
                        this.catError = 'Có lỗi khi thêm danh mục, vui lòng thử lại.';
                    } finally {
                        this.savingCategory = false;
                    }
                }
            }));
        });
    </script>
</x-app-layout>
