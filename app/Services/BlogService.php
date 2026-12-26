<?php

namespace App\Services;

use App\Enums\TagType;
use App\Models\Blog;

class BlogService extends BaseService
{
    protected static string $modelClass = Blog::class;

    public function store(array $data): static
    {
        $user_id = auth()->id();
        $data['created_by'] = $user_id;
        $data['updated_by'] = $user_id;

        if ($data['is_published'] ?? false) {
            $data['first_published_at'] = now();
        }

        return parent::store($data);
    }

    public function update(array $data): static
    {
        $data['updated_by'] = auth()->id();

        if (($data['is_published'] ?? false) && $this->model?->first_published_at === null) {
            $data['first_published_at'] = now();
        }

        return parent::update($data);
    }

    public function syncTags(array $tags = []): static
    {
        $this->model->syncTagsWithType($tags, TagType::BLOG->value);

        return $this;
    }
}
