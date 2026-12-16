<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function afterCreate(): void
    {
        PostResource::translateMissingFields($this->getRecord());
    }

    protected function getCreatedNotification(): ?Notification
    {
        return PostResource::publicationNotification($this->getRecord(), parent::getCreatedNotification());
    }
}
