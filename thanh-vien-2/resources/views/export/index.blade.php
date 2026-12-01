@extends('layouts.app')
@section('content')
<div class="container py-4" style="max-width:700px">
  <h3>Xuất dữ liệu & báo cáo</h3>
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
  <form method="GET">
    <div class="row g-3 mb-3">
      <div class="col-md-6"><label class="form-label">Từ ngày</label><input type="date" name="from" class="form-control"></div>
      <div class="col-md-6"><label class="form-label">Đến ngày</label><input type="date" name="to" class="form-control"></div>
      <div class="col-md-4"><label class="form-label">Loại</label><select name="type" class="form-select"><option value="">Tất cả</option><option value="income">Thu</option><option value="expense">Chi</option></select></div>
      <div class="col-md-4"><label class="form-label">Danh mục</label><select name="category_id" class="form-select"><option value="">Tất cả</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
      <div class="col-md-4"><label class="form-label">Ví</label><select name="wallet_id" class="form-select"><option value="">Tất cả</option>@foreach($wallets as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <button formaction="{{ route('export.transactions') }}" name="format" value="xlsx" class="btn btn-success">Giao dịch (Excel)</button>
      <button formaction="{{ route('export.transactions') }}" name="format" value="csv" class="btn btn-outline-success">Giao dịch (CSV)</button>
      <button formaction="{{ route('export.report') }}" class="btn btn-primary">Báo cáo thu chi (Excel)</button>
    </div>
  </form>
</div>
@endsection
