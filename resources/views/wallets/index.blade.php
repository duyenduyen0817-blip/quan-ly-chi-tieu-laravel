
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Quản lý ví tiền
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white p-6 rounded-lg shadow mb-6">
                <p class="text-gray-600">Tổng số dư các ví</p>
                <h3 class="text-3xl font-bold text-green-600 mt-2">
                    {{ number_format($totalBalance, 0, ',', '.') }} VNĐ
                </h3>
            </div>

            <div class="bg-white p-6 rounded-lg shadow mb-6">
                <h3 class="text-lg font-semibold mb-4">Thêm ví mới</h3>

                <form action="{{ route('wallets.store') }}" method="POST"
                    class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    @csrf

                    <input type="text" name="name" placeholder="Tên ví"
                        value="{{ old('name') }}" required maxlength="100"
                        class="border-gray-300 rounded-md">

                    <select name="type" required class="border-gray-300 rounded-md">
                        <option value="cash">Tiền mặt</option>
                        <option value="bank">Ngân hàng</option>
                        <option value="e_wallet">Ví điện tử</option>
                        <option value="other">Khác</option>
                    </select>

                    <input type="number" name="balance" placeholder="Số dư ban đầu"
                        value="{{ old('balance', 0) }}" min="0" step="0.01"
                        required class="border-gray-300 rounded-md">

                    <button type="submit"
                        class="bg-blue-600 text-white rounded-md px-4 py-2 hover:bg-blue-700">
                        Thêm ví
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4">Danh sách ví</h3>

                @forelse ($wallets as $wallet)
                    <div class="border rounded-lg p-4 mb-4">
                        <div class="flex flex-col md:flex-row md:justify-between gap-4">
                            <div>
                                <h4 class="font-semibold text-lg">
                                    {{ $wallet->name }}
                                </h4>

                                <p class="text-gray-500">
                                    @switch($wallet->type)
                                        @case('cash') Tiền mặt @break
                                        @case('bank') Ngân hàng @break
                                        @case('e_wallet') Ví điện tử @break
                                        @default Khác
                                    @endswitch
                                </p>

                                <p class="text-green-600 font-bold mt-2">
                                    {{ number_format((float) $wallet->balance, 0, ',', '.') }} VNĐ
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <form action="{{ route('wallets.update', $wallet->id) }}"
                                    method="POST" class="flex flex-wrap gap-2">
                                    @csrf
                                    @method('PUT')

                                    <input type="text" name="name"
                                        value="{{ $wallet->name }}" required maxlength="100"
                                        class="border-gray-300 rounded-md">

                                    <select name="type" class="border-gray-300 rounded-md">
                                        <option value="cash" @selected($wallet->type == 'cash')>Tiền mặt</option>
                                        <option value="bank" @selected($wallet->type == 'bank')>Ngân hàng</option>
                                        <option value="e_wallet" @selected($wallet->type == 'e_wallet')>Ví điện tử</option>
                                        <option value="other" @selected($wallet->type == 'other')>Khác</option>
                                    </select>

                                    <button type="submit"
                                        class="bg-yellow-500 text-white px-3 py-2 rounded-md">
                                        Sửa
                                    </button>
                                </form>

                                <form action="{{ route('wallets.destroy', $wallet->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Bạn có chắc muốn xóa ví này không?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="bg-red-600 text-white px-3 py-2 rounded-md">
                                        Xóa
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-6">
                        Bạn chưa có ví nào. Hãy thêm ví đầu tiên nhé!
                    </p>
                @endforelse
            </div>

        </div>
    </div>
</x-app-layout>
