<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'ip_address',
        'event_type',
        'severity',
        'detail',
    ];

    /**
     * User associated with this security event, if identified.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
