<?php

namespace App\Filament\Resources\TeamMembers\Tables;

use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Support\AdminQuickActions;
use App\Support\ContentTranslations;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TeamMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('Hình ảnh')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('name')
                    ->label('Họ và tên')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Chức vụ')
                    ->searchable(),
                ToggleColumn::make('is_active')
                    ->label('Hiển thị')
                    ->sortable(),
                ContentTranslations::statusColumn('TeamMember'),
            ])
            ->reorderable('order_column')
            ->defaultSort('order_column', 'asc')
            ->filters([
                TernaryFilter::make('is_active')->label('Hiển thị'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    AdminQuickActions::replicateAction(
                        titleAttribute: 'name',
                        slugAttribute: null,
                        overrides: ['is_active' => false],
                        editUrlResolver: fn (Model $replica): string => TeamMemberResource::getUrl('edit', ['record' => $replica]),
                    ),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_activate',
                        attribute: 'is_active',
                        value: true,
                        label: 'Hiển thị hàng loạt',
                        notificationVerb: 'bật hiển thị thành viên',
                        icon: Heroicon::OutlinedEye,
                        color: 'success',
                    ),
                    AdminQuickActions::bulkSetBoolean(
                        name: 'bulk_deactivate',
                        attribute: 'is_active',
                        value: false,
                        label: 'Ẩn hàng loạt',
                        notificationVerb: 'ẩn thành viên',
                        icon: Heroicon::OutlinedEyeSlash,
                        color: 'warning',
                    ),
                    ContentTranslations::bulkTranslateAction('TeamMember'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
