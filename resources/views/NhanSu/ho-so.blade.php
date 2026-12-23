<form method="POST" enctype="multipart/form-data" class="form-row align-items-end"
      action="{{ route('nhansu.quan-ly-nhan-vien.documents.store', ['id' => $item->Id, ...$filters]) }}">
    @csrf
    <div class="form-group col-md-6 col-xl-3">
        <label for="loai">Loại hồ sơ</label>
        <select class="form-control" id="loai" name="loai_ho_so" required>
            <option value="">Chọn loại hồ sơ</option>
            @foreach ($loaiHoSo as $type)
                <option value="{{ $type }}" @selected(old('loai_ho_so') === $type)>{{ $type }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-6 col-xl-3">
        <label for="ghi_chu">Ghi chú (tên hồ sơ)</label>
        <input type="text" class="form-control" id="ghi_chu" name="ghi_chu" maxlength="200"
               value="{{ old('ghi_chu') }}" placeholder="Để trống để dùng tên tệp">
    </div>
    <div class="form-group col-md-6 col-xl-4">
        <label for="tep">Giấy tờ (PDF, JPG, PNG · tối đa 10 MB)</label>
        <input type="file" class="form-control-file" id="tep" name="tep" accept=".pdf,.jpg,.jpeg,.png" required>
    </div>
    <div class="form-group col-md-6 col-xl-2">
        <button class="btn btn-navy">Thêm hồ sơ</button>
    </div>
</form>
<div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>Loại hồ sơ</th><th>Tên hồ sơ</th><th>Ngày tải lên</th><th>Thao tác</th></tr></thead>
        <tbody>
        @forelse ($documents as $doc)
            <tr>
                <td>{{ $doc->LoaiHoSo }}</td>
                <td class="text-break">
                    {{ $doc->TenHoSo ?? $doc->TenTep }}
                    @if ($doc->TenHoSo !== null)
                        <small class="d-block text-muted">{{ $doc->TenTep }}</small>
                    @endif
                </td>
                <td>{{ date('d/m/Y H:i', strtotime($doc->NgayTao)) }}</td>
                <td class="text-nowrap">
                    <a href="{{ route('nhansu.quan-ly-nhan-vien.documents.download', [$item->Id, $doc->Id]) }}">Tải xuống</a>
                    <form class="d-inline ml-2" method="POST"
                          action="{{ route('nhansu.quan-ly-nhan-vien.documents.destroy', ['id' => $item->Id, 'document' => $doc->Id, ...$filters]) }}"
                          data-file="{{ $doc->TenHoSo ?? $doc->TenTep }}"
                          onsubmit="return confirm('Xóa vĩnh viễn tệp «' + this.dataset.file + '»? Thao tác này không thể hoàn tác.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-muted text-center">Chưa có hồ sơ.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
