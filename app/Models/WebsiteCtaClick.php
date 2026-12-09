<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteCtaClick extends Model
{
    public $timestamps = false;

    public const TYPES = [
        'phone' => 'Gọi Hotline',
        'zalo' => 'Chat Zalo',
        'messenger' => 'Chat Messenger',
        'email' => 'Gửi Email',
        'course_registration' => 'Đăng ký khóa học',
        'contact' => 'Liên hệ / Tư vấn',
        'download' => 'Tải tài liệu / PDF',
        'other' => 'CTA khác',
    ];

    protected $fillable = [
        'clicked_date',
        'cta_type',
        'cta_label',
        'target_url',
        'source_path',
        'locale',
        'visitor_hash',
        'device_type',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public static function labelForType(string $type): string
    {
        return self::TYPES[$type] ?? self::TYPES['other'];
    }
}
