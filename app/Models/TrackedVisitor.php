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

    /**
     * Get all form submissions for this visitor.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<TrackedFormSubmission>
     */
    public function formSubmissions(): HasMany
    {
        return $this->hasMany(TrackedFormSubmission::class);
    }

    /**
     * Get all UTM parameter records for this visitor.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<TrackedUtmParam>
     */
    public function utmParams(): HasMany
    {
        return $this->hasMany(TrackedUtmParam::class);
    }
}
