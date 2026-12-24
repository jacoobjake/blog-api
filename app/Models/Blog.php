<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\TagType;
use App\GraphQL\Concerns\ScopesVisibilityToAuthenticatedUser;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Tags\HasTags;

class Blog extends Model
{
    use HasFactory;
    use HasSlug;
    use HasTags;
    use ScopesVisibilityToAuthenticatedUser;
    use SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'json_content',
        'hero_asset_uuid',
        'author_profile_id',
        'is_published',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'json_content' => 'array',
            'is_published' => 'boolean',
            'first_published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Blog $blog): void {
            if ($blog->is_published && $blog->first_published_at === null) {
                $blog->first_published_at = now();
            }
        });
    }

    /**
     * The slug follows the title until the save that first publishes the post, then never changes.
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(50)
            ->skipGenerateWhen(fn (): bool => $this->getOriginal('first_published_at') !== null);
    }

    public function authorProfile(): BelongsTo
    {
        return $this->belongsTo(AuthorProfile::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function heroAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'hero_asset_uuid', 'uuid');
    }

    #[Scope]
    public function authorName(Builder $builder, ?string $name): void
    {
        if ($name === null || $name === '') {
            return;
        }

        $builder->whereHas('authorProfile', function (Builder $query) use ($name) {
            $query->where('name', 'like', $name);
        });
    }

    #[Scope]
    public function published(Builder $builder): void
    {
        $builder->where('is_published', true);
    }

    #[Scope]
    public function hasTags(Builder $builder, array $tags): void
    {
        $builder->withAnyTags($tags, TagType::BLOG->value);
    }

    protected static function viewAnyPermission(): string
    {
        return Permission::BLOGS_VIEW_ANY->value;
    }

    protected static function restrictToOwnedRecords(Builder $builder, User $user): void
    {
        $builder->where('created_by', $user->id);
    }
}
