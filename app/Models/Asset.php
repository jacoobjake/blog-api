<?php

namespace App\Models;

use App\Enums\AssetType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Asset extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    protected $fillable = [
        'uuid',
        'user_id',
        'type',
    ];

    public function casts(): array
    {
        return [
            'type' => AssetType::class,
        ];
    }

    #[Scope]
    public function ownedByAuthenticatedUser(Builder $builder): void
    {
        $builder->where('user_id', auth()->id());
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(AssetType::Image->value)
            ->singleFile()
            ->acceptsMimeTypes(AssetType::Image->acceptedMimeTypes())
            ->registerMediaConversions(function (Media $media) {
                $this->addMediaConversion('thumb_100')
                    ->fit(Fit::Crop, 100, 100)
                    ->background('#ffffff');
                $this->addMediaConversion('thumb_200')
                    ->fit(Fit::Crop, 200, 200)
                    ->background('#ffffff');
                $this->addMediaConversion('share')
                    ->fit(Fit::Crop, 1200, 630)
                    ->background('#ffffff');
            });
    }
}
