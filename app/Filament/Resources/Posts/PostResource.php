<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\Schemas\PostForm;
use App\Filament\Resources\Posts\Tables\PostsTable;
use App\Models\Post;
use App\Services\GeminiTranslator;
use App\Support\ContentTranslations;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $navigationLabel = 'Bài viết';

    protected static ?string $modelLabel = 'Bài viết';

    protected static ?string $pluralModelLabel = 'Bài viết';

    protected static string|\UnitEnum|null $navigationGroup = 'Nội dung website';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'slug', 'excerpt'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Post $record */
        return array_filter([
            'Danh mục' => $record->category?->name,
            'Trạng thái' => $record->is_published ? 'Đã đăng' : 'Bản nháp',
        ]);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('category:id,name');
    }

    public static function translateMissingFields(Post $post): bool
    {
        if (! $post->auto_translate_en || ! $post->is_published) {
            return false;
        }

        $translations = $post->translations ?? [];
        $source = [];
        foreach (ContentTranslations::FIELDS['Post'] as $field) {
            $original = $post->getOriginal($field);
            $existing = $translations['en'][$field] ?? null;
            if ($field === 'content') {
                if ($post->content_type !== 'pdf' && ! ContentTranslations::isRichContentEmpty($original) && ContentTranslations::isRichContentEmpty($existing)) {
                    $source[$field] = ContentTranslations::richContentToHtml($original);
                }
            } elseif (filled($original) && blank($existing)) {
                $source[$field] = $original;
            }
        }

        if (empty($source)) {
            return false;
        }

        try {
            $result = app(GeminiTranslator::class)->translateFields($source, 'vi', 'en', 'Post');
            $translated = array_filter(array_intersect_key($result, $source), fn ($value) => filled($value));
            if (isset($translated['content'])) {
                $translated['content'] = Str::sanitizeHtml($translated['content']);
            }
            if ($translated) {
                $translations['en'] = array_merge($translations['en'] ?? [], $translated);
                $post->update(['translations' => $translations]);
            }
        } catch (Throwable $exception) {
            report($exception);
            $translated = [];
        }

        if (count($translated) < count($source)) {
            Notification::make()->warning()->title('Bài đã lưu, bản tiếng Anh chưa đầy đủ')
                ->body('Mở phần English / Tiếng Anh và bấm Dịch tự động AI để thử lại.')->send();
        }

        return ! empty($translated);
    }

    public static function publicationNotification(Post $post, ?Notification $notification): ?Notification
    {
        if (! ($url = $post->publishedUrl())) {
            return $notification;
        }

        return $notification?->body($url)
            ->duration(15000)
            ->actions([
                Action::make('openPost')->label('Xem bài viết')->url($url)->openUrlInNewTab(),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return PostForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PostsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
