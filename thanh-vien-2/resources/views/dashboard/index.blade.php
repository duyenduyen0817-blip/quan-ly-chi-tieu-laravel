@extends('layouts.app')
@section('content')
@php
  $fmt = fn($n) => number_format($n, 0, ',', '.') . ' ₫';
  $arrow = fn($v) => $v === null ? 'mới phát sinh' : ($v > 0 ? '▲ ' : ($v < 0 ? '▼ ' : '')) . abs($v) . '%';
@endphp
<div class="container py-4">
  <h3 class="mb-3">Tổng quan tài chính</h3>

  <form method="GET" class="row g-2 mb-4">
    <div class="col-md-3">
      <select name="period" class="form-select">
        @foreach(['day'=>'Hôm nay','week'=>'Tuần này','month'=>'Tháng này','year'=>'Năm nay','custom'=>'Tùy chọn (chọn ngày bên cạnh)'] as $k=>$v)
          <option value="{{ $k }}" @selected($period===$k)>{{ $v }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-3"><input type="date" name="from" class="form-control" value="{{ $from->toDateString() }}"></div>
    <div class="col-md-3"><input type="date" name="to" class="form-control" value="{{ $to->toDateString() }}"></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">Lọc</button></div>
  </form>

  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card text-bg-success"><div class="card-body"><small>Tổng thu nhập</small><h5>{{ $fmt($summary['income']) }}</h5></div></div></div>
    <div class="col-md-3"><div class="card text-bg-danger"><div class="card-body"><small>Tổng chi tiêu</small><h5>{{ $fmt($summary['expense']) }}</h5></div></div></div>
    <div class="col-md-3"><div class="card text-bg-primary"><div class="card-body"><small>Số dư ròng trong kỳ</small><h5>{{ $fmt($summary['net']) }}</h5></div></div></div>
    <div class="col-md-3"><div class="card text-bg-dark"><div class="card-body"><small>Tổng số dư các ví</small><h5>{{ $fmt($summary['wallet_total']) }}</h5></div></div></div>
    <div class="col-md-6"><div class="card"><div class="card-body"><small class="text-muted">Khoản chi lớn nhất</small>
      <h6 class="mb-0">{{ $summary['biggest'] ? $fmt($summary['biggest']->amount).' — '.($summary['biggest']->note ?: 'Không có ghi chú') : 'Chưa có dữ liệu' }}</h6></div></div></div>
    <div class="col-md-6"><div class="card"><div class="card-body"><small class="text-muted">Danh mục chi nhiều nhất</small>
      <h6 class="mb-0">{{ $summary['top_category'] ? $summary['top_category']->name.' ('.$fmt($summary['top_category']->total).')' : 'Chưa có dữ liệu' }}</h6></div></div></div>
  </div>

  <div class="card mb-4"><div class="card-body">
    <h6>So sánh tháng này với tháng trước</h6>
    <table class="table table-sm mb-0">
      <thead><tr><th></th><th>Tháng trước</th><th>Tháng này</th><th>Thay đổi</th></tr></thead>
      <tbody>
        <tr><td>Thu nhập</td><td>{{ $fmt($compare['previous']['income']) }}</td><td>{{ $fmt($compare['current']['income']) }}</td><td>{{ $arrow($compare['income_change']) }}</td></tr>
        <tr><td>Chi tiêu</td><td>{{ $fmt($compare['previous']['expense']) }}</td><td>{{ $fmt($compare['current']['expense']) }}</td><td>{{ $arrow($compare['expense_change']) }}</td></tr>
      </tbody>
    </table>
  </div></div>

  <div class="row g-3 mb-4">
    <div class="col-lg-5"><div class="card h-100"><div class="card-body"><h6>Cơ cấu chi tiêu theo danh mục</h6>
      <canvas id="pieChart"></canvas><p id="pieEmpty" class="text-muted text-center d-none mt-3">Chưa có dữ liệu chi tiêu trong kỳ này.</p></div></div></div>
    <div class="col-lg-7"><div class="card h-100"><div class="card-body"><h6>Thu – chi theo tháng</h6><canvas id="barChart"></canvas></div></div></div>
    <div class="col-12"><div class="card"><div class="card-body"><h6>Xu hướng chi tiêu theo ngày</h6><canvas id="lineChart" height="90"></canvas></div></div></div>
  </div>

  <div class="card"><div class="card-body">
    <div class="d-flex justify-content-between"><h6>Ngân sách tháng {{ now()->month }}/{{ now()->year }}</h6><a href="{{ route('budgets.index') }}">Quản lý</a></div>
    @forelse($budgets as $b)
      <div class="mb-2">
        <div class="d-flex justify-content-between"><span>{{ $b->budget->category->name }}</span><span class="text-{{ $b->color }}">{{ $b->label }} ({{ $b->percent }}%)</span></div>
        <div class="progress"><div class="progress-bar bg-{{ $b->color }}" style="width: {{ min($b->percent,100) }}%"></div></div>
      </div>
    @empty <p class="text-muted mb-0">Chưa thiết lập ngân sách.</p> @endforelse
  </div></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const vnd = v => new Intl.NumberFormat('vi-VN').format(v) + ' ₫';

// gửi cùng bộ lọc thời gian đang chọn → biểu đồ luôn khớp với dashboard
fetch("{{ route('dashboard.chart-data') }}" + window.location.search, {headers: {'Accept': 'application/json'}})
  .then(r => r.json()).then(d => {
    const total = d.pie.values.reduce((a, b) => a + b, 0);
    if (total === 0) {
      document.getElementById('pieChart').classList.add('d-none');
      document.getElementById('pieEmpty').classList.remove('d-none');
    } else {
      new Chart(document.getElementById('pieChart'), {type: 'doughnut',
        data: {labels: d.pie.labels, datasets: [{data: d.pie.values, backgroundColor: d.pie.colors}]},
        options: {plugins: {tooltip: {callbacks: {label: c => `${c.label}: ${vnd(c.raw)} (${(c.raw / total * 100).toFixed(1)}%)`}}}}});
    }

    new Chart(document.getElementById('barChart'), {type: 'bar',
      data: {labels: Array.from({length: 12}, (_, i) => 'T' + (i + 1)),
        datasets: [{label: 'Thu nhập', data: d.bar.income, backgroundColor: '#198754'},
                   {label: 'Chi tiêu', data: d.bar.expense, backgroundColor: '#dc3545'}]},
      options: {scales: {y: {beginAtZero: true}}, plugins: {tooltip: {callbacks: {label: c => `${c.dataset.label}: ${vnd(c.raw)}`}}}}});

    new Chart(document.getElementById('lineChart'), {type: 'line',
      data: {labels: d.line.labels, datasets: [{label: 'Chi tiêu', data: d.line.values, borderColor: '#dc3545', tension: .25}]},
      options: {scales: {y: {beginAtZero: true}}}});
  });
</script>
@endpush
