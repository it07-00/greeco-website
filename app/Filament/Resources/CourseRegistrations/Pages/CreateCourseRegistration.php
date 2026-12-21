<?php

namespace App\Filament\Resources\CourseRegistrations\Pages;

use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Models\CourseRegistration;
use Filament\Resources\Pages\CreateRecord;

class CreateCourseRegistration extends CreateRecord
{
    protected static string $resource = CourseRegistrationResource::class;

    protected function afterCreate(): void
    {
        /** @var CourseRegistration $record */
        $record = $this->record;
        $attendeesCount = $record->attendees()->count();

        if ($attendeesCount > 0 && $record->attendee_count !== $attendeesCount) {
            $record->update(['attendee_count' => $attendeesCount]);
        }
    }
}
