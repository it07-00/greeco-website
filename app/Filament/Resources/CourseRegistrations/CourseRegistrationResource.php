<?php

namespace App\Filament\Resources\CourseRegistrations;

use App\Filament\Resources\CourseRegistrations\Pages\CreateCourseRegistration;
use App\Filament\Resources\CourseRegistrations\Pages\EditCourseRegistration;
use App\Filament\Resources\CourseRegistrations\Pages\ListCourseRegistrations;
use App\Filament\Resources\CourseRegistrations\Schemas\CourseRegistrationForm;
use App\Filament\Resources\CourseRegistrations\Tables\CourseRegistrationsTable;
use App\Models\CourseRegistration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CourseRegistrationResource extends Resource
{
    protected static ?string $model = CourseRegistration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Đăng ký khóa học';

    protected static ?string $modelLabel = 'Đăng ký khóa học';

    protected static ?string $pluralModelLabel = 'Đăng ký khóa học';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản lý đào tạo';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'company_name', 'tax_code', 'contact_name', 'contact_phone', 'contact_email', 'course.title'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var CourseRegistration $record */
        return array_filter([
            'Khóa học' => $record->course?->title,
            'Đơn vị / Liên hệ' => $record->company_name ?: $record->contact_name,
            'Điện thoại' => $record->contact_phone,
            'Trạng thái' => CourseRegistration::STATUSES[$record->status] ?? $record->status,
        ]);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('course:id,title');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', 'new')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return CourseRegistrationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CourseRegistrationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseRegistrations::route('/'),
            'create' => CreateCourseRegistration::route('/create'),
            'edit' => EditCourseRegistration::route('/{record}/edit'),
        ];
    }
}
