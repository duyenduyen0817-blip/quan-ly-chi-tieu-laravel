@extends('layouts.app')
@section('content')
@php $fmt = fn($n) => number_format($n, 0, ',', '.') . ' ₫'; @endphp
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Ngân sách tháng {{ $month }}/{{ $year }}</h3>
    <a href="{{ route('budgets.create') }}" class="btn btn-primary">+ Thêm ngân sách</a>
  </div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

  <form class="row g-2 mb-3" method="GET">
    <div class="col-auto"><select name="month" class="form-select">@for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($m==$month)>Tháng {{ $m }}</option>@endfor</select></div>
    <div class="col-auto"><input type="number" name="year" value="{{ $year }}" class="form-control"></div>
    <div class="col-auto"><button class="btn btn-outline-secondary">Xem</button></div>
  </form>

  @forelse($items as $i)
    <div class="card mb-3"><div class="card-body">
      <div class="d-flex justify-content-between">
        <h6>{{ $i->budget->category->name }} <span class="badge text-bg-{{ $i->color }}">{{ $i->label }}</span></h6>
        <div>
          <a href="{{ route('budgets.edit', $i->budget) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
          <form action="{{ route('budgets.destroy', $i->budget) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa ngân sách này?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Xóa</button></form>
        </div>
      </div>
      <div class="progress my-2" style="height:20px"><div class="progress-bar bg-{{ $i->color }}" style="width: {{ min($i->percent,100) }}%">{{ $i->percent }}%</div></div>
      <small>Đã chi <b>{{ $fmt($i->spent) }}</b> / {{ $fmt($i->budget->amount) }} — {{ $i->remaining >= 0 ? 'còn lại '.$fmt($i->remaining) : 'vượt '.$fmt(abs($i->remaining)) }}</small>
    </div></div>
  @empty
    <p class="text-muted">Chưa có ngân sách cho tháng này.</p>
  @endforelse
</div>
@endsection
