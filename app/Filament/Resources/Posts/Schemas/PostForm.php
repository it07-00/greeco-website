<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\Post;
use App\Support\ContentTranslations;
use App\Support\OptimizedImageUpload;
use App\Support\PublicSlug;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('PostTabs')
                    ->tabs([
                        self::mainInformationTab(),
                        self::contentTab(),
                        self::imageTab(),
                        self::seoTab(),
                        self::statusTab(),
                    ])
                    ->columnSpanFull(),
                ContentTranslations::section('Post'),
            ]);
    }

    private static function mainInformationTab(): Tab
    {
        return Tab::make('Thông tin chính')->columns(2)
            ->schema([
                TextInput::make('title')->columnSpanFull()
                    ->label('Tiêu đề bài viết')
                    ->required()
                    ->maxLength(191)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, ?Post $record): void {
                        $oldSlug = Str::slug($old ?? '');
                        $currentSlug = $get('slug');

                        if (blank($currentSlug) || (! $record?->is_published && $currentSlug === $oldSlug)) {
                            $set('slug', Str::slug($state ?? ''));
                        }
                    }),
                PublicSlug::configure(TextInput::make('slug'), Post::class)
                    ->label('Slug')
                    ->required()
                    ->dehydrateStateUsing(fn (?string $state) => Str::slug($state ?? ''))
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? '')))
                    ->live(onBlur: true),
                Select::make('post_category_id')
                    ->label('Danh mục bài viết')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                Textarea::make('excerpt')->columnSpanFull()
                    ->label('Mô tả ngắn/Trích dẫn')
                    ->maxLength(191)
                    ->rows(3)
                    ->live(onBlur: true),
                TagsInput::make('tags')
                    ->label('Thẻ (Tags)')
                    ->placeholder('Nhập tag và ấn Enter')
                    ->live(onBlur: true)
                    ->columnSpanFull(),
            ]);
    }

    private static function contentTab(): Tab
    {
        return Tab::make('Nội dung')->columns(['xl' => 4])
            ->schema([
                Select::make('content_type')
                    ->label('Hình thức thể hiện nội dung')
                    ->options([
                        'text' => 'Bài viết văn bản thông thường',
                        'pdf' => 'Hiển thị tệp PDF trực tuyến (Flipbook)',
                    ])
                    ->default('text')
                    ->live()
                    ->columnSpanFull(),

                FileUpload::make('pdf_path')
                    ->label('Tệp PDF nội dung')
                    ->disk('public')
                    ->directory('posts/pdfs')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(20480) // 20MB
                    ->visible(fn (Get $get) => $get('content_type') === 'pdf')
                    ->required(fn (Get $get) => $get('content_type') === 'pdf')
                    ->columnSpanFull(),

                OptimizedImageUpload::configureRichEditor(
                    RichEditor::make('content')->label('Nội dung bài viết'),
                )
                    ->toolbarButtons(self::postContentToolbarButtons())
                    ->floatingToolbars(self::postContentFloatingToolbars())
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('posts/attachments')
                    ->resizableImages()
                    ->helperText('Dùng H2 cho các ý chính, H3-H4 cho ý con. Không dùng H1 trong nội dung vì tiêu đề bài viết đã là H1.')
                    ->visible(fn (Get $get) => $get('content_type') === 'text')
                    ->live(onBlur: true)
                    ->columnSpan(['xl' => 3]),
                View::make('filament.posts.outline')
                    ->visible(fn (Get $get) => $get('content_type') === 'text'),
            ]);
    }

    private static function imageTab(): Tab
    {
        return Tab::make('Hình ảnh')
            ->schema([
                OptimizedImageUpload::configure(
                    FileUpload::make('thumbnail')->label('Ảnh đại diện'),
                    2560,
                    1440,
                )
                    ->disk('public')
                    ->directory('posts'),
                OptimizedImageUpload::configure(
                    FileUpload::make('og_image')->label('Ảnh chia sẻ Facebook/Zalo'),
                    1600,
                    900,
                )
                    ->disk('public')
                    ->helperText('Để trống để dùng ảnh đại diện. Nếu bài chưa có ảnh, hệ thống dùng ảnh mặc định của website.')
                    ->directory('seo/og-images'),
            ]);
    }

    private static function seoTab(): Tab
    {
        return Tab::make('SEO')
            ->schema([
                Section::make('Xem trước kết quả tìm kiếm')
                    ->description('Để trống các trường SEO để tự cập nhật khi lưu. Nội dung nhập riêng được giữ lại.')
                    ->schema([
                        TextEntry::make('seo_preview')
                            ->hiddenLabel()
                            ->state(fn (Get $get) => $get('meta_title') ?: self::suggestMetaTitle($get('title')))
                            ->placeholder('Nhập tiêu đề bài viết')
                            ->color('primary')
                            ->weight('bold')
                            ->description(fn (Get $get) => $get('canonical_url') ?: self::suggestCanonicalUrl($get('slug')), position: 'above')
                            ->helperText(fn (Get $get) => $get('meta_description') ?: self::formDescription($get) ?: 'Thêm trích dẫn hoặc nội dung để tạo mô tả.')
                            ->columnSpanFull(),
                        TextEntry::make('indexing_status')
                            ->label('Lập chỉ mục')
                            ->badge()
                            ->state(fn (Get $get) => $get('is_indexable') ? 'Cho phép' : 'Đang chặn')
                            ->color(fn (Get $get) => $get('is_indexable') ? 'success' : 'warning'),
                        TextEntry::make('sharing_image')
                            ->label('Ảnh chia sẻ')
                            ->state(fn (Get $get) => filled($get('thumbnail')) || filled($get('og_image')) ? 'Ảnh bài viết' : 'Ảnh mặc định của website'),
                    ])->columns(2)->columnSpanFull(),
                Actions::make([
                    Action::make('generatePostSeo')
                        ->label('Tạo lại từ nội dung')->requiresConfirmation()
                        ->modalDescription('Thay thế tiêu đề SEO, mô tả và từ khóa hiện tại bằng gợi ý từ bài viết?')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->color('success')
                        ->button()
                        ->outlined()
                        ->action(function (Get $schemaGet, Set $schemaSet): void {
                            $title = $schemaGet('title');

                            $schemaSet('meta_title', self::suggestMetaTitle($title));
                            $schemaSet('meta_description', self::formDescription($schemaGet));
                            $schemaSet('meta_keywords', self::suggestMetaKeywords($schemaGet('tags'), $title));
                        }),
                    Action::make('fillCanonicalUrl')
                        ->label('Điền canonical')
                        ->icon(Heroicon::OutlinedLink)
                        ->color('gray')
                        ->button()
                        ->outlined()
                        ->action(function (Get $schemaGet, Set $schemaSet): void {
                            $slug = $schemaGet('slug') ?: Str::slug($schemaGet('title') ?? '');

                            $schemaSet('canonical_url', self::suggestCanonicalUrl($slug));
                        }),
                ])
                    ->columnSpanFull(),
                TextInput::make('meta_title')
                    ->label('Tiêu đề SEO')
                    ->placeholder(fn (Get $get): ?string => self::suggestMetaTitle($get('title')))
                    ->helperText(fn (Get $get, ?string $state): string => self::seoLengthHint($state ?: self::suggestMetaTitle($get('title')), 45, 60))
                    ->live(onBlur: true)
                    ->maxLength(191),
                Textarea::make('meta_description')
                    ->label('Mô tả tìm kiếm')
                    ->placeholder(fn (Get $get): ?string => self::formDescription($get))
                    ->helperText(fn (Get $get, ?string $state): string => self::seoLengthHint($state ?: self::formDescription($get), 120, 155))
                    ->live(onBlur: true)
                    ->rows(3),
                TextInput::make('meta_keywords')
                    ->label('Từ khóa quản trị')
                    ->placeholder(fn (Get $get): ?string => self::suggestMetaKeywords($get('tags'), $get('title')))
                    ->helperText('Dùng để quản lý nội dung. Mặc định lấy từ thẻ bài viết.')
                    ->maxLength(191),
                TextInput::make('canonical_url')
                    ->label('Canonical URL')
                    ->placeholder(fn (Get $get): ?string => self::suggestCanonicalUrl($get('slug') ?: Str::slug($get('title') ?? '')))
                    ->helperText('Chỉ nhập khi muốn canonical sang URL khác. Để trống sẽ dùng URL bài viết hiện tại.')
                    ->live(onBlur: true)
                    ->rules(['nullable', 'url:http,https'])
                    ->maxLength(191),
            ]);
    }

    private static function statusTab(): Tab
    {
        return Tab::make('Trạng thái')
            ->schema([
                Toggle::make('is_featured')
                    ->label('Nổi bật')
                    ->default(false),
                Toggle::make('is_indexable')
                    ->label('Cho phép lập chỉ mục tìm kiếm')->live()
                    ->default(true),
                Toggle::make('is_published')
                    ->label('Đã xuất bản')
                    ->default(false),
                DateTimePicker::make('published_at')
                    ->label('Ngày xuất bản')
                    ->default(now()),
                Toggle::make('auto_translate_en')
                    ->label('Tự dịch sang tiếng Anh khi đăng bài')
                    ->helperText('Khi lưu bài đã xuất bản hoặc hẹn giờ, Gemini chỉ dịch các trường còn trống trong bản tiếng Anh. Tệp PDF không được dịch.')
                    ->default(false),
            ]);
    }

    public static function postContentToolbarButtons(): array
    {
        return [
            ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link', 'clearFormatting'],
            [
                ToolbarButtonGroup::make('Đoạn và heading', ['paragraph', 'lead', 'h2', 'h3', 'h4', 'h5', 'h6', 'small'])
                    ->textualButtons(),
            ],
            ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
            ['blockquote', 'code', 'codeBlock', 'bulletList', 'orderedList'],
            ['table', 'horizontalRule', 'attachFiles'],
            ['undo', 'redo'],
        ];
    }

    public static function postContentFloatingToolbars(): array
    {
        return [
            'paragraph' => ['h2', 'h3', 'h4', 'bold', 'italic', 'underline', 'strike', 'link', 'code', 'highlight'],
            'heading' => ['paragraph', 'h2', 'h3', 'h4', 'h5', 'h6'],
            'table' => [
                'tableAddColumnBefore',
                'tableAddColumnAfter',
                'tableDeleteColumn',
                'tableAddRowBefore',
                'tableAddRowAfter',
                'tableDeleteRow',
                'tableMergeCells',
                'tableSplitCell',
                'tableToggleHeaderRow',
                'tableToggleHeaderCell',
                'tableDelete',
            ],
        ];
    }

    public static function suggestMetaTitle(?string $title): ?string
    {
        $title = preg_replace('/\s*[|–-]\s*GREECO$/iu', '', self::cleanSeoText($title));

        if (blank($title)) {
            return null;
        }

        $suffix = ' | GREECO';
        $maxBaseLength = 60 - mb_strlen($suffix);

        // Preserve the topic even if the search result may truncate the title.
        return mb_strlen($title) > $maxBaseLength ? self::limitSeoText($title, 191) : $title.$suffix;
    }

    private static function formDescription(Get $get): ?string
    {
        return self::suggestMetaDescription($get('excerpt'), $get('content_type') === 'pdf' ? null : $get('content'))
            ?: $get('title');
    }

    public static function suggestMetaDescription(?string $excerpt, mixed $content = null): ?string
    {
        $source = self::cleanSeoText(strip_tags((string) $excerpt));
        if (blank($source)) {
            $html = ContentTranslations::richContentToHtml($content);
            $html = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', $html);
            $body = preg_replace('~<h[1-6]\b[^>]*>.*?</h[1-6]>~is', ' ', $html);
            if (blank(self::cleanSeoText(strip_tags($body)))) {
                $body = $html;
            }
            $source = self::cleanSeoText(strip_tags(preg_replace('~</?(?:p|div|br|li|h[1-6]|td|tr)\b[^>]*>~i', ' ', $body)));
        }

        if (blank($source)) {
            return null;
        }

        return self::limitSeoText($source, 155);
    }

    public static function suggestMetaKeywords($tags, ?string $title = null): ?string
    {
        $keywords = collect(is_iterable($tags) ? $tags : [])
            ->filter(fn ($tag) => filled($tag))
            ->map(fn ($tag) => self::cleanSeoText((string) $tag));

        if ($keywords->isEmpty() && filled($title)) {
            $keywords = collect(preg_split('/\s+/u', self::cleanSeoText($title)))
                ->filter(fn ($word) => mb_strlen($word) >= 4);
        }

        $keywords = $keywords
            ->filter()
            ->unique(fn ($keyword) => Str::lower($keyword))
            ->take(8);

        return $keywords->isEmpty() ? null : self::limitSeoText($keywords->implode(', '), 191);
    }

    public static function suggestCanonicalUrl(?string $slug): ?string
    {
        if (blank($slug)) {
            return null;
        }

        return route('slug.show', ['slug' => $slug]);
    }

    public static function seoLengthHint(?string $value, int $min, int $max): string
    {
        $length = mb_strlen(self::cleanSeoText($value));

        $status = match (true) {
            $length === 0 => 'chưa nhập',
            $length < $min => 'hơi ngắn',
            $length > $max => 'hơi dài',
            default => 'tốt',
        };

        return "{$length} ký tự. Khuyến nghị {$min}-{$max} ký tự. Đánh giá {$status}.";
    }

    private static function cleanSeoText(?string $value): string
    {
        return trim((string) Str::of(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            ->replaceMatches('/\s+/u', ' '));
    }

    private static function limitSeoText(string $value, int $limit): string
    {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        $prefix = mb_substr($value, 0, $limit);
        if (mb_substr($value, $limit, 1) !== ' ' && mb_strrpos($prefix, ' ') > $limit * 0.7) {
            $prefix = mb_substr($prefix, 0, mb_strrpos($prefix, ' '));
        }

        return rtrim($prefix, ' ,:-');
    }
}
