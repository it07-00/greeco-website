<?php

namespace App\Filament\Resources\QaQuestions\Pages;

use App\Filament\Resources\QaQuestions\QaQuestionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQaQuestion extends EditRecord
{
    protected static string $resource = QaQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
