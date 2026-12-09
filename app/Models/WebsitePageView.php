<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsitePageView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'visited_date',
        'path',
        'page_title',
        'locale',
        'visitor_hash',
        'device_type',
        'referrer_host',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
