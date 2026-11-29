@extends('layouts.app')
@section('content')
<div class="container py-4" style="max-width:600px">
  <h3>{{ $budget->exists ? 'Sửa' : 'Thêm' }} ngân sách</h3>
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  <form method="POST" action="{{ $budget->exists ? route('budgets.update', $budget) : route('budgets.store') }}">
    @csrf @if($budget->exists) @method('PUT') @endif
    <div class="mb-3"><label class="form-label">Danh mục chi</label>
      <select name="category_id" class="form-select" required>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $budget->category_id)==$c->id)>{{ $c->name }}</option>@endforeach
      </select></div>
    <div class="mb-3"><label class="form-label">Số tiền giới hạn (₫)</label>
      <input type="number" name="amount" min="1" step="1000" class="form-control" value="{{ old('amount', $budget->amount) }}" required></div>
    <div class="row mb-3">
      <div class="col"><label class="form-label">Tháng</label><select name="month" class="form-select">@for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected(old('month',$budget->month)==$m)>{{ $m }}</option>@endfor</select></div>
      <div class="col"><label class="form-label">Năm</label><input type="number" name="year" class="form-control" value="{{ old('year', $budget->year) }}"></div>
    </div>
    <button class="btn btn-primary">Lưu</button> <a href="{{ route('budgets.index') }}" class="btn btn-link">Hủy</a>
  </form>
</div>
@endsection
