<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CourseRegistration extends Model
{
    use HasFactory;

    public const TYPES = [
        'company' => 'Doanh nghiệp',
        'individual' => 'Cá nhân',
    ];

    public const STATUSES = [
        'new' => 'Mới đăng ký',
        'contacted' => 'Đã liên hệ',
        'confirmed' => 'Đã xác nhận',
        'cancelled' => 'Đã hủy',
    ];

    protected $fillable = [
        'course_id',
        'code',
        'registration_type',
        'company_name',
        'company_address',
        'tax_code',
        'contact_name',
        'contact_job_title',
        'contact_email',
        'contact_phone',
        'attendee_count',
        'invoice_email',
        'consultation_question',
        'source',
        'status',
        'is_read',
        'admin_notes',
        'consent_at',
    ];

    protected $casts = [
        'attendee_count' => 'integer',
        'is_read' => 'boolean',
        'consent_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $registration): void {
            if (blank($registration->code)) {
                $registration->code = self::generateUniqueCode();
            }

            if ($registration->consent_at === null) {
                $registration->consent_at = now();
            }

            if (blank($registration->registration_type)) {
                $registration->registration_type = filled($registration->company_name) ? 'company' : 'individual';
            }

            if (blank($registration->source)) {
                $registration->source = 'website';
            }
        });
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = 'DK-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(RegistrationAttendee::class);
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}
