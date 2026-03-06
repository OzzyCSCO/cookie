<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackedUtmParam extends Model
{
    protected $fillable = [
        'tracked_visitor_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'landing_page',
        'referrer',
        'is_original',
    ];

    protected $casts = [
        'is_original' => 'boolean',
    ];

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(TrackedVisitor::class, 'tracked_visitor_id');
    }
}
