<?php

namespace App\Filament\Resources\CourseRegistrations\Schemas;

use App\Models\CourseRegistration;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CourseRegistrationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Trạng thái & Khóa học')
                    ->schema([
                        TextInput::make('code')
                            ->label('Mã đăng ký')
                            ->default(fn (): string => CourseRegistration::generateUniqueCode())
                            ->readOnly()
                            ->required()
                            ->maxLength(32),
                        Select::make('course_id')
                            ->label('Khóa học')
                            ->relationship('course', 'title')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('registration_type')
                            ->label('Hình thức đăng ký')
                            ->options(CourseRegistration::TYPES)
                            ->default('company')
                            ->live()
                            ->required(),
                        Select::make('source')
                            ->label('Nguồn đăng ký')
                            ->options([
                                'website' => 'Website / Trực tiếp',
                                'qr' => 'Quét mã QR',
                            ])
                            ->default('website')
                            ->required(),
                        Select::make('status')
                            ->label('Trạng thái xử lý')
                            ->options(CourseRegistration::STATUSES)
                            ->default('new')
                            ->required(),
                        Toggle::make('is_read')
                            ->label('Đã xử lý / Đã xem')
                            ->default(true),
                        Textarea::make('admin_notes')
                            ->label('Ghi chú nội bộ')
                            ->placeholder('Ghi chú lịch hẹn, hợp đồng, xuất hóa đơn, thanh toán...')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Thông tin đơn vị & Người liên hệ')
                    ->schema([
                        TextInput::make('company_name')
                            ->label('Tên công ty / Tổ chức')
                            ->placeholder('Để trống nếu đăng ký cá nhân')
                            ->required(fn (Get $get): bool => $get('registration_type') === 'company')
                            ->maxLength(191),
                        TextInput::make('tax_code')
                            ->label('Mã số thuế')
                            ->placeholder('VD: 0312345678')
                            ->maxLength(50),
                        Textarea::make('company_address')
                            ->label('Địa chỉ xuất hóa đơn')
                            ->placeholder('Địa chỉ trụ sở doanh nghiệp...')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                        TextInput::make('contact_name')
                            ->label('Người đại diện / Người liên hệ')
                            ->required()
                            ->maxLength(191),
                        TextInput::make('contact_job_title')
                            ->label('Chức vụ / Phòng ban')
                            ->placeholder('VD: Trưởng phòng Nhân sự / HSE')
                            ->maxLength(191),
                        TextInput::make('contact_phone')
                            ->label('Số điện thoại liên hệ')
                            ->tel()
                            ->required()
                            ->maxLength(50),
                        TextInput::make('contact_email')
                            ->label('Email liên hệ')
                            ->email()
                            ->required()
                            ->maxLength(191),
                        TextInput::make('invoice_email')
                            ->label('Email nhận hóa đơn / báo giá')
                            ->email()
                            ->maxLength(191),
                        TextInput::make('attendee_count')
                            ->label('Số lượng học viên (dự kiến / đã chốt)')
                            ->helperText('Với doanh nghiệp mới đăng ký là số lượng dự kiến để báo giá; khi chốt danh sách học viên bên dưới sẽ tự đồng bộ theo số người thực tế.')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->maxValue(200)
                            ->required(),
                        Textarea::make('consultation_question')
                            ->label('Câu hỏi / Yêu cầu tư vấn của học viên')
                            ->rows(3)
                            ->maxLength(5000)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Danh sách học viên chính thức (chốt sau báo giá)')
                    ->description('Khi doanh nghiệp mới gửi đăng ký báo giá, danh sách này để trống. Sau khi thống nhất báo giá, quản trị viên bổ sung thành phần tham dự chính thức tại đây.')
                    ->schema([
                        Repeater::make('attendees')
                            ->label('Học viên tham dự chính thức')
                            ->relationship()
                            ->schema([
                                TextInput::make('full_name')
                                    ->label('Họ và tên')
                                    ->required()
                                    ->maxLength(191),
                                TextInput::make('job_title')
                                    ->label('Chức vụ')
                                    ->maxLength(191),
                                TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->required()
                                    ->maxLength(191),
                                TextInput::make('phone')
                                    ->label('Số điện thoại')
                                    ->tel()
                                    ->required()
                                    ->maxLength(50),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->addActionLabel('+ Thêm học viên chính thức')
                            ->reorderable(false)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
