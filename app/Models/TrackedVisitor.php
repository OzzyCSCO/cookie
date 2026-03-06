<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrackedVisitor extends Model
{
    protected $fillable = [
        'cookie_id',
        'first_page_url',
        'first_referrer',
        'ip_hash',
        'user_agent',
    ];

    public function formSubmissions(): HasMany
    {
        return $this->hasMany(TrackedFormSubmission::class);
    }

    public function utmParams(): HasMany
    {
        return $this->hasMany(TrackedUtmParam::class);
    }
}
