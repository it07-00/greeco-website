@extends('eduquiz.layout', ['title' => 'Bài kiểm tra'])

@section('content')
<section class="card join-card">
    <div class="join-hero">
        @if ($room && ($room->company_logo || $room->company_name))
            <div class="partner-banner">
                <div class="partner-logos">
                    <img class="partner-logo-greeco" src="{{ asset('assets/images/logo-emblem-cropped.png') }}" width="48" height="48" alt="GREECO">
                    @if ($room->company_logo)
                        <span class="partner-sep" aria-hidden="true">×</span>
                        <img class="partner-logo-company" src="{{ route('eduquiz.logo', $room->pin) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                    @endif
                </div>
                @if ($room->company_name)
                    <p class="partner-label">Chương trình đào tạo riêng cho <strong>{{ $room->company_name }}</strong></p>
                @endif
            </div>
        @endif
        <h1>Bài kiểm tra</h1>
        @if ($room)
            <p class="join-subtitle">{{ $room->title }}@if($room->course_title) · <span>{{ $room->course_title }}</span>@endif</p>
        @else
            <p class="join-subtitle">Nhập mã phòng 8 chữ số từ giảng viên để vào bài kiểm tra.</p>
        @endif
        @if ($room?->mode === 'self' && ! $room->finished_at)
            <div class="join-meta-pills" aria-label="Thông tin bài kiểm tra">
                <span class="join-meta-pill">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    Thời gian: <strong>{{ $room->duration_seconds / 60 }} phút</strong> (tính khi bắt đầu)
                </span>
                <span class="join-meta-pill">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 2l4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/></svg>
                    Tối đa: <strong>{{ $room->attempt_limit }} lượt</strong>
                </span>
            </div>
        @endif
    </div>

    @if ($room?->finished_at)
        <p class="notice">Phiên kiểm tra đã kết thúc.</p>
        <div class="actions">
            <a class="button quiet block" href="{{ route('eduquiz.join') }}">Nhập mã phòng khác</a>
        </div>
    @else
        <form method="post" action="{{ $room ? route('eduquiz.room.join', $room->pin) : route('eduquiz.join.store') }}" class="stack join-form">
            @csrf
            <label>
                <span class="label-row">
                    <span>Mã phòng (PIN 8 số) <span class="req-mark" aria-hidden="true">*</span></span>
                    @if ($room)
                        <span class="label-badge">Đã điền tự động</span>
                    @endif
                </span>
                <input class="pin-input" name="pin" value="{{ old('pin', $room?->pin) }}" placeholder="00000000" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="off" required @readonly($room)>
            </label>

            <label>
                <span>Họ và tên học viên <span class="req-mark" aria-hidden="true">*</span></span>
                <input name="name" value="{{ old('name') }}" placeholder="Nguyễn Văn A" autocomplete="name" maxlength="150" required>
            </label>

            <fieldset class="stack contact-fieldset">
                <div class="contact-fieldset-head">
                    <span class="contact-fieldset-title">Thông tin liên hệ <span class="req-mark" aria-hidden="true">*</span></span>
                    <span class="label-badge neutral">Cần ít nhất 1 trong 2</span>
                </div>
                <p class="field-hint">Nhập email hoặc số điện thoại (hoặc cả hai) để hệ thống ghi nhận kết quả làm bài.</p>
                <div class="field-grid">
                    <label>Email
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="hocvien@example.com" autocomplete="email" maxlength="254">
                    </label>
                    <label>Số điện thoại
                        <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="09xx xxx xxx" autocomplete="tel" maxlength="40">
                    </label>
                </div>
            </fieldset>

            <label>
                <span class="label-row">
                    <span>Chức vụ</span>
                    <span class="opt-tag">Không bắt buộc</span>
                </span>
                <input type="text" name="job_title" value="{{ old('job_title') }}" placeholder="VD: Chuyên viên ESG, Quản lý..." autocomplete="organization-title" maxlength="150">
            </label>

            @if ($room?->requires_invite)
                <label>
                    <span>Mã mời cá nhân <span class="req-mark" aria-hidden="true">*</span></span>
                    <input name="invite" placeholder="Nhập mã mời từ giảng viên" autocomplete="off" maxlength="64" required aria-describedby="invite-hint">
                </label>
                <p id="invite-hint" class="field-hint">Dùng đúng email hoặc số điện thoại mà giảng viên đã mời.</p>
            @endif

            @php
                $agreementLines = array_values(array_filter(
                    array_map('trim', preg_split('/\R+/u', (string) $privacyAgreement) ?: []),
                    fn ($line) => $line !== ''
                ));
            @endphp
            <div class="agreement-box">
                <div class="agreement-head">
                    <span class="agreement-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <strong>Thỏa thuận chia sẻ dữ liệu cá nhân</strong>
                    </span>
                    <span class="agreement-badge">Lưu giữ {{ $retentionDays }} ngày</span>
                </div>
                <div class="agreement-body" tabindex="0" aria-label="Nội dung thỏa thuận chia sẻ dữ liệu cá nhân">
                    <div class="agreement-clauses">
                        @foreach ($agreementLines as $line)
                            @if (preg_match('/^(\d+)\.\s*([^:]+:)\s*(.+)$/u', $line, $m))
                                <div class="agreement-item">
                                    <span class="agreement-num" aria-hidden="true">{{ $m[1] }}</span>
                                    <p class="agreement-text"><strong>{{ $m[2] }}</strong> {{ $m[3] }}</p>
                                </div>
                            @else
                                <p class="agreement-text">{{ $line }}</p>
                            @endif
                        @endforeach
                    </div>
                </div>
                <label class="checkbox privacy-check">
                    <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                    <span>Tôi đã đọc, hiểu và đồng ý với <strong>Thỏa thuận chia sẻ dữ liệu cá nhân</strong> ở trên.</span>
                </label>
            </div>

            <button class="button primary block join-submit" type="submit">
                <span>Tham gia phòng thi</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </button>
        </form>
    @endif
</section>
@endsection
