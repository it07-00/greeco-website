<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Models\PostCategory;
use App\Support\AdminQuickActions;
use App\Support\ContentTranslations;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('category'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Bài viết')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (Post $record) => $record->category?->name ?? 'Chưa phân loại')
                    ->icon(fn (Post $record) => $record->is_featured ? 'heroicon-s-star' : null)
                    ->iconColor('warning')
                    ->searchable(['title', 'slug'])
                    ->sortable(),
                TextColumn::make('is_published')
                    ->label('Trạng thái')
                    ->badge()
                    ->state(fn (Post $record) => ! $record->is_published ? 'Bản nháp' : ($record->published_at?->isFuture() ? 'Hẹn giờ' : 'Đã đăng'))
                    ->color(fn (string $state) => match ($state) {
                        'Đã đăng' => 'success',
                        'Hẹn giờ' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('published_at')
                    ->label('Xuất bản')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->visibleFrom('md')
                    ->sortable(),
                TextColumn::make('views_count')
                    ->label('Lượt xem')
                    ->numeric()
                    ->alignEnd()
                    ->visibleFrom('lg')
                    ->sortable(),
                ContentTranslations::statusColumn('Post')->visibleFrom('xl')->toggleable(),
                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('slug')->label('Slug')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('id')->label('ID')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')->label('Danh mục')->relationship('category', 'name')->searchable()->preload(),
                TernaryFilter::make('is_published')->label('Bật xuất bản'),
                TernaryFilter::make('is_featured')->label('Nổi bật'),
                TernaryFilter::make('is_indexable')->label('Google Index'),
            ])
            ->recordActions([
                Action::make('toggle_publish')
                    ->label(fn (Post $record): string => $record->is_published ? 'Gỡ về nháp' : 'Đăng ngay')
                    ->icon(fn (Post $record): BackedEnum => $record->is_published ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Post $record): string => $record->is_published ? 'warning' : 'success')
                    ->iconButton()
                    ->tooltip(fn (Post $record): string => $record->is_published ? 'Chuyển về bản nháp' : 'Xuất bản ngay')
                    ->action(function (Post $record): void {
                        if ($record->is_published) {
                            $record->update(['is_published' => false]);
                            Notification::make()->title('Đã chuyển bài viết về bản nháp')->info()->send();

                            return;
                        }

                        $payload = ['is_published' => true];
                        if ($record->published_at === null || $record->published_at->isFuture()) {
                            $payload['published_at'] = now();
                        }
                        $record->update($payload);

                        Notification::make()->title('Đã xuất bản bài viết')->success()->send();
                    }),
                Action::make('toggle_featured')
                    ->label(fn (Post $record): string => $record->is_featured ? 'Bỏ nổi bật' : 'Đánh dấu nổi bật')
                    ->icon(Heroicon::OutlinedStar)
                    ->color(fn (Post $record): string => $record->is_featured ? 'warning' : 'gray')
                    ->iconButton()
                    ->tooltip(fn (Post $record): string => $record->is_featured ? 'Bỏ đánh dấu nổi bật' : 'Gắn sao bài viết nổi bật')
                    ->action(function (Post $record): void {
                        $record->update(['is_featured' => ! $record->is_featured]);

                        Notification::make()
                            ->title($record->is_featured ? 'Đã đánh dấu bài viết nổi bật' : 'Đã bỏ nổi bật')
                            ->success()
                            ->send();
                    }),
                EditAction::make()->iconButton()->tooltip('Chỉnh sửa'),
                ActionGroup::make([
                    AdminQuickActions::openPublicUrlAction(
                        fn (Model $record): ?string => $record instanceof Post ? $record->publishedUrl() : null,
                        label: 'Xem bài viết trên web',
                    ),
                    AdminQuickActions::replicateAction(
                        titleAttribute: 'title',
                        slugAttribute: 'slug',
                        overrides: [
                            'is_published' => false,
                            'published_at' => null,
                            'is_featured' => false,
                        ],
                        editUrlResolver: fn (Model $replica): string => PostResource::getUrl('edit', ['record' => $replica]),
                    ),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_publish')
                        ->label('Xuất bản ngay hàng loạt')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (EloquentCollection $records): void {
                            $count = 0;
                            foreach ($records as $record) {
                                $payload = ['is_published' => true];
                                if ($record->published_at === null || $record->published_at->isFuture()) {
                                    $payload['published_at'] = now();
                                }
                                $record->update($payload);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã xuất bản {$count} bài viết")
                                ->success()
                                ->send();
                        }),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_unpublish',
                        attribute: 'is_published',
                        value: false,
                        label: 'Chuyển về bản nháp hàng loạt',
                        notificationVerb: 'chuyển về bản nháp',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                        requiresConfirmation: true,
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_feature',
                        attribute: 'is_featured',
                        value: true,
                        label: 'Đánh dấu nổi bật hàng loạt',
                        notificationVerb: 'đánh dấu nổi bật',
                        icon: Heroicon::OutlinedStar,
                        color: 'primary',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_unfeature',
                        attribute: 'is_featured',
                        value: false,
                        label: 'Bỏ nổi bật hàng loạt',
                        notificationVerb: 'bỏ nổi bật',
                        icon: Heroicon::OutlinedStar,
                        color: 'gray',
                    ),
                    AdminQuickActions::bulkAssignSelect(
                        name: 'bulk_change_category',
                        attribute: 'post_category_id',
                        label: 'Chuyển danh mục hàng loạt',
                        fieldLabel: 'Danh mục bài viết',
                        options: fn (): array => PostCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all(),
                        notificationTitle: 'Đã chuyển danh mục bài viết',
                        nullable: true,
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_indexable_on',
                        attribute: 'is_indexable',
                        value: true,
                        label: 'Bật Google Index hàng loạt',
                        notificationVerb: 'bật Google Index',
                        icon: Heroicon::OutlinedGlobeAlt,
                        color: 'info',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_indexable_off',
                        attribute: 'is_indexable',
                        value: false,
                        label: 'Tắt Google Index hàng loạt',
                        notificationVerb: 'tắt Google Index',
                        icon: Heroicon::OutlinedNoSymbol,
                        color: 'gray',
                    ),
                    ContentTranslations::bulkTranslateAction('Post'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
