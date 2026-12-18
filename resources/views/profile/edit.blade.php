<x-app-layout>
<x-slot name="header">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="h-11 w-11 rounded-xl bg-gradient-to-br from-orange-500 via-rose-500 to-indigo-600 text-white flex items-center justify-center shadow-md">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
            <div>
                <h2 class="font-extrabold text-xl text-gray-900 leading-tight">
                    Hồ sơ cá nhân
                </h2>
                <p class="text-sm text-gray-500">
                    Cập nhật thông tin tài khoản, mật khẩu và tùy chọn bảo mật
                </p>
            </div>
        </div>

        <a href="{{ route('dashboard') }}"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-gray-700 bg-white hover:bg-orange-50 border border-orange-200 transition">
            ← Về Dashboard
        </a>
    </div>
</x-slot>

<div class="py-8 min-h-screen bg-gradient-to-br from-amber-50/70 via-orange-50/40 to-rose-50/50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <div class="bg-white rounded-2xl border border-orange-100 shadow-md overflow-hidden">
            <div class="h-1.5 bg-gradient-to-r from-orange-500 via-rose-500 to-indigo-600"></div>
            <div class="p-6 sm:p-8">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-orange-100 shadow-md overflow-hidden">
            <div class="p-6 sm:p-8">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-rose-100 shadow-md overflow-hidden">
            <div class="p-6 sm:p-8">
                @include('profile.partials.delete-user-form')
            </div>
        </div>

    </div>
</div>
</x-app-layout>
