<nav x-data="{ open: false }" class="bg-white border-b border-gray-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">

            <!-- Logo va menu may tinh -->
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                    <x-application-logo class="block h-9 w-9" />
                    <span class="text-lg font-extrabold bg-gradient-to-r from-orange-500 to-rose-500 bg-clip-text text-transparent">
                        Sổ Thu Chi
                    </span>
                </a>

                <div class="hidden sm:flex items-center gap-5 text-sm">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Dashboard
                    </x-nav-link>

                    <x-nav-link :href="route('wallets.index')" :active="request()->routeIs('wallets.*')">
                        Quản lý ví
                    </x-nav-link>

                    <x-nav-link :href="route('transactions.index')" :active="request()->routeIs('transactions.index')">
                        Lịch sử giao dịch
                    </x-nav-link>

                    <x-nav-link :href="route('transactions.create')" :active="request()->routeIs('transactions.create')">
                        Thêm giao dịch
                    </x-nav-link>

                    <x-nav-link :href="route('receipts.scan')" :active="request()->routeIs('receipts.*')">
                        Quét hóa đơn
                    </x-nav-link>

                    <x-nav-link :href="route('budgets.index')" :active="request()->routeIs('budgets.*')">
                        Ngân sách
                    </x-nav-link>

                    <x-nav-link :href="route('recurring.index')" :active="request()->routeIs('recurring.*')">
                        Giao dịch định kỳ
                    </x-nav-link>
                </div>
            </div>

            <!-- Tai khoan -->
            <div class="hidden sm:flex sm:items-center">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 text-sm text-gray-600 hover:text-gray-800">
                            {{ Auth::user()->name }}
                            <svg class="ms-2 h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                    clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Hồ sơ cá nhân
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                Đăng xuất
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Nut menu dien thoai -->
            <div class="flex items-center sm:hidden">
                <button @click="open = !open" class="p-2 rounded-md text-gray-500 hover:bg-gray-100">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': !open}" class="inline-flex"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"/>
                        <path :class="{'hidden': !open, 'inline-flex': open}" class="hidden"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Menu dien thoai -->
    <div :class="{'block': open, 'hidden': !open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Dashboard
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('wallets.index')" :active="request()->routeIs('wallets.*')">
                Quản lý ví
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('transactions.index')" :active="request()->routeIs('transactions.index')">
                Giao dịch
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('transactions.create')" :active="request()->routeIs('transactions.create')">
                Thêm giao dịch
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('receipts.scan')" :active="request()->routeIs('receipts.*')">
                Quét hóa đơn
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('budgets.index')" :active="request()->routeIs('budgets.*')">
                Ngân sách
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('recurring.index')" :active="request()->routeIs('recurring.*')">
                Giao dịch định kỳ
            </x-responsive-nav-link>
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-gray-800">{{ Auth::user()->name }}</div>
                <div class="text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Hồ sơ cá nhân
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                        onclick="event.preventDefault(); this.closest('form').submit();">
                        Đăng xuất
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>