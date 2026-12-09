@extends('layouts.app')
@section('title', isset($budget) ? 'Cập Nhật Ngân Sách' : 'Thêm Ngân Sách Mới')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card-modern p-4">
            <div class="d-flex align-items-center gap-2 mb-4">
                <a href="{{ route('budgets.index') }}" class="btn btn-light btn-sm rounded-circle"><i class="bi bi-arrow-left"></i></a>
                <h4 class="fw-bold mb-0">{{ isset($budget) ? 'Cập Nhật Hạn Mức Ngân Sách' : 'Thiết Lập Ngân Sách Mới' }}</h4>
            </div>

            <form action="{{ isset($budget) ? route('budgets.update', $budget->id) : route('budgets.store') }}" method="POST">
                @csrf
                @if(isset($budget)) @method('PUT') @endif

                <div class="mb-3">
                    <label class="form-label fw-semibold">Danh mục chi tiêu</label>
                    <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                        <option value="">-- Áp dụng cho Toàn bộ chi tiêu tháng --</option>
                        @foreach($categories ?? [] as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $budget->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Tháng áp dụng</label>
                        <select name="month" class="form-select" required>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ old('month', $budget->month ?? now()->month) == $m ? 'selected' : '' }}>
                                    Tháng {{ $m }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Năm</label>
                        <input type="number" name="year" class="form-control" value="{{ old('year', $budget->year ?? now()->year) }}" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Số tiền hạn mức (VNĐ)</label>
                    <div class="input-group">
                        <input type="number" name="limit_amount" step="1000" min="1000"
                               class="form-control form-control-lg fw-bold text-primary @error('limit_amount') is-invalid @enderror"
                               value="{{ old('limit_amount', $budget->limit_amount ?? '') }}" placeholder="VD: 5000000" required>
                        <span class="input-group-text fw-semibold">VNĐ</span>
                    </div>
                    @error('limit_amount') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('budgets.index') }}" class="btn btn-light px-4">Hủy</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i> Lưu Ngân Sách
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection