<?php

namespace App\Filament\Resources\QaQuestions\Schemas;

use App\Models\QaQuestion;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class QaQuestionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin doanh nghiệp & Câu hỏi')
                    ->schema([
                        TextInput::make('code')
                            ->label('Mã câu hỏi')
                            ->default(fn (): string => 'HD-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)))
                            ->required()
                            ->maxLength(32)
                            ->unique(ignoreRecord: true),
                        Select::make('topic')
                            ->label('Chủ đề')
                            ->options(QaQuestion::TOPICS)
                            ->default('ghg_inventory')
                            ->required(),
                        TextInput::make('sender_name')
                            ->label('Người gửi')
                            ->required()
                            ->maxLength(191),
                        TextInput::make('company_name')
                            ->label('Doanh nghiệp / Tổ chức')
                            ->maxLength(191),
                        TextInput::make('industrial_park')
                            ->label('Khu công nghiệp (KCN)')
                            ->placeholder('Nhập tên Khu công nghiệp / Cụm công nghiệp...')
                            ->maxLength(191),
                        TextInput::make('phone')
                            ->label('Số điện thoại / Zalo')
                            ->maxLength(50),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(191),
                        TextInput::make('title')
                            ->label('Tiêu đề câu hỏi')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('question')
                            ->label('Nội dung câu hỏi chi tiết')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Giải đáp của Chuyên gia GREECO')
                    ->schema([
                        Textarea::make('answer')
                            ->label('Nội dung trả lời')
                            ->rows(6)
                            ->placeholder('Nhập nội dung giải đáp chuyên môn của GREECO...')
                            ->columnSpanFull(),
                        TextInput::make('answered_by')
                            ->label('Chuyên gia / Đơn vị trả lời')
                            ->default('Hội đồng Chuyên gia GREECO')
                            ->maxLength(191),
                        DateTimePicker::make('answered_at')
                            ->label('Thời điểm trả lời')
                            ->seconds(false),
                        Select::make('status')
                            ->label('Trạng thái')
                            ->options(QaQuestion::STATUSES)
                            ->default('pending')
                            ->required(),
                        Toggle::make('is_public')
                            ->label('Hiển thị công khai trên trang /hoi-dap')
                            ->helperText('Bật để hiển thị câu hỏi & giải đáp công khai cho các DN khác tham khảo (SĐT và Email luôn được ẩn).')
                            ->default(false),
                        Toggle::make('is_featured')
                            ->label('Ghim câu hỏi nổi bật lên đầu')
                            ->default(false),
                        Textarea::make('admin_notes')
                            ->label('Ghi chú nội bộ')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
