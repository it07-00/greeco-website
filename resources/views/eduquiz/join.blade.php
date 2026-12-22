@extends('eduquiz.layout', ['title' => 'Bài kiểm tra'])

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-9 col-lg-7 col-xl-6">
        <section class="card shadow-sm border rounded-3 join-card">
            <div class="card-body p-3 p-sm-4">
                <div class="text-center pb-3 mb-3 border-bottom">
                    @if ($room && $room->company_logo)
                        <div class="d-inline-flex align-items-center justify-content-center flex-wrap gap-3 p-2 px-3 mb-3 bg-light border rounded-3">
                            <img class="partner-logo-greeco" src="{{ asset('assets/images/logo-greeco-stacked.png') }}" alt="GREECO">
                            <span class="fw-bold text-secondary fs-5" aria-hidden="true">×</span>
                            <img class="partner-logo-company" src="{{ route('eduquiz.logo', $room->pin) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                        </div>
                    @endif
                    <h1 class="h3 fw-bold mb-2">Bài kiểm tra</h1>
                    @if ($room)
                        <p class="mb-0 text-dark">{{ $room->title }}@if($room->course_title) · <span class="text-muted">{{ $room->course_title }}</span>@endif</p>
                    @else
                        <p class="mb-0 text-muted">Nhập mã phòng 8 chữ số từ giảng viên để vào bài kiểm tra.</p>
                    @endif
                    @if ($room?->mode === 'self' && ! $room->finished_at)
                        <div class="alert alert-success py-2 px-3 mt-2 mb-0 small">
                            Thời gian làm bài: <strong>{{ $room->duration_seconds / 60 }} phút</strong> (tính khi bắt đầu) · Tối đa <strong>{{ $room->attempt_limit }} lượt</strong>
                        </div>
                    @endif
                </div>

                @if ($room?->finished_at)
                    <div class="alert alert-secondary mb-3">Phiên kiểm tra đã kết thúc.</div>
                    <a class="btn btn-outline-secondary w-100" href="{{ route('eduquiz.join') }}">Nhập mã phòng khác</a>
                @else
                    <form method="post" action="{{ $room ? route('eduquiz.room.join', $room->pin) : route('eduquiz.join.store') }}" class="d-flex flex-column gap-3">
                        @csrf
                        <div>
                            <label class="form-label fw-bold mb-1" for="join-pin">
                                Mã phòng (PIN 8 số) <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input id="join-pin" class="form-control form-control-lg text-center fw-bold pin-input" name="pin" value="{{ old('pin', $room?->pin) }}" placeholder="00000000" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="off" required @readonly($room)>
                        </div>

                        <div>
                            <label class="form-label fw-bold mb-1" for="join-name">
                                Họ và tên học viên <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input id="join-name" class="form-control" name="name" value="{{ old('name') }}" placeholder="Nguyễn Văn A" autocomplete="name" maxlength="150" required>
                        </div>

                        <div class="p-3 bg-light border rounded-3">
                            <div class="fw-bold mb-1">Thông tin liên hệ <span class="text-danger" aria-hidden="true">*</span></div>
                            <p class="text-muted small mb-2">Vui lòng nhập đầy đủ email và số điện thoại để hệ thống ghi nhận kết quả làm bài.</p>
                            <div class="row g-2">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small fw-bold mb-1" for="join-email">Email <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input id="join-email" type="email" class="form-control" name="email" value="{{ old('email') }}" placeholder="hocvien@example.com" autocomplete="email" maxlength="254" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small fw-bold mb-1" for="join-phone">Số điện thoại <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input id="join-phone" type="tel" class="form-control" name="phone" value="{{ old('phone') }}" placeholder="09xx xxx xxx" autocomplete="tel" maxlength="40" required>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label fw-bold mb-1" for="join-job-title">
                                Chức vụ <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input id="join-job-title" type="text" class="form-control" name="job_title" value="{{ old('job_title') }}" placeholder="VD: Chuyên viên ESG, Quản lý..." autocomplete="organization-title" maxlength="150" required>
                        </div>

                        @if ($room?->requires_invite)
                            <div>
                                <label class="form-label fw-bold mb-1" for="join-invite">
                                    Mã mời cá nhân <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input id="join-invite" class="form-control" name="invite" placeholder="Nhập mã mời từ giảng viên" autocomplete="off" maxlength="64" required aria-describedby="invite-hint">
                                <div id="invite-hint" class="form-text">Dùng đúng email hoặc số điện thoại mà giảng viên đã mời.</div>
                            </div>
                        @endif

                        @php
                            $agreementLines = array_values(array_filter(
                                array_map('trim', preg_split('/\R+/u', (string) $privacyAgreement) ?: []),
                                fn ($line) => $line !== ''
                            ));
                        @endphp
                        <div class="p-3 bg-light border rounded-3">
                            <div class="fw-bold mb-2">Thỏa thuận chia sẻ dữ liệu cá nhân</div>
                            <div class="agreement-body bg-white border rounded-3 p-2 px-3 mb-2 small" tabindex="0" aria-label="Nội dung thỏa thuận chia sẻ dữ liệu cá nhân">
                                @foreach ($agreementLines as $line)
                                    @if (preg_match('/^(\d+)\.\s*([^:]+:)\s*(.+)$/u', $line, $m))
                                        <div class="d-flex align-items-start gap-2 py-1 {{ !$loop->last ? 'border-bottom' : '' }}">
                                            <span class="badge bg-success flex-shrink-0 mt-1">{{ $m[1] }}</span>
                                            <p class="mb-0"><strong>{{ $m[2] }}</strong> {{ $m[3] }}</p>
                                        </div>
                                    @else
                                        <p class="mb-1">{{ $line }}</p>
                                    @endif
                                @endforeach
                            </div>
                            <div class="form-check bg-white border rounded-3 p-2 ps-4 m-0 d-flex align-items-start gap-2">
                                <input class="form-check-input ms-0 mt-1 flex-shrink-0" type="checkbox" id="join-consent" name="consent" value="1" required @checked(old('consent'))>
                                <label class="form-check-label small" for="join-consent">
                                    Tôi đã đọc, hiểu và đồng ý với <strong>Thỏa thuận chia sẻ dữ liệu cá nhân</strong> ở trên.
                                </label>
                            </div>
                        </div>

                        <button class="btn btn-success btn-lg w-100 d-inline-flex align-items-center justify-content-center gap-2 fw-bold" type="submit">
                            <span>Tham gia phòng thi</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </button>
                    </form>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
