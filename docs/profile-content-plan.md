# Plan: profile content managed from the admin (phase 2)

Status: planned, not started. Do this **after** the redesigned layout ships with hard-coded content (phase 1). The layout, mockups and open questions are in `blog-fe/docs/redesign/README.md`.

## Goal

Edits to the `/work` profile and project pages shouldn't need a deploy. Posts already work this way: the admin saves through REST, then blog-fe calls `revalidatePath`. Extend the same flow to profile content.

Not a goal: a page builder. Layouts, nav and the landing tiles stay in code.

## Models

| Model | Fields (draft) | Notes |
|---|---|---|
| `Job` | `company`, `role`, `starts_on`, `ends_on` (nullable = current), `summary`, `detail`, `sort_order`, `is_published` | Skills attached through a pivot. `open_by_default` can be derived from "current". |
| `Skill` | `name`, `slug`, `sort_order` | Used by the filter chips on `/work`. Many-to-many with `Job` and `Project`. Consider reusing the existing tag tables (`create_tag_tables` migration) with a `skill` type instead of a new table. |
| `Project` | `slug`, `title`, `summary`, `period`, `role`, `stack`, `scale`, `constraint`, `site_url`, `source_url`, `hero_asset_id`, `json_content` (Craft.js, lz-string, same as `Blog`), `diagram` (JSON, nullable), `sort_order`, `is_published` | One page per project at `/work/{slug}`. Lessons ("What I'd do differently") go in `json_content`, or in a small JSON list if they need fixed styling. |
| `ProjectRevision` (or `previous_diagram` column) | `project_id`, `diagram`, `created_by`, `created_at` | Lets the diagram be restored after a bad edit. Keep the last N rows. |
| `ProfileSetting` | `key`, `value` (text/JSON) | Hero eyebrow, heading and summary; "How I work" cards; contact line; education line. Changes rarely, but editing it shouldn't need a deploy. |

## API (follows the existing conventions in `AGENTS.md`)

**Reads, GraphQL:** a new `graphql/modules/profile.graphql`:
- `jobs`, `skills`, `projects`, `project(slug)` and `profileSettings`.
- Public queries return published rows only. Use the `ScopedListBuilder` + `visibleToAuthenticatedUser` pattern, as `Blog` does.
- `Project.diagram` is exposed as a JSON scalar.

**Writes, REST:**
- Routes under `/api/admin/jobs`, `/api/admin/skills`, `/api/admin/projects` and `/api/admin/profile-settings`.
- Each route has `auth:sanctum` and `can:{ability},{model}` middleware, as in `routes/api.php` today.

**Authorization:**
- New `JobPolicy`, `SkillPolicy`, `ProjectPolicy` and `ProfileSettingPolicy`.
- New cases in `App\Enums\Permission`, for example `profile.manage`, or per-model `projects.update.any`.
- Grant them to `superadmin` and `admin` only in `RolePermissionSeeder`. This is personal profile content; editors and authors shouldn't change it.
- As elsewhere, controllers and form requests don't call `authorize()`.

## Diagram JSON

Example data, generated from the mockup: `blog-fe/docs/redesign/diagram-jakethepotato.json`.

```json
{
  "version": 1,
  "nodes": [{ "id": "gql", "label": "GraphQL", "sub": "all reads", "x": 52, "y": 22, "decision": "gql" }],
  "edges": [{ "id": "e2", "from": "next", "to": "gql" }],
  "decisions": { "gql": { "title": "…", "context": "…", "decision": "…", "tradeoff": "…" } },
  "tours": [{ "id": "read", "label": "A reader opens a post",
              "steps": [{ "nodes": ["gql"], "edges": ["e2"], "decision": "gql", "caption": "…" }] }]
}
```

- `x` and `y` are percentages (0–100) of the diagram box, so it scales with the page.
- `version` lets the format change later; the renderer should reject versions it doesn't know.

### Validation

The same rules run in two places:
- In blog-fe, with a zod schema, so the preview can show errors while you type.
- Here, in `CreateProjectRequest` / `UpdateProjectRequest` (or a custom `ValidDiagram` rule). This is the one that counts; the client check is a convenience.

Rules:
- **Shape:**
  - `version` is 1.
  - ids are unique slugs within their list.
  - `x` and `y` are numbers from 0 to 100.
  - Strings are plain text with length limits (label 40, sub 40, title 80, other text 600).
  - At most about 20 nodes, 30 edges, 4 tours and 10 steps per tour.
- **Cross-references.** A plain JSON check misses these, and they're the easiest mistakes to make:
  - `edge.from` and `edge.to` must name existing nodes.
  - `node.decision` must name an existing decision, if set.
  - Each step's `nodes`, `edges` and `decision` must exist.
- **Content:** no HTML is allowed. The renderer treats every string as text.

Feature tests should cover: a valid diagram saves; each broken cross-reference is rejected with a field-specific message; unauthorised roles get 403; public GraphQL hides unpublished projects.

### Admin preview (blog-fe)

- A JSON editor beside a live preview. The preview renders the **same** `SystemDiagram` component as the public page, from the unsaved text, entirely in the browser.
- Invalid JSON or schema errors are shown inline, and Save is disabled until they're fixed.
- Saving creates a revision; "Restore previous" puts the last revision back in the editor (it isn't saved until you click Save).
- Possible later: drag nodes in the preview to write `x` / `y` back into the JSON. The format doesn't change.

## Cache refresh

After a successful save, blog-fe revalidates:
- `/work` (jobs, skills, project cards)
- `/work/{slug}` (the project)
- `/`, if the landing reads any settings

Use the same mechanism as `blog-fe/lib/actions/revalidate-public-blogs.ts`.

## Suggested order

1. `Project` model, migration, policy, permissions, GraphQL reads and REST writes, with diagram validation and tests.
2. Admin project form in blog-fe: fields, Craft.js write-up, diagram editor with preview.
3. `Job` and `Skill`, then the `/work` page reads from GraphQL instead of constants.
4. `ProfileSetting` for the remaining text.
