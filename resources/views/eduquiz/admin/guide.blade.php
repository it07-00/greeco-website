@extends('eduquiz.layout', ['title' => 'Quy trình', 'staff' => true])

@section('content')
<header class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Quy trình tạo đề và tổ chức thi</h1>
        <p class="text-muted small mb-0">Hướng dẫn từng bước từ chuẩn bị ngân hàng câu hỏi đến xuất báo cáo kết quả.</p>
    </div>
    <a class="btn btn-sm btn-success align-self-start align-self-sm-center" href="{{ versioned_asset('assets/eduquiz/huong-dan-eduquiz.pdf') }}" download>Tải hướng dẫn PDF</a>
</header>

<section class="card shadow-sm border rounded-3" aria-labelledby="guide-steps-heading">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0" id="guide-steps-heading">Các bước thực hiện</h2>
    </div>
    <ol class="list-group list-group-flush mb-0 ps-0">
        <li class="list-group-item p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-3">
                <span class="badge bg-success fs-6 px-2 py-2">01</span>
                <div>
                    <h3 class="h6 fw-bold mb-1">Chuẩn bị ngân hàng câu hỏi</h3>
                    <p class="text-muted small mb-0">Soạn câu hỏi trực tiếp hoặc nhập hàng loạt từ tệp Excel/CSV theo tệp mẫu. Mỗi câu hỏi cần từ <strong>2 đến 6 phương án</strong> và ít nhất <strong>1 đáp án đúng</strong>.</p>
                </div>
            </div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="{{ route('eduquiz.staff.questions') }}">Ngân hàng câu hỏi →</a>
        </li>
        <li class="list-group-item p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-3">
                <span class="badge bg-success fs-6 px-2 py-2">02</span>
                <div>
                    <h3 class="h6 fw-bold mb-1">Lập và sắp xếp bộ đề thi</h3>
                    <p class="text-muted small mb-0">Nhập tên bộ đề, gắn vào khóa đào tạo GREECO nếu cần. Chọn từng câu hỏi rồi bấm <strong>Thêm vào đề</strong>, dùng <strong>Lên</strong> / <strong>Xuống</strong> / <strong>Bỏ</strong> để sắp xếp thứ tự, sau đó bấm <strong>Lưu bộ đề</strong>.</p>
                </div>
            </div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="{{ route('eduquiz.staff.quizzes.edit') }}">Tạo bộ đề →</a>
        </li>
        <li class="list-group-item p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-3">
                <span class="badge bg-success fs-6 px-2 py-2">03</span>
                <div>
                    <h3 class="h6 fw-bold mb-1">Tạo phòng thi và mời học viên</h3>
                    <p class="text-muted small mb-0">Chọn bộ đề và hình thức thi. Với hình thức <strong>Tự làm bài</strong>, thiết lập thời lượng và số lượt tối đa. Sau khi tạo phiên, chia sẻ liên kết, mã QR hoặc mã PIN 8 số (hoặc tạo mã mời cá nhân nếu phòng yêu cầu).</p>
                </div>
            </div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="{{ route('eduquiz.staff.rooms') }}">Phòng thi →</a>
        </li>
        <li class="list-group-item p-3">
            <div class="d-flex align-items-start gap-3">
                <span class="badge bg-success fs-6 px-2 py-2">04</span>
                <div class="flex-grow-1">
                    <h3 class="h6 fw-bold mb-2">Tổ chức và điều hành thi</h3>
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <div class="p-2 px-3 bg-light border rounded-3 h-100">
                                <strong class="text-success small d-block mb-1">Thi trực tiếp (Live)</strong>
                                <p class="text-muted small mb-0">Giảng viên bấm <strong>Bắt đầu</strong>, điều khiển từng câu (Tạm dừng, Khóa câu, Hiện đáp án, Chuyển câu) và bấm <strong>Kết thúc phiên</strong> để chốt điểm.</p>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="p-2 px-3 bg-light border rounded-3 h-100">
                                <strong class="text-success small d-block mb-1">Tự làm bài (Self-paced)</strong>
                                <p class="text-muted small mb-0">Học viên chủ động làm từng câu và nộp bài trong thời gian quy định. Hệ thống tự lưu lựa chọn và tự động chốt bài khi hết giờ.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </li>
        <li class="list-group-item p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-3">
                <span class="badge bg-success fs-6 px-2 py-2">05</span>
                <div>
                    <h3 class="h6 fw-bold mb-1">Theo dõi và xuất báo cáo kết quả</h3>
                    <p class="text-muted small mb-0">Lọc kết quả theo khóa đào tạo, phiên thi hoặc khoảng ngày. Bấm vào tên học viên để xem chi tiết từng câu trả lời, sau đó xuất báo cáo <strong>Excel</strong> hoặc <strong>PDF</strong>.</p>
                </div>
            </div>
            <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="{{ route('eduquiz.staff.results') }}">Kết quả và thống kê →</a>
        </li>
    </ol>
</section>
@endsection
