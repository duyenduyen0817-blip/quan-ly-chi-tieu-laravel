<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="h-11 w-11 rounded-xl bg-gradient-to-br from-orange-500 via-rose-500 to-indigo-600 text-white flex items-center justify-center shadow-md">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-extrabold text-xl text-gray-900 leading-tight">
                        Quản lý ví tiền
                    </h2>
                    <p class="text-sm text-gray-500">
                        Quản lý ví tiền mặt, ngân hàng và số dư hiện tại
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

            {{-- Tổng số dư --}}
            <div class="bg-white rounded-2xl border border-orange-100 shadow-md overflow-hidden">
                <div class="h-1.5 bg-gradient-to-r from-orange-500 via-rose-500 to-indigo-600"></div>
                <div class="p-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-gray-500">Tổng số dư các ví</p>
                        <h3 class="text-3xl font-extrabold text-emerald-600 mt-1">
                            {{ number_format($totalBalance, 0, ',', '.') }} VND
                        </h3>
                    </div>
                    <span class="text-xs font-semibold px-3 py-1.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200">
                        {{ $wallets->count() }} ví đang hoạt động
                    </span>
                </div>
            </div>

            {{-- Thêm ví mới --}}
            <div class="bg-white rounded-2xl border border-orange-100 shadow-md overflow-hidden">
                <div class="p-6">
                    <h3 class="text-lg font-extrabold text-gray-900 mb-4">Thêm ví mới</h3>

                    <form action="{{ route('wallets.store') }}" method="POST"
                          class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        @csrf

                        <input type="text" name="name" placeholder="Tên ví (VD: Tiền mặt, MB Bank)"
                               value="{{ old('name') }}" required maxlength="100"
                               class="rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 px-3.5 shadow-sm">

                        <select name="type" required
                                class="rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 px-3.5 shadow-sm">
                            <option value="cash" @selected(old('type') === 'cash')>Tiền mặt</option>
                            <option value="bank" @selected(old('type') === 'bank')>Ngân hàng</option>
                            <option value="e_wallet" @selected(old('type') === 'e_wallet')>Ví điện tử</option>
                            <option value="other" @selected(old('type') === 'other')>Khác</option>
                        </select>

                        <input type="number" name="balance" placeholder="Số dư ban đầu"
                               value="{{ old('balance', 0) }}" min="0" step="0.01"
                               required
                               class="rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2.5 px-3.5 shadow-sm">

                        <button type="submit"
                                class="rounded-xl px-4 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-orange-500 via-rose-500 to-indigo-600 hover:opacity-95 shadow-md transition cursor-pointer">
                            Thêm ví
                        </button>
                    </form>
                </div>
            </div>

            {{-- Danh sách ví --}}
            <div class="bg-white rounded-2xl border border-orange-100 shadow-md overflow-hidden">
                <div class="p-6 space-y-4">
                    <h3 class="text-lg font-extrabold text-gray-900">Danh sách ví</h3>

                    @forelse ($wallets as $wallet)
                        <div x-data="{ editing: false }"
                             class="rounded-2xl border border-orange-100 bg-amber-50/20 hover:bg-orange-50/30 p-5 transition">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <h4 class="font-extrabold text-lg text-gray-900">
                                            {{ $wallet->name }}
                                        </h4>
                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-white text-gray-700 border border-gray-200">
                                            @switch($wallet->type)
                                                @case('cash') Tiền mặt @break
                                                @case('bank') Ngân hàng @break
                                                @case('e_wallet') Ví điện tử @break
                                                @default Khác
                                            @endswitch
                                        </span>
                                    </div>

                                    <p class="text-emerald-600 font-extrabold text-base mt-2">
                                        {{ number_format((float) $wallet->balance, 0, ',', '.') }} VND
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click="editing = !editing"
                                            class="px-3.5 py-2 rounded-xl text-sm font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 transition cursor-pointer">
                                        <span x-text="editing ? 'Đóng' : 'Sửa'"></span>
                                    </button>

                                    <form action="{{ route('wallets.destroy', $wallet->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Bạn có chắc muốn xóa ví này không?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="px-3.5 py-2 rounded-xl text-sm font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition cursor-pointer">
                                            Xóa
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="editing" x-cloak class="mt-4 pt-4 border-t border-orange-100">
                                <form action="{{ route('wallets.update', $wallet->id) }}"
                                      method="POST" class="flex flex-wrap items-center gap-3">
                                    @csrf
                                    @method('PUT')

                                    <input type="text" name="name"
                                           value="{{ $wallet->name }}" required maxlength="100"
                                           class="rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2 px-3.5 bg-white shadow-sm">

                                    <select name="type"
                                            class="rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2 px-3.5 bg-white shadow-sm">
                                        <option value="cash" @selected($wallet->type == 'cash')>Tiền mặt</option>
                                        <option value="bank" @selected($wallet->type == 'bank')>Ngân hàng</option>
                                        <option value="e_wallet" @selected($wallet->type == 'e_wallet')>Ví điện tử</option>
                                        <option value="other" @selected($wallet->type == 'other')>Khác</option>
                                    </select>

                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl text-sm font-bold text-white bg-amber-500 hover:bg-amber-600 transition cursor-pointer">
                                        Lưu thay đổi
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-500 text-center py-8">
                            Bạn chưa có ví nào. Hãy thêm ví đầu tiên nhé!
                        </p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
