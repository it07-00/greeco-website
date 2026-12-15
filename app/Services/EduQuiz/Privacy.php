<?php

namespace App\Services\EduQuiz;

use App\Models\EduQuiz\Attempt;
use App\Models\EduQuiz\Room;
use Illuminate\Support\Facades\DB;

class Privacy
{
    public function days(): int
    {
        return (int) (DB::table('eduquiz_settings')->where('id', 1)->value('retention_days') ?? 365);
    }

    public function rawAgreement(): ?string
    {
        $value = DB::table('eduquiz_settings')->where('id', 1)->value('privacy_agreement');

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    public function agreement(?string $companyName = null): string
    {
        $days = $this->days();
        $custom = $this->rawAgreement();

        if ($custom !== null) {
            $text = str_replace(
                ['{retention_days}', '{company_name}'],
                [(string) $days, $companyName ?: 'đơn vị tổ chức đào tạo'],
                $custom,
            );

            return trim($text);
        }

        return $this->defaultAgreement($companyName, $days);
    }

    public function defaultAgreement(?string $companyName = null, ?int $days = null): string
    {
        $days ??= $this->days();

        $partnerLine = $companyName
            ? "Chia sẻ dữ liệu với đối tác tổ chức: Vì phiên kiểm tra này được tổ chức riêng cho {$companyName}, thông tin tham gia và kết quả bài làm của bạn có thể được chia sẻ với bộ phận nhân sự/đào tạo của {$companyName} để phục vụ đánh giá nội bộ."
            : 'Chia sẻ dữ liệu: Thông tin tham gia và kết quả chỉ được chia sẻ với giảng viên phụ trách, quản trị viên đào tạo của GREECO và đơn vị tổ chức khóa học (nếu có). GREECO không bán hoặc chia sẻ dữ liệu cá nhân cho bên thứ ba vì mục đích thương mại.';

        return implode("\n", [
            '1. Dữ liệu cá nhân thu thập: Họ và tên, thông tin liên hệ (email hoặc số điện thoại, hoặc cả hai), chức vụ (nếu cung cấp), câu trả lời, thời gian làm bài và kết quả bài kiểm tra.',
            '2. Mục đích sử dụng: Ghi nhận lượt tham gia, chấm điểm, thống kê chất lượng đào tạo, cấp chứng nhận/báo cáo kết quả học tập.',
            '3. '.$partnerLine,
            "4. Thời hạn lưu giữ và bảo mật: Thông tin định danh cá nhân được lưu giữ tối đa {$days} ngày kể từ khi phiên kiểm tra kết thúc, sau đó hệ thống tự động ẩn danh (chỉ giữ lại dữ liệu điểm số và đáp án ở dạng ẩn danh phục vụ thống kê).",
            '5. Quyền của học viên: Bạn có quyền yêu cầu giải thích, chỉnh sửa hoặc đề nghị ẩn danh sớm dữ liệu cá nhân thông qua quản trị viên đào tạo GREECO.',
        ]);
    }

    public function anonymize(Room $room): void
    {
        DB::transaction(function () use ($room) {
            $room = Room::withTrashed()->lockForUpdate()->findOrFail($room->id);
            abort_unless($room->finished_at, 409, 'Hãy kết thúc phiên thi trước khi ẩn danh.');
            if ($room->anonymized_at) {
                return;
            }

            Attempt::whereIn('participant_id', $room->participants()->select('id'))->update(['token_hash' => null]);
            $room->participants()->update([
                'name' => 'Học viên đã ẩn danh',
                'email' => null,
                'phone' => null,
                'job_title' => null,
                'company' => null,
            ]);
            DB::table('eduquiz_invitations')->where('session_id', $room->id)->delete();
            $room->update(['anonymized_at' => now()]);
        }, 3);
    }

    public function anonymizeDue(): void
    {
        Room::withTrashed()->whereNull('anonymized_at')->where('finished_at', '<=', now()->subDays($this->days()))
            ->eachById(fn (Room $room) => $this->anonymize($room));
    }
}
