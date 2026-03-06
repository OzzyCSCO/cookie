<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackedFormSubmission extends Model
{
    protected $fillable = [
        'tracked_visitor_id',
        'email',
        'form_identifier',
        'page_url',
        'utm_snapshot',
        'extra_fields',
    ];

    protected $casts = [
        'utm_snapshot' => 'array',
        'extra_fields' => 'array',
    ];

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(TrackedVisitor::class, 'tracked_visitor_id');
    }
}
