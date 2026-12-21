<?php

namespace App\Filament\Resources\CourseRegistrations\Pages;

use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Models\CourseRegistration;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCourseRegistration extends EditRecord
{
    protected static string $resource = CourseRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirm_now')
                ->label('Xác nhận đăng ký')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (): bool => $this->getRecord()->status !== 'confirmed')
                ->requiresConfirmation()
                ->action(function (): void {
                    /** @var CourseRegistration $record */
                    $record = $this->getRecord();
                    $record->update([
                        'status' => 'confirmed',
                        'is_read' => true,
                    ]);
                    $this->refreshFormData(['status', 'is_read']);

                    Notification::make()
                        ->title('Đã xác nhận đăng ký '.$record->code)
                        ->success()
                        ->send();
                }),
            Action::make('open_receipt')
                ->label('Xem phiếu xác nhận')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => route('course-registration.success', $this->getRecord()))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var CourseRegistration $record */
        $record = $this->getRecord();
        $attendeesCount = $record->attendees()->count();

        if ($attendeesCount > 0 && $record->attendee_count !== $attendeesCount) {
            $record->update(['attendee_count' => $attendeesCount]);
            $this->refreshFormData(['attendee_count']);
        }
    }
}
