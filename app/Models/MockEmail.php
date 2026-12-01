<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MockEmail extends Model
{
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'recipient_email',
        'subject',
        'body',
    ];

    /**
     * Recipient user of this mock campus email.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
