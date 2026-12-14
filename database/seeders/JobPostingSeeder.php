<?php

namespace Database\Seeders;

use App\Models\JobPosting;
use Illuminate\Database\Seeder;

class JobPostingSeeder extends Seeder
{
    public function run(): void
    {
        $jobs = [
            [
                'title' => 'CHUYÊN VIÊN TƯ VẤN ESG & PHÁT TRIỂN BỀN VỮNG',
                'title_en' => 'ESG & SUSTAINABILITY CONSULTANT',
                'slug' => 'chuyen-vien-tu-van-esg-phat-trien-ben-vung',
                'status' => 'open',
                'quantity' => '02',
                'deadline' => now()->addMonths(3)->toDateString(),
                'salary' => 'Thỏa thuận theo năng lực',
                'work_type' => 'Toàn thời gian cố định',
                'experience' => 'Từ 2 năm kinh nghiệm',
                'gender' => 'Nam/Nữ',
                'education' => 'Đại học trở lên chuyên ngành Môi trường, Kinh tế, Quản trị',
                'department' => 'Phòng Tư vấn ESG & Kinh tế xanh',
                'location' => 'TP. Hồ Chí Minh',
                'description' => "1. Tham gia khảo sát, thu thập dữ liệu và đánh giá hiện trạng ESG tại doanh nghiệp, khu công nghiệp.\n2. Xây dựng lộ trình chuyển đổi xanh, báo cáo phát triển bền vững theo chuẩn GRI, ISSB/IFRS S1-S2.\n3. Phối hợp cùng Hội đồng Chuyên gia GREECO tư vấn giải pháp tối ưu hóa nguồn lực và tài chính xanh.\n4. Tham gia biên soạn tài liệu hướng dẫn, bài giảng chuyên đề cho các khóa đào tạo doanh nghiệp.",
                'requirements' => "• Tốt nghiệp Đại học trở lên các ngành Khoa học Môi trường, Kỹ thuật Môi trường, Kinh tế, Quản trị kinh doanh hoặc tương đương.\n• Có tối thiểu 02 năm kinh nghiệm trong lĩnh vực tư vấn ESG, báo cáo bền vững hoặc hệ thống quản lý môi trường.\n• Tư duy phân tích dữ liệu tốt, khả năng trình bày và soạn thảo báo cáo chuyên nghiệp.\n• Tiếng Anh đọc hiểu tài liệu chuyên ngành tốt (IELTS 6.0 trở lên là lợi thế).",
                'benefits' => "• Thu nhập cạnh tranh, thưởng theo hiệu quả dự án và thưởng cuối năm.\n• Làm việc trực tiếp cùng đội ngũ Giáo sư, Tiến sĩ và chuyên gia đầu ngành về Kinh tế xanh.\n• Được tài trợ tham gia các khóa đào tạo chứng chỉ quốc tế (ISO 14064, GRI, ESG).\n• Đầy đủ chế độ BHXH, BHYT, du lịch hằng năm và môi trường làm việc minh bạch, cởi mở.",
                'sort_order' => 1,
            ],
            [
                'title' => 'CHUYÊN VIÊN KIỂM KÊ KHÍ NHÀ KÍNH (ISO 14064)',
                'title_en' => 'GHG INVENTORY SPECIALIST (ISO 14064)',
                'slug' => 'chuyen-vien-kiem-ke-khi-nha-kinh-iso-14064',
                'status' => 'open',
                'quantity' => '03',
                'deadline' => now()->addMonths(4)->toDateString(),
                'salary' => 'Thỏa thuận theo năng lực',
                'work_type' => 'Toàn thời gian cố định',
                'experience' => 'Từ 1 - 2 năm kinh nghiệm',
                'gender' => 'Nam/Nữ',
                'education' => 'Đại học chuyên ngành Kỹ thuật Môi trường, Năng lượng, Hóa học',
                'department' => 'Ban Kiểm kê KNK & Trung hòa Carbon',
                'location' => 'TP. Hồ Chí Minh',
                'description' => "1. Thực hiện khảo sát hiện trường, thu thập số liệu hoạt động và tính toán phát thải khí nhà kính Phạm vi 1, 2, 3 theo ISO 14064-1:2018 & GHG Protocol.\n2. Lập báo cáo kiểm kê khí nhà kính cấp cơ sở theo Nghị định 06/2022/NĐ-CP và báo cáo CBAM cho doanh nghiệp xuất khẩu.\n3. Đề xuất kế hoạch giảm nhẹ phát thải khí nhà kính và lộ trình hướng tới Net Zero.\n4. Hỗ trợ giải trình kỹ thuật trong quá trình thẩm định báo cáo kiểm kê.",
                'requirements' => "• Tốt nghiệp Đại học các ngành Kỹ thuật Môi trường, Năng lượng tái tạo, Công nghệ Hóa học hoặc lĩnh vực liên quan.\n• Thành thạo Excel và có kiến thức về hệ số phát thải IPCC, ISO 14064-1, ISO 14067 là lợi thế lớn.\n• Cẩn thận, trung thực với số liệu, sẵn sàng đi công tác khảo sát tại nhà máy/KCN.\n• Ứng viên mới ra trường có nền tảng tốt và đam mê lĩnh vực Carbon vẫn được xem xét đào tạo.",
                'benefits' => "• Mức lương hấp dẫn + phụ cấp công tác và thưởng dự án.\n• Lộ trình phát triển rõ ràng lên Chuyên gia kiểm kê trưởng / Trưởng nhóm dự án.\n• Được đào tạo chuyên sâu về ISO 14064, ISO 14067, CBAM và thị trường tín chỉ Carbon.\n• Môi trường nghiên cứu - ứng dụng năng động, tôn trọng sáng kiến cá nhân.",
                'sort_order' => 2,
            ],
            [
                'title' => 'CHUYÊN VIÊN ĐIỀU PHỐI ĐÀO TẠO & HỘI THẢO',
                'title_en' => 'TRAINING & EVENT COORDINATOR',
                'slug' => 'chuyen-vien-dieu-phoi-dao-tao-hoi-thao',
                'status' => 'open',
                'quantity' => '01',
                'deadline' => now()->addMonths(2)->toDateString(),
                'salary' => 'Thỏa thuận theo năng lực',
                'work_type' => 'Toàn thời gian cố định',
                'experience' => 'Từ 1 năm kinh nghiệm',
                'gender' => 'Nam/Nữ',
                'education' => 'Cao đẳng / Đại học các ngành Quản trị, Truyền thông, Giáo dục',
                'department' => 'Trung tâm Đào tạo & Bồi dưỡng GREECO',
                'location' => 'TP. Hồ Chí Minh',
                'description' => "1. Điều phối kế hoạch tổ chức các khóa đào tạo trực tiếp/trực tuyến về Kiểm kê KNK, ESG, EPR, HSE cho doanh nghiệp.\n2. Chăm sóc học viên, hỗ trợ giảng viên chuẩn bị học liệu, cấp chứng nhận và quản lý hồ sơ lớp học.\n3. Phối hợp tổ chức các hội thảo khoa học, diễn đàn doanh nghiệp xanh cùng các Khu công nghiệp và đối tác.\n4. Cập nhật nội dung lịch khai giảng và thông tin khóa học lên website, fanpage của Viện.",
                'requirements' => "• Có tối thiểu 01 năm kinh nghiệm điều phối đào tạo, tổ chức sự kiện hoặc chăm sóc khách hàng B2B.\n• Kỹ năng giao tiếp tốt, tác phong chuyên nghiệp, xử lý tình huống linh hoạt.\n• Thành thạo tin học văn phòng và các nền tảng học trực tuyến (Zoom, Teams, Google Workspace).\n• Tinh thần trách nhiệm cao, yêu thích các hoạt động cộng đồng và phát triển bền vững.",
                'benefits' => "• Thu nhập ổn định kèm thưởng KPI và thưởng theo khóa học/sự kiện.\n• Cơ hội mở rộng mạng lưới kết nối với lãnh đạo doanh nghiệp, hiệp hội và các chuyên gia.\n• Được tham gia miễn phí toàn bộ các chương trình đào tạo chuyên môn do Viện tổ chức.\n• Chính sách phúc lợi đầy đủ theo quy định pháp luật và văn hóa nội bộ gắn kết.",
                'sort_order' => 3,
            ],
        ];

        foreach ($jobs as $job) {
            JobPosting::query()->updateOrCreate(
                ['slug' => $job['slug']],
                $job
            );
        }
    }
}
