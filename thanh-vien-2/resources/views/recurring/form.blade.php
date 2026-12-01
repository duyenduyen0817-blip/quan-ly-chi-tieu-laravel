@extends('layouts.app')
@section('content')
<div class="container py-4" style="max-width:640px">
  <h3>{{ $item->exists ? 'Sửa' : 'Thêm' }} giao dịch định kỳ</h3>
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  <form method="POST" action="{{ $item->exists ? route('recurring.update', $item) : route('recurring.store') }}">
    @csrf @if($item->exists) @method('PUT') @endif
    <div class="mb-3"><label class="form-label">Tên</label><input name="name" class="form-control" value="{{ old('name', $item->name) }}" required></div>
    <div class="row mb-3">
      <div class="col"><label class="form-label">Loại</label><select name="type" id="type" class="form-select">
        <option value="expense" @selected(old('type',$item->type)=='expense')>Chi</option><option value="income" @selected(old('type',$item->type)=='income')>Thu</option></select></div>
      <div class="col"><label class="form-label">Số tiền (₫)</label><input type="number" name="amount" min="1" class="form-control" value="{{ old('amount', $item->amount) }}" required></div>
    </div>
    <div class="row mb-3">
      <div class="col"><label class="form-label">Danh mục</label><select name="category_id" class="form-select">
        @foreach($categories as $c)<option value="{{ $c->id }}" data-type="{{ $c->type }}" @selected(old('category_id',$item->category_id)==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
      <div class="col"><label class="form-label">Ví</label><select name="wallet_id" class="form-select">
        @foreach($wallets as $w)<option value="{{ $w->id }}" @selected(old('wallet_id',$item->wallet_id)==$w->id)>{{ $w->name }}</option>@endforeach</select></div>
    </div>
    <div class="mb-3"><label class="form-label">Chu kỳ</label><select name="frequency" class="form-select">
      @foreach(\App\Models\RecurringTransaction::FREQUENCIES as $k=>$v)<option value="{{ $k }}" @selected(old('frequency',$item->frequency)==$k)>{{ $v }}</option>@endforeach</select></div>
    <div class="row mb-3">
      <div class="col"><label class="form-label">Ngày bắt đầu</label><input type="date" name="start_date" class="form-control" value="{{ old('start_date', optional($item->start_date)->toDateString()) }}" required></div>
      <div class="col"><label class="form-label">Ngày kết thúc (nếu có)</label><input type="date" name="end_date" class="form-control" value="{{ old('end_date', optional($item->end_date)->toDateString()) }}"></div>
    </div>
    <button class="btn btn-primary">Lưu</button> <a href="{{ route('recurring.index') }}" class="btn btn-link">Hủy</a>
  </form>
</div>
@endsection
@push('scripts')
<script>
// chỉ hiện danh mục đúng với loại thu / chi đang chọn
const type = document.getElementById('type'), cat = document.querySelector('[name=category_id]');
function filterCats() {
  [...cat.options].forEach(o => o.hidden = o.dataset.type !== type.value);
  if (cat.selectedOptions[0]?.hidden) cat.value = [...cat.options].find(o => !o.hidden)?.value ?? '';
}
type.addEventListener('change', filterCats); filterCats();
</script>
@endpush
