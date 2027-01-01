<?php

namespace Paymenter\Extensions\Others\BloxentPages\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What somebody wrote below a post of the blog. */
class Comment extends Model
{
    public const array STATES = ['wait' => 'Waiting', 'shown' => 'Shown', 'hidden' => 'Hidden'];

    protected $table = 'ext_bloxent_pages_comments';

    protected $guarded = ['id'];

    protected $casts = ['team' => 'boolean'];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
