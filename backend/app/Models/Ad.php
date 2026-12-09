<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasLocalizedContent;
use App\Models\Concerns\SanitizesRichText;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\HasTranslatableSlug;
use App\Models\Concerns\TracksStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use App\Models\Concerns\HasPendingChanges;
use Spatie\MediaLibrary\InteractsWithMedia;

class Ad extends Model implements HasMedia
{
    use SanitizesRichText;
    use HasLocalizedContent, HasTranslatableSlug, InteractsWithMedia, HasPendingChanges, TracksStatus, HasTags;

    public array $translatable = ['naslov', 'izdavac', 'lokacija', 'opis_dug'];

    public array $richText = ['opis_dug'];

    protected $fillable = [
        'user_id',
        'category_id',
        'naslov',
        'slug',
        'izdavac',
        'lokacija',
        'rok',
        'opis_dug',
        'kontakt',
        'status',
        'rejection_reason',
        'pending',
        'pending_reason',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'pending' => 'array',
            'kontakt' => 'array',
            'rok' => 'date',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'slug' => 'array',
        ];
    }


    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('naslovna')->singleFile();
        $this->addMediaCollection('galerija');
        $this->addMediaCollection('naslovna_pending')->useDisk('local')->singleFile();
        $this->addMediaCollection('galerija_pending')->useDisk('local');
    }

    public function scopeObjavljeno(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Objavljeno);
    }

    public function popuniIz(array $data): void
    {
        $this->fill([
            'naslov' => $data['naslov'] ?? '',
            'category_id' => $data['category_id'] ?? null,
            'izdavac' => $data['izdavac'] ?? null,
            'lokacija' => $data['lokacija'] ?? null,
            'rok' => $data['rok'] ?? null,
            'opis_dug' => $data['opis_dug'] ?? null,
            'kontakt' => array_filter([
                'telefon' => $data['kontakt']['telefon'] ?? null,
                'email' => $data['kontakt']['email'] ?? null,
            ]) ?: null,
        ]);
    }
}
