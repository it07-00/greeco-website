<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CourseCategories\CourseCategoryResource;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\DocumentResource;
use App\Filament\Resources\Galleries\GalleryResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\PostCategories\PostCategoryResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\ServiceCategories\ServiceCategoryResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Settings\SettingResource;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Document;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Services\GeminiTranslator;
use App\Support\ContentTranslations;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Livewire\Attributes\Computed;

class TranslationCoverageWidget extends TableWidget
{
    protected static ?int $sort = 11;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Tiến độ Song ngữ Việt / Anh (AI Gemini)')
            ->description(function (): string {
                $stats = $this->coverage;

                return "Hoàn thiện {$stats['translated_records']}/{$stats['total_records']} bản ghi ({$stats['overall_percent']}%) · Gemini AI · {$stats['api_keys_count']} khóa API · {$stats['active_model']}";
            })
            ->records(fn () => $this->coverage['modules'])
            ->paginated(false)->stackedOnMobile()
            ->recordUrl(fn (array $record) => $record['url'])
            ->columns([
                TextColumn::make('label')->label('Nội dung')->wrap(),
                TextColumn::make('total')->label('Tổng số')->numeric(),
                TextColumn::make('translated')->label('Đủ tiếng Anh')->numeric(),
                TextColumn::make('partial')->label('Dịch một phần')->numeric(),
                TextColumn::make('percent')->label('Hoàn thiện')->suffix('%')->badge()
                    ->color(fn ($state) => $state == 100 ? 'success' : 'warning'),
            ]);
    }

    /**
     * @return array{
     *     overall_percent: int,
     *     translated_records: int,
     *     total_records: int,
     *     api_keys_count: int,
     *     active_model: string,
     *     modules: list<array{label: string, translated: int, partial: int, total: int, percent: int, url: string}>
     * }
     */
    #[Computed]
    public function coverage(): array
    {
        $definitions = [
            ['label' => 'Khóa học', 'model' => 'Course', 'class' => Course::class, 'url' => CourseResource::getUrl('index')],
            ['label' => 'Bài viết', 'model' => 'Post', 'class' => Post::class, 'url' => PostResource::getUrl('index')],
            ['label' => 'Dịch vụ', 'model' => 'Service', 'class' => Service::class, 'url' => ServiceResource::getUrl('index')],
            ['label' => 'Dự án', 'model' => 'Project', 'class' => Project::class, 'url' => ProjectResource::getUrl('index')],
            ['label' => 'Trang tĩnh', 'model' => 'Page', 'class' => Page::class, 'url' => PageResource::getUrl('index')],
            ['label' => 'Văn bản & Tài liệu', 'model' => 'Document', 'class' => Document::class, 'url' => DocumentResource::getUrl('index')],
            ['label' => 'Chuyên gia', 'model' => 'TeamMember', 'class' => TeamMember::class, 'url' => TeamMemberResource::getUrl('index')],
            ['label' => 'Thư viện ảnh', 'model' => 'Gallery', 'class' => Gallery::class, 'url' => GalleryResource::getUrl('index')],
            ['label' => 'Danh mục khóa học', 'model' => 'CourseCategory', 'class' => CourseCategory::class, 'url' => CourseCategoryResource::getUrl('index')],
            ['label' => 'Danh mục dịch vụ', 'model' => 'ServiceCategory', 'class' => ServiceCategory::class, 'url' => ServiceCategoryResource::getUrl('index')],
            ['label' => 'Danh mục bài viết', 'model' => 'PostCategory', 'class' => PostCategory::class, 'url' => PostCategoryResource::getUrl('index')],
        ];

        $modules = [];
        $totalRecords = 0;
        $translatedRecords = 0;

        foreach ($definitions as $def) {
            $records = $def['class']::query()->get();
            $count = $records->count();
            $full = 0;
            $partial = 0;

            foreach ($records as $record) {
                $progress = ContentTranslations::translationProgress($record, $def['model']);
                if ($progress['total'] === 0 || $progress['translated'] >= $progress['total']) {
                    $full++;
                } elseif ($progress['translated'] > 0) {
                    $partial++;
                }
            }

            $percent = $count > 0 ? (int) round(($full / $count) * 100) : 100;
            $totalRecords += $count;
            $translatedRecords += $full;

            $modules[] = [
                'label' => $def['label'],
                'translated' => $full,
                'partial' => $partial,
                'total' => $count,
                'percent' => $percent,
                'url' => $def['url'],
            ];
        }

        // Settings coverage (only translatable text settings)
        $translatableSettings = Setting::query()->get()
            ->filter(fn (Setting $s) => ContentTranslations::isTranslatableSetting($s));
        $settingsTotal = $translatableSettings->count();
        $settingsTranslated = $translatableSettings->filter(fn (Setting $s) => filled($s->value_en))->count();

        $totalRecords += $settingsTotal;
        $translatedRecords += $settingsTranslated;

        $modules[] = [
            'label' => 'Cấu hình văn bản',
            'translated' => $settingsTranslated,
            'partial' => 0,
            'total' => $settingsTotal,
            'percent' => $settingsTotal > 0 ? (int) round(($settingsTranslated / $settingsTotal) * 100) : 100,
            'url' => SettingResource::getUrl('index'),
        ];

        $translator = app(GeminiTranslator::class);
        $models = $translator->getModels();

        return [
            'overall_percent' => $totalRecords > 0 ? (int) round(($translatedRecords / $totalRecords) * 100) : 100,
            'translated_records' => $translatedRecords,
            'total_records' => $totalRecords,
            'api_keys_count' => count($translator->getApiKeys()),
            'active_model' => $models[0] ?? 'gemini-3.5-flash-lite',
            'modules' => $modules,
        ];
    }
}
