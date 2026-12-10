<?php

namespace App\Filament\Resources\QaQuestions;

use App\Filament\Resources\QaQuestions\Pages\CreateQaQuestion;
use App\Filament\Resources\QaQuestions\Pages\EditQaQuestion;
use App\Filament\Resources\QaQuestions\Pages\ListQaQuestions;
use App\Filament\Resources\QaQuestions\Schemas\QaQuestionForm;
use App\Filament\Resources\QaQuestions\Tables\QaQuestionsTable;
use App\Models\QaQuestion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class QaQuestionResource extends Resource
{
    protected static ?string $model = QaQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Hỏi đáp KCN & DN';

    protected static ?string $modelLabel = 'Câu hỏi';

    protected static ?string $pluralModelLabel = 'Hỏi đáp KCN & DN';

    protected static string|\UnitEnum|null $navigationGroup = 'Liên hệ';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return QaQuestionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QaQuestionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQaQuestions::route('/'),
            'create' => CreateQaQuestion::route('/create'),
            'edit' => EditQaQuestion::route('/{record}/edit'),
        ];
    }
}
