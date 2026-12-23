<form id="thong-tin" method="POST"
      action="{{ route('nhansu.quan-ly-nhan-vien.update', $item->Id) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="tu_khoa_loc" value="{{ $filters['tu_khoa'] }}">
    <input type="hidden" name="loai_loc" value="{{ $filters['loai'] }}">
    <input type="hidden" name="thoi_han_loc" value="{{ $filters['thoi_han'] }}">
    <div class="form-row">
        <div class="form-group col-md-6">
            <label>Họ tên <span class="text-danger">*</span></label>
            <input type="text" name="ho_ten" id="sua-ho-ten" class="form-control form-control-sm" maxlength="200" required
                   value="{{ old('ho_ten', $item->HoTen) }}">
        </div>
        <div class="form-group col-md-3">
            <label>Ngày sinh</label>
            <input type="date" name="ngay_sinh" id="sua-ngay-sinh" class="form-control form-control-sm"
                   value="{{ old('ngay_sinh', $item->NgaySinh?->format('Y-m-d')) }}">
        </div>
        <div class="form-group col-md-3">
            <label>CCCD</label>
            <input type="text" name="cccd" id="sua-cccd" class="form-control form-control-sm" maxlength="20"
                   value="{{ old('cccd', $item->CCCD) }}">
        </div>
        <div class="form-group col-md-12">
            <label>Địa chỉ</label>
            <input type="text" name="dia_chi" id="sua-dia-chi" class="form-control form-control-sm" maxlength="500"
                   value="{{ old('dia_chi', $item->DiaChi) }}">
        </div>
        <div class="form-group col-md-3">
            <label>Ngày HĐ thử việc</label>
            <input type="date" name="ngay_hd_thu_viec" id="sua-hd-thu" class="form-control form-control-sm"
                   value="{{ old('ngay_hd_thu_viec', $item->NgayHdThuViec?->format('Y-m-d')) }}">
        </div>
        <div class="form-group col-md-3">
            <label>Số HĐ thử việc</label>
            <input type="text" name="so_hd_thu_viec" id="sua-so-hd-thu" class="form-control form-control-sm" maxlength="100"
                   value="{{ old('so_hd_thu_viec', $item->SoHdThuViec) }}">
        </div>
        <div class="form-group col-md-3">
            <label>Ngày HĐ chính thức</label>
            <input type="date" name="ngay_hd_chinh_thuc" id="sua-hd-chinh" class="form-control form-control-sm"
                   value="{{ old('ngay_hd_chinh_thuc', $item->NgayHdChinhThuc?->format('Y-m-d')) }}">
        </div>
        <div class="form-group col-md-3">
            <label>Số HĐ chính thức</label>
            <input type="text" name="so_hd_chinh_thuc" id="sua-so-hd-chinh" class="form-control form-control-sm" maxlength="100"
                   value="{{ old('so_hd_chinh_thuc', $item->SoHdChinhThuc) }}">
        </div>
        <div class="form-group col-md-3">
            <label>Thời hạn</label>
            <select name="co_thoi_han" id="sua-thoi-han" class="form-control form-control-sm">
                <option value="0" @selected(!old('co_thoi_han', $item->CoThoiHan))>Không</option>
                <option value="1" @selected(old('co_thoi_han', $item->CoThoiHan))>Có</option>
            </select>
        </div>
        <div class="form-group col-md-3">
            <label>Nhân viên <span class="text-danger">*</span></label>
            <select name="loai_nhan_vien" id="sua-loai" class="form-control form-control-sm" required>
                @foreach ($loaiOptions as $ma => $ten)
                    <option value="{{ $ma }}" @selected(old('loai_nhan_vien', $item->LoaiNhanVien) === $ma)>{{ $ten }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <button class="btn btn-navy">Lưu thông tin</button>
</form>
