<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $fillable = [
        'job_posting_id',
        'full_name',
        'birth_date',
        'gender',
        'email',
        'phone',
        'address',
        'cv_path',
        'status',
        'admin_notes',
    ];

    public const STATUS_LABELS = [
        'new' => 'Hồ sơ mới',
        'reviewing' => 'Đang xem xét',
        'interviewed' => 'Đã phỏng vấn',
        'hired' => 'Đã tuyển',
        'rejected' => 'Chưa phù hợp',
    ];

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }
}
