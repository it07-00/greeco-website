<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\QaQuestions\QaQuestionResource;
use App\Models\Contact;
use App\Models\CourseRegistration;
use App\Models\JobApplication;
use App\Models\QaQuestion;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;

class Dashboard extends \Filament\Pages\Dashboard
{
    public function getSubheading(): string
    {
        $newRegs = CourseRegistration::where('status', 'new')->count();
        $unreadContacts = Contact::where('is_read', false)->count();
        $pendingQa = QaQuestion::where('status', 'pending')->count();
        $newApps = JobApplication::where('status', 'new')->count();
        $totalPending = $newRegs + $unreadContacts + $pendingQa + $newApps;

        $base = 'Xin chào, '.auth()->user()->name.' · '.now('Asia/Ho_Chi_Minh')->format('d/m/Y');

        if ($totalPending === 0) {
            return $base.' · Mọi yêu cầu đã được xử lý';
        }

        return $base." · Có {$totalPending} mục mới đang chờ xử lý";
    }

    protected function getHeaderActions(): array
    {
        $newRegs = CourseRegistration::where('status', 'new')->count();
        $unreadContacts = Contact::where('is_read', false)->count();
        $pendingQa = QaQuestion::where('status', 'pending')->count();
        $newApps = JobApplication::where('status', 'new')->count();
        $totalPending = $newRegs + $unreadContacts + $pendingQa + $newApps;

        return [
            ActionGroup::make([
                Action::make('goto_new_registrations')
                    ->label("Đăng ký khóa học mới ({$newRegs})")
                    ->icon('heroicon-o-academic-cap')
                    ->color($newRegs > 0 ? 'warning' : 'gray')
                    ->url(CourseRegistrationResource::getUrl('index', ['tab' => 'new'])),
                Action::make('goto_unread_contacts')
                    ->label("Liên hệ chưa đọc ({$unreadContacts})")
                    ->icon('heroicon-o-envelope')
                    ->color($unreadContacts > 0 ? 'warning' : 'gray')
                    ->url(ContactResource::getUrl('index', ['tab' => 'unread'])),
                Action::make('goto_pending_qa')
                    ->label("Hỏi đáp chờ trả lời ({$pendingQa})")
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color($pendingQa > 0 ? 'warning' : 'gray')
                    ->url(QaQuestionResource::getUrl('index', ['tab' => 'pending'])),
                Action::make('goto_new_applications')
                    ->label("Hồ sơ ứng tuyển mới ({$newApps})")
                    ->icon('heroicon-o-document-text')
                    ->color($newApps > 0 ? 'warning' : 'gray')
                    ->url(JobApplicationResource::getUrl('index', ['tab' => 'new'])),
                Action::make('quick_confirm_all_registrations')
                    ->label('Xác nhận ngay tất cả đăng ký mới')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible($newRegs > 0)
                    ->requiresConfirmation()
                    ->action(function (): void {
                        $updated = CourseRegistration::query()
                            ->where('status', 'new')
                            ->update(['status' => 'confirmed', 'is_read' => true]);

                        Notification::make()
                            ->title("Đã xác nhận {$updated} đăng ký khóa học mới")
                            ->success()
                            ->send();
                    }),
                Action::make('quick_mark_all_contacts_read')
                    ->label('Đánh dấu đã đọc mọi liên hệ')
                    ->icon('heroicon-o-check-circle')
                    ->color('info')
                    ->visible($unreadContacts > 0)
                    ->requiresConfirmation()
                    ->action(function (): void {
                        $updated = Contact::query()
                            ->where('is_read', false)
                            ->update(['is_read' => true]);

                        Notification::make()
                            ->title("Đã đánh dấu đã đọc {$updated} liên hệ")
                            ->success()
                            ->send();
                    }),
            ])
                ->label($totalPending > 0 ? "Xử lý nhanh ({$totalPending})" : 'Xử lý nhanh')
                ->icon('heroicon-o-bolt')
                ->color($totalPending > 0 ? 'warning' : 'gray')
                ->button(),
            Action::make('website')->label('Xem website')->icon('heroicon-o-arrow-top-right-on-square')
                ->url(route('home'))->openUrlInNewTab()->color('gray'),
            Action::make('course')->label('Thêm khóa học')->icon('heroicon-o-academic-cap')
                ->visible(fn () => CourseResource::canCreate())->url(CourseResource::getUrl('create'))->color('gray'),
            Action::make('post')->label('Viết bài')->icon('heroicon-o-pencil-square')
                ->visible(fn () => PostResource::canCreate())->url(PostResource::getUrl('create')),
        ];
    }
}
