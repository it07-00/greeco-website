<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (Post::automaticSeo($data) as $field => $suggestion) {
            if (Post::usesGeneratedSeo($data, $field, $suggestion)) {
                $data[$field] = null;
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if (PostResource::translateMissingFields($this->getRecord())) {
            $this->fillForm();
        }
    }

    protected function getSavedNotification(): ?Notification
    {
        return PostResource::publicationNotification($this->getRecord(), parent::getSavedNotification());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openPost')
                ->label('Xem bài viết')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->visible(fn (Post $record) => filled($record->publishedUrl()))
                ->url(fn (Post $record) => $record->publishedUrl())
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
