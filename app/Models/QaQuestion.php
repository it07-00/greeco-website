<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QaQuestion extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Chờ trả lời',
        'answered' => 'Đã trả lời',
        'archived' => 'Lưu trữ',
    ];

    public const TOPICS = [
        'ghg_inventory' => 'Kiểm kê khí nhà kính (ISO 14064)',
        'esg' => 'Báo cáo ESG & Phát triển bền vững',
        'carbon_credit' => 'Tín chỉ Carbon & Lộ trình Net Zero',
        'epr_environment' => 'EPR, Pháp lý Môi trường & ĐTM',
        'iso_hse' => 'Hệ thống quản lý ISO & HSE',
        'training' => 'Đào tạo & Bồi dưỡng doanh nghiệp',
        'general' => 'Chủ đề khác',
    ];

    protected $fillable = [
        'code',
        'sender_name',
        'company_name',
        'industrial_park',
        'email',
        'phone',
        'topic',
        'title',
        'question',
        'answer',
        'answered_by',
        'answered_at',
        'status',
        'is_public',
        'is_featured',
        'views_count',
        'admin_notes',
    ];

    protected $casts = [
        'answered_at' => 'datetime',
        'is_public' => 'boolean',
        'is_featured' => 'boolean',
        'views_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $record): void {
            if (filled($record->answer) && $record->status === 'pending') {
                $record->status = 'answered';
            }

            if (filled($record->answer) && $record->answered_at === null) {
                $record->answered_at = now();
            }

            if (filled($record->answer) && blank($record->answered_by)) {
                $record->answered_by = 'Hội đồng Chuyên gia GREECO';
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_public', true)
            ->where('status', 'answered')
            ->whereNotNull('answer')
            ->where('answer', '!=', '');
    }

    public function getTopicLabelAttribute(): string
    {
        return self::TOPICS[$this->topic] ?? self::TOPICS['general'];
    }
}
