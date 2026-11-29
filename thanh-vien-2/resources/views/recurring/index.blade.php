@extends('layouts.app')
@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between mb-3"><h3>Giao dịch định kỳ</h3><a href="{{ route('recurring.create') }}" class="btn btn-primary">+ Thêm</a></div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Tên</th><th>Loại</th><th>Số tiền</th><th>Danh mục / Ví</th><th>Chu kỳ</th><th>Lần tới</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    @forelse($items as $r)
      <tr>
        <td>{{ $r->name }}</td>
        <td><span class="badge text-bg-{{ $r->type=='income' ? 'success':'danger' }}">{{ $r->type=='income' ? 'Thu':'Chi' }}</span></td>
        <td>{{ number_format($r->amount,0,',','.') }} ₫</td>
        <td>{{ $r->category->name }} / {{ $r->wallet->name }}</td>
        <td>{{ \App\Models\RecurringTransaction::FREQUENCIES[$r->frequency] }}</td>
        <td>{{ $r->next_run_date->format('d/m/Y') }}</td>
        <td>{{ $r->is_active ? 'Đang chạy' : 'Tạm dừng' }}</td>
        <td class="text-nowrap">
          <form action="{{ route('recurring.toggle', $r) }}" method="POST" class="d-inline">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">{{ $r->is_active ? 'Tạm dừng':'Kích hoạt' }}</button></form>
          <a href="{{ route('recurring.edit', $r) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
          <form action="{{ route('recurring.destroy', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa lịch này? (giao dịch đã tạo vẫn được giữ)')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Xóa</button></form>
        </td>
      </tr>
    @empty <tr><td colspan="8" class="text-center text-muted">Chưa có giao dịch định kỳ.</td></tr> @endforelse
    </tbody></table></div>
</div>
@endsection
