<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo giao dịch</title>
    <style>
        body {
            font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background-color: #f3f4f6;
            margin: 0;
            padding: 0 0 40px 0;
            color: #111827;
        }
        .app-nav {
            background-color: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }
        .app-nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
            height: 64px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }
        .app-nav-left {
            display: flex;
            align-items: center;
            height: 100%;
            gap: 32px;
        }
        .app-logo {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            color: #374151;
            flex-shrink: 0;
        }
        .app-logo svg {
            width: 32px;
            height: 32px;
            display: block;
        }
        .app-nav-links {
            display: flex;
            align-items: stretch;
            height: 100%;
            gap: 28px;
        }
        .app-nav-link {
            display: inline-flex;
            align-items: center;
            padding: 0 4px;
            font-size: 14px;
            font-weight: 500;
            color: #6b7280;
            text-decoration: none;
            border-bottom: 2px solid transparent;
            transition: color 0.15s ease, border-color 0.15s ease;
            white-space: nowrap;
        }
        .app-nav-link:hover {
            color: #111827;
            border-bottom-color: #d1d5db;
        }
        .app-nav-link.is-active {
            color: #111827;
            border-bottom-color: #4f46e5;
            font-weight: 600;
        }
        .app-nav-right {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-shrink: 0;
        }
        .app-user-name {
            font-size: 14px;
            font-weight: 500;
            color: #374151;
            white-space: nowrap;
        }
        .app-sub-link {
            font-size: 13px;
            font-weight: 500;
            color: #4b5563;
            text-decoration: none;
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            background-color: #ffffff;
            white-space: nowrap;
        }
        .app-sub-link:hover {
            background-color: #f9fafb;
            color: #111827;
        }
        .app-logout-btn {
            font-size: 13px;
            font-weight: 500;
            color: #4b5563;
            background-color: #f9fafb;
            border: 1px solid #d1d5db;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            white-space: nowrap;
        }
        .app-logout-btn:hover {
            background-color: #f3f4f6;
            color: #111827;
        }
        .page-subhead {
            background-color: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        .page-subhead-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 20px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .page-title {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
            line-height: 1.25;
            color: #1f2937;
        }
        .container {
            max-width: 880px;
            margin: 28px auto 0 auto;
            padding: 0 20px;
        }
        .back-link {
            text-decoration: none;
            background: #ffffff;
            color: #374151;
            border: 1px solid #d1d5db;
            padding: 9px 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            display: inline-block;
        }
        .back-link:hover {
            background: #f9fafb;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 32px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }
        .field {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #374151;
        }
        input, select {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 15px;
            background: #ffffff;
            color: #111827;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .actions {
            margin-top: 24px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .submit-btn {
            background: #4f46e5;
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }
        .submit-btn:hover {
            background: #4338ca;
        }
        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 15px;
            margin-bottom: 18px;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 15px;
            margin-bottom: 18px;
        }
        @media (max-width: 768px) {
            .app-nav-inner {
                height: auto;
                padding: 12px 16px;
                flex-wrap: wrap;
            }
            .app-nav-left {
                height: auto;
                gap: 16px;
                flex-wrap: wrap;
            }
            .app-nav-links {
                height: auto;
                gap: 16px;
                flex-wrap: wrap;
            }
            .app-nav-link {
                padding: 6px 2px;
            }
        }
        @media (max-width: 640px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    @php
        $draftData = is_array($draft ?? null) ? $draft : [];
        $defaultType = old('type', $draftData['type'] ?? 'expense');
        $defaultAmount = old('amount', $draftData['amount'] ?? '');
        $defaultDate = old('transaction_date', $draftData['transaction_date'] ?? now('Asia/Ho_Chi_Minh')->toDateString());
        $defaultNote = old('note', $draftData['note'] ?? '');
        $defaultWalletId = old('wallet_id', '');
        $defaultCategoryId = old('category_id', '');
    @endphp

    <nav class="app-nav">
        <div class="app-nav-inner">
            <div class="app-nav-left">
                <a class="app-logo" href="{{ url('/dashboard') }}" title="Trang chủ">
                    <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M6 10.5L18 4L30 10.5V25.5L18 32L6 25.5V10.5Z" stroke="#1f2937" stroke-width="2.2" stroke-linejoin="round"/>
                        <path d="M12 15.5L18 19L24 15.5" stroke="#1f2937" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M18 19V27" stroke="#1f2937" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                </a>

                <div class="app-nav-links">
                    <a class="app-nav-link" href="{{ url('/dashboard') }}">Bảng điều khiển</a>
                    <a class="app-nav-link" href="{{ route('receipts.scan') }}">Quét hóa đơn</a>
                    <a class="app-nav-link is-active" href="{{ route('transactions.create') }}">Tạo giao dịch</a>
                </div>
            </div>

            <div class="app-nav-right">
                @auth
                    <span class="app-user-name">{{ Auth::user()->name }}</span>
                    <a class="app-sub-link" href="{{ url('/profile') }}">Hồ sơ</a>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit" class="app-logout-btn">Đăng xuất</button>
                    </form>
                @endauth
            </div>
        </div>
    </nav>

    <header class="page-subhead">
        <div class="page-subhead-inner">
            <h1 class="page-title">Tạo giao dịch</h1>
            <a class="back-link" href="{{ url('/receipts/scan') }}">← Quay lại quét hóa đơn</a>
        </div>
    </header>

    <div class="container">
        @if (session('status'))
            <div class="alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert-error">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <form action="{{ route('transactions.store') }}" method="POST">
                @csrf

                <div class="grid-2">
                    <div class="field">
                        <label for="type">Loại giao dịch</label>
                        <select id="type" name="type" required>
                            <option value="expense" @selected($defaultType === 'expense')>Chi tiêu (expense)</option>
                            <option value="income" @selected($defaultType === 'income')>Thu nhập (income)</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="amount">Số tiền</label>
                        <input id="amount" name="amount" type="number" step="any" min="1" value="{{ $defaultAmount }}" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="transaction_date">Ngày giao dịch</label>
                        <input id="transaction_date" name="transaction_date" type="date" value="{{ $defaultDate }}" required>
                    </div>

                    <div class="field">
                        <label for="note">Ghi chú</label>
                        <input id="note" name="note" type="text" value="{{ $defaultNote }}">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="wallet_id">Ví (wallet_id)</label>
                        <input id="wallet_id" name="wallet_id" type="number" min="1" value="{{ $defaultWalletId }}">
                    </div>

                    <div class="field">
                        <label for="category_id">Danh mục (category_id)</label>
                        <input id="category_id" name="category_id" type="number" min="1" value="{{ $defaultCategoryId }}">
                    </div>
                </div>

                <div class="actions">
                    <a class="back-link" href="{{ url('/receipts/scan') }}">Quét lại</a>
                    <button type="submit" class="submit-btn">Lưu giao dịch</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>