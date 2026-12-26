<?php

namespace Tests\Feature\Blog;

use App\Models\Blog;
use App\Models\User;
use Tests\TestCase;

class BlogSlugTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->editor()->create();
    }

    private function updateBlog(Blog $blog, string $title, bool $isPublished): Blog
    {
        $slug = $this->actingAs($this->user, 'sanctum')
            ->putJson("/api/admin/blogs/{$blog->slug}", [
                'title' => $title,
                'json_content' => $blog->json_content,
                'author_profile_id' => $blog->author_profile_id,
                'is_published' => $isPublished,
                'tags' => [],
            ])
            ->assertOk()
            ->json('data.slug');

        $blog = $blog->fresh();
        $this->assertSame($blog->slug, $slug);

        return $blog;
    }

    public function test_draft_slug_follows_the_title(): void
    {
        $blog = Blog::factory()->create(['title' => 'Untitled Blog Post']);

        $blog = $this->updateBlog($blog, 'My trip to Japan', false);

        $this->assertSame('my-trip-to-japan', $blog->slug);
        $this->assertNull($blog->first_published_at);
    }

    public function test_first_publish_sets_the_slug_from_the_title_in_that_save(): void
    {
        $blog = Blog::factory()->create(['title' => 'My trip to']);

        $blog = $this->updateBlog($blog, 'My trip to Japan', true);

        $this->assertSame('my-trip-to-japan', $blog->slug);
        $this->assertNotNull($blog->first_published_at);
    }

    public function test_post_created_as_published_keeps_its_slug(): void
    {
        $draft = Blog::factory()->make(['title' => 'Original title']);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/admin/blogs', [
                'title' => $draft->title,
                'json_content' => $draft->json_content,
                'author_profile_id' => $draft->author_profile_id,
                'is_published' => true,
                'tags' => [],
            ])
            ->assertSuccessful();

        $blog = Blog::where('slug', 'original-title')->firstOrFail();
        $this->assertNotNull($blog->first_published_at);

        $blog = $this->updateBlog($blog, 'New title', true);
        $this->assertSame('original-title', $blog->slug);
    }

    public function test_published_slug_does_not_change_when_the_title_does(): void
    {
        $blog = Blog::factory()->published()->create(['title' => 'Original title']);

        $blog = $this->updateBlog($blog, 'New title', true);

        $this->assertSame('New title', $blog->title);
        $this->assertSame('original-title', $blog->slug);
    }

    public function test_slug_and_first_publish_date_survive_unpublishing_and_republishing(): void
    {
        $blog = Blog::factory()->published()->create(['title' => 'Original title']);
        $firstPublishedAt = $blog->fresh()->first_published_at;

        $this->travel(1)->days();
        $blog = $this->updateBlog($blog, 'Renamed while unpublished', false);
        $this->assertSame('original-title', $blog->slug);

        $blog = $this->updateBlog($blog, 'Renamed on republish', true);
        $this->assertSame('original-title', $blog->slug);
        $this->assertTrue($firstPublishedAt->equalTo($blog->first_published_at));
    }

    public function test_new_post_cannot_take_a_published_slug(): void
    {
        $published = Blog::factory()->published()->create(['title' => 'Original title']);
        $this->updateBlog($published, 'New title', true);

        $other = Blog::factory()->create(['title' => 'Original title']);

        $this->assertSame('original-title-1', $other->slug);
    }
}
