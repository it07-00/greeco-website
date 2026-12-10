<?php

namespace App\Filament\Resources\QaQuestions\Pages;

use App\Filament\Resources\QaQuestions\QaQuestionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateQaQuestion extends CreateRecord
{
    protected static string $resource = QaQuestionResource::class;
}
