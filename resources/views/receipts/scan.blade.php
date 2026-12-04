<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quét hóa đơn bằng OCR</title>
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
            max-width: 1080px;
            margin: 28px auto 0 auto;
            padding: 0 16px;
        }
        h2 {
            margin: 0 0 6px 0;
            font-size: 18px;
            font-weight: 600;
            color: #111827;
        }
        .muted {
            margin: 0;
            font-size: 14px;
            color: #4b5563;
        }
        .link-btn {
            text-decoration: none;
            background: #ffffff;
            color: #374151;
            border: 1px solid #d1d5db;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
        }
        .link-btn:hover {
            background: #f9fafb;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 16px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }
        .field {
            margin-top: 14px;
        }
        label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 6px;
            color: #374151;
        }
        input[type="text"],
        input[type="number"],
        input[type="date"],
        input[type="file"],
        textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            background: #ffffff;
            color: #111827;
        }
        textarea {
            font-family: Consolas, monospace;
            font-size: 12px;
            background: #f9fafb;
        }
        .btn-blue {
            margin-top: 16px;
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-blue:hover {
            background: #1d4ed8;
        }
        .btn-indigo {
            margin-top: 16px;
            background: #4f46e5;
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-indigo:hover {
            background: #4338ca;
        }
        .alert {
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 14px;
            font-size: 14px;
        }
        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .alert-warning {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .alert-info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }
        .preview-img {
            margin-top: 16px;
            max-height: 320px;
            max-width: 100%;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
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
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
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
                    <a class="app-nav-link is-active" href="{{ route('receipts.scan') }}">Quét hóa đơn</a>
                    <a class="app-nav-link" href="{{ route('transactions.create') }}">Tạo giao dịch</a>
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
            <h1 class="page-title">Quét hóa đơn bằng OCR</h1>
            <a class="link-btn" href="{{ route('transactions.create') }}">Tới form tạo giao dịch →</a>
        </div>
    </header>

    <div class="container">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $extracted = session('extracted', []);
            $notes = is_array($extracted['notes'] ?? null) ? $extracted['notes'] : [];
            $draft = session('ocr_transaction_draft');
            $maxMb = round(((int) config('services.ocr.max_kb', 1024)) / 1024, 1);
        @endphp

        @if (!empty($notes))
            <div class="alert alert-warning">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($notes as $note)
                        <li>{{ $note }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (is_array($draft))
            <div class="alert alert-info">
                <div style="font-weight: 600; margin-bottom: 6px;">Dữ liệu nháp giao dịch đã lưu trong session (ocr_transaction_draft):</div>
                <div>Loại giao dịch (type): <strong>{{ $draft['type'] ?? 'expense' }}</strong></div>
                <div>Số tiền (amount): <strong>{{ number_format((int) ($draft['amount'] ?? 0), 0, ',', '.') }}</strong></div>
                <div>Ngày giao dịch (transaction_date): <strong>{{ $draft['transaction_date'] ?? '' }}</strong></div>
                <div>Ghi chú (note): <strong>{{ $draft['note'] ?? '' }}</strong></div>
            </div>
        @endif

        <div class="grid-2">
            <div class="card">
                <h2>1. Tải ảnh hóa đơn</h2>
                <p class="muted">Hỗ trợ JPG, JPEG, PNG, WEBP — dung lượng tối đa {{ $maxMb }} MB.</p>

                <form action="{{ route('receipts.scan.process') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="field">
                        <label for="receipt">Chọn ảnh hóa đơn</label>
                        <input
                            id="receipt"
                            name="receipt"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-blue">Quét hóa đơn</button>
                </form>

                @if (session('image_url'))
                    <div>
                        <p style="font-size: 14px; font-weight: 600; margin-top: 18px; margin-bottom: 6px;">Ảnh hóa đơn đã tải lên:</p>
                        <img src="{{ session('image_url') }}" alt="Ảnh hóa đơn" class="preview-img">
                    </div>
                @endif
            </div>

            <div class="card">
                <h2>2. Kiểm tra &amp; chỉnh sửa thông tin giao dịch</h2>
                <p class="muted">Dữ liệu dưới đây được bóc tách tự động bằng Regex (hoặc bạn có thể nhập tay trực tiếp nếu OCR chưa chuẩn).</p>

                <form method="POST" action="{{ route('receipts.prepare-transaction') }}">
                    @csrf

                    <div class="field">
                        <label for="amount">Tổng số tiền (VNĐ)</label>
                        <input
                            id="amount"
                            name="amount"
                            type="number"
                            value="{{ old('amount', $extracted['amount'] ?? '') }}"
                            placeholder="Ví dụ: 125000"
                        >
                    </div>

                    <div class="field">
                        <label for="transaction_date">Ngày giao dịch</label>
                        <input
                            id="transaction_date"
                            name="transaction_date"
                            type="date"
                            value="{{ old('transaction_date', $extracted['transaction_date'] ?? now('Asia/Ho_Chi_Minh')->toDateString()) }}"
                        >
                    </div>

                    <div class="field">
                        <label for="description">Nội dung hóa đơn / Ghi chú</label>
                        <input
                            id="description"
                            name="description"
                            type="text"
                            value="{{ old('description', $extracted['description'] ?? '') }}"
                            placeholder="Nhập nội dung chi tiêu"
                        >
                    </div>

                    <button type="submit" class="btn-indigo">Chuẩn bị dữ liệu giao dịch</button>
                </form>

                @if (session('raw_text'))
                    <div class="field">
                        <label for="raw_text">Văn bản thô OCR đọc được</label>
                        <textarea id="raw_text" rows="6" readonly>{{ session('raw_text') }}</textarea>
                    </div>
                @endif
            </div>
        </div>
    </div>
</body>
</html>         