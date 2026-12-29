<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'release_year',
        'genres',
        'description',
        'rating',
        'episode_count',
        'chapter_count',
        'volume_count',
        'origin_country',
        'creator_name',
        'cover_path',
    ];

    protected function casts(): array
    {
        return [
            'genres' => 'array',
            'rating' => 'decimal:1',
            'release_year' => 'integer',
        ];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'member_media')->withTimestamps();
    }
}
