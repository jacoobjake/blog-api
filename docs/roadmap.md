# blog-api roadmap

The API side of planned work: data, rules, jobs, GraphQL reads and REST writes. The admin and public pages are in `docs/roadmap.md` in [blog-fe](https://github.com/jacoobjake/blog-fe). Features that need both use the same name in both files, and the API part ships first.

- **Approved:** agreed, not started.
- **Planned:** wanted, but the design isn't agreed yet.
- **Undecided:** needs a yes or no first.

| Feature | Status | Also needs blog-fe |
|---|---|---|
| [Separate publishing](#separate-publishing) | Planned | Yes |
| [Scheduled publishing](#scheduled-publishing) | Approved | Yes |
| [Categories](#categories) | Approved | Yes |
| [Post revisions](#post-revisions) | Approved | Yes |
| [Full-text search](#full-text-search) | Approved | Yes |
| [Profile content](#profile-content) | Planned | Yes |
| [Editing a slug](#editing-a-slug) | Undecided | Yes |

The approved features were agreed in this order: scheduled publishing, categories, revisions, search. Where separate publishing fits is still open.

## Separate publishing

Save changes to a published post without showing them, then publish them when ready. Today a post has one copy of its content, so every save of a published post changes the live version.

- Keep the unpublished changes apart from the live content.
- Public queries keep returning the live content only.
- Add a way to publish the changes.

**Open:** design this together with [post revisions](#post-revisions)? Both store extra copies of a post.

## Scheduled publishing

Set a future date for a post to go live.

- Add a nullable `publish_at` to `blogs`, and expose it in GraphQL.
- Add a `blogs:publish-scheduled` command that runs every minute.
- Publish through `BlogService`, so `first_published_at` is set and the slug stays fixed.

**Open:**
- blog-fe caches public pages and only refreshes them after a save in the admin. A post published by the scheduler needs a way to tell blog-fe to refresh, or it can take up to an hour to appear.
- `BlogService` records the signed-in user as `updated_by`. A scheduled command has none.

## Categories

One flat list of categories, separate from tags.

- Decided: use the existing tags package, with a new `TagType::CATEGORY`. No separate table and no nesting.
- One category per post.
- Add GraphQL queries for the admin and public lists, and a category filter on posts.

## Post revisions

Keep earlier versions of a post, and restore one.

- Decided: keep the last 5 versions of each post, to limit database size.
- Restoring saves the current version first.
- Read revisions through GraphQL, since this API has no REST `GET` routes. Restore through REST.

**Open:** what counts as a version? The original plan saved one on every update, but the editor now auto-saves 3 seconds after an edit. Five versions would be used up in moments, so they need another trigger, such as a manual save or publishing.

## Full-text search

Search the title, description and body of posts.

- Decided: a `search_content` text column on `blogs`, with no separate search service.
- Fill it on save with the plain text of the title, description and body.
- Add a `search` argument to `blogs` and `blogsPublic`.
- Fill it in for existing posts.

## Profile content

Manage the `/work` jobs, skills, projects and diagrams from the admin, without a deploy. See [profile-content-plan.md](profile-content-plan.md) for models, routes, permissions and validation.

## Editing a slug

A slug is fixed once a post is first published, so a typo in it can't be corrected. Allowing edits means deciding what happens to the old address.
