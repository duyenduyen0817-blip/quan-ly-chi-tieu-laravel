@extends('layouts.app')
@section('title', isset($recurring) ? 'Sửa Giao Dịch Định Kỳ' : 'Tạo Giao Dịch Định Kỳ')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card-modern p-4">
            <div class="d-flex align-items-center gap-2 mb-4">
                <a href="{{ route('recurring.index') }}" class="btn btn-light btn-sm rounded-circle"><i class="bi bi-arrow-left"></i></a>
                <h4 class="fw-bold mb-0">{{ isset($recurring) ? 'Cập Nhật Giao Dịch Định Kỳ' : 'Thêm Giao Dịch Định Kỳ' }}</h4>
            </div>

            <form action="{{ isset($recurring) ? route('recurring.update', $recurring->id) : route('recurring.store') }}" method="POST">
                @csrf
                @if(isset($recurring)) @method('PUT') @endif

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Loại giao dịch</label>
                        <select name="type" class="form-select" required>
                            <option value="expense" {{ old('type', $recurring->type ?? '') == 'expense' ? 'selected' : '' }}>Chi tiêu (-)</option>
                            <option value="income" {{ old('type', $recurring->type ?? '') == 'income' ? 'selected' : '' }}>Thu nhập (+)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Số tiền (VNĐ)</label>
                        <input type="number" name="amount" min="1000" step="1000" class="form-control fw-bold"
                               value="{{ old('amount', $recurring->amount ?? '') }}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Tên / Ghi chú giao dịch</label>
                    <input type="text" name="description" class="form-control" placeholder="VD: Tiền thuê trọ, Lương tháng, Gói Netflix..."
                           value="{{ old('description', $recurring->description ?? '') }}" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Danh mục</label>
                        <select name="category_id" class="form-select" required>
                            @foreach($categories ?? [] as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $recurring->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Ví thanh toán</label>
                        <select name="wallet_id" class="form-select" required>
                            @foreach($wallets ?? [] as $w)
                                <option value="{{ $w->id }}" {{ old('wallet_id', $recurring->wallet_id ?? '') == $w->id ? 'selected' : '' }}>
                                    {{ $w->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Tần suất lặp lại</label>
                        <select name="frequency" class="form-select" required>
                            <option value="daily" {{ old('frequency', $recurring->frequency ?? '') == 'daily' ? 'selected' : '' }}>Hàng ngày</option>
                            <option value="weekly" {{ old('frequency', $recurring->frequency ?? '') == 'weekly' ? 'selected' : '' }}>Hàng tuần</option>
                            <option value="monthly" {{ old('frequency', $recurring->frequency ?? 'monthly') == 'monthly' ? 'selected' : '' }}>Hàng tháng</option>
                            <option value="yearly" {{ old('frequency', $recurring->frequency ?? '') == 'yearly' ? 'selected' : '' }}>Hàng năm</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Ngày bắt đầu / chạy tới</label>
                        <input type="date" name="next_run_date" class="form-control"
                               value="{{ old('next_run_date', isset($recurring->next_run_date) ? \Carbon\Carbon::parse($recurring->next_run_date)->format('Y-m-d') : now()->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Ngày kết thúc (tùy chọn)</label>
                        <input type="date" name="end_date" class="form-control"
                               value="{{ old('end_date', isset($recurring->end_date) ? \Carbon\Carbon::parse($recurring->end_date)->format('Y-m-d') : '') }}">
                    </div>
                </div>

                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive"
                           {{ old('is_active', $recurring->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="isActive">Kích hoạt tự động chạy theo lịch</label>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('recurring.index') }}" class="btn btn-light px-4">Hủy</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">Lưu Lịch Định Kỳ</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection