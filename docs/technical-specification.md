> **Document status:** Business Requirements approved. Technical Specification draft awaiting final review.
# Business Requirements
## Testimonials WordPress Plugin — v1.0.0

### 1. Overview

Testimonials is a standalone WordPress plugin that allows website administrators to manage customer testimonials and visitors to submit their own testimonials through a frontend form.

The plugin must work with WordPress independently of WooCommerce. It may be installed on a website that uses WooCommerce, but it must not depend on WooCommerce.

The plugin provides:
- Administrative management of testimonials.
- Frontend display of published testimonials.
- Frontend testimonial submission form.
- Manual moderation of visitor submissions.
- Configurable frontend display options.
- Google reCAPTCHA v3 integration.

### 2. Frontend

#### 2.1. Testimonials listing

Testimonials must be displayed using the shortcode [NE_TESTIMONIALS].

The administrator is responsible for creating a WordPress page and inserting the shortcode [NE_TESTIMONIALS] into its content. The plugin must not create a page automatically.

Each testimonial displayed on the frontend must contain:
- Author's first name.
- Author's last name.
- Company name, if provided.
- Testimonial text or excerpt.
- Testimonial creation date.

Only published testimonials must be visible to visitors.

#### 2.2. Testimonial text and excerpts

The frontend must display an excerpt when the testimonial text exceeds the configured excerpt length.

The excerpt length must be configurable in the plugin settings.

When a testimonial exceeds the configured length:
- Display the excerpt.
- Display a `Show full text` link.
- Clicking the link reveals the complete testimonial text inline.
- The full text must already be present in the HTML; no additional HTTP request is required.
- After expanding the testimonial, the link disappears.

When the testimonial does not exceed the configured length, display the complete text immediately.

#### 2.3. Sorting

The administrator must be able to configure the testimonial sorting order.

Available options:
- Newest first — default.
- Oldest first.

Sorting is based on the testimonial creation date, including any date changes made by an administrator.

#### 2.4. Pagination

The testimonials listing must support pagination.

The number of testimonials displayed per page must be configurable in the plugin settings.

#### 2.5. Frontend date

The frontend must display the testimonial creation date.

The date format must follow the general WordPress date format setting (`Settings → General`).

No separate date-format setting is required.

The displayed date must reflect any date changes made by an administrator.

### 3. Frontend Submission Form

#### 3.1. Form visibility

The testimonials page must contain a `Write a testimonial` link.

The submission form must:
- Be located on the same page as the testimonials listing.
- Be hidden by default.
- Become visible when a visitor clicks the link.
- The submission form and the Write a testimonial link must not be displayed when testimonial submissions are disabled in the plugin settings. 

#### 3.2. Form fields

The form must contain:

| Field | Required | Maximum length |
|---|---|---:|
| First Name | Yes | 30 characters |
| Last Name | Yes | 30 characters |
| Email | Yes | 50 characters |
| Company | No | 100 characters |
| Testimonial Text | Yes | 5000 characters |

Email must be validated as a valid email address.

All field constraints and validation rules must be identical for frontend submissions and administrative creation/editing.

Client-side restrictions may be used for usability, but server-side validation is mandatory.

#### 3.3. Submission behavior

When a visitor successfully submits a testimonial:
- A new testimonial must be created with `pending` status.
- The testimonial must not become visible on the frontend until an administrator publishes it.
- A success message must be displayed:

"Your testimonial has been submitted for review by our administrators."

Visitors must be allowed to submit multiple testimonials using the same email address.

There must be no restriction on the number of submissions per email address.

#### 3.4. Submission availability

The administrator must be able to enable or disable visitor submissions through a plugin setting. 

When submissions are disabled, visitors must not be able to submit new testimonials.

### 4. CAPTCHA

The plugin must support Google reCAPTCHA v3.

The plugin settings must provide:
- CAPTCHA enable/disable option.
- Site Key.
- Secret Key.

Expected behavior:

| Configuration | CAPTCHA verification |
|---|---|
| CAPTCHA disabled | Not performed |
| Site Key missing | Not performed |
| Secret Key missing | Not performed |
| CAPTCHA enabled and both keys configured | Performed |

When CAPTCHA is enabled and both keys are configured, any verification failure, including an unsuccessful response or an unavailable verification service, must prevent testimonial creation.

When CAPTCHA verification is performed and fails or if CAPTCHA is not available due to some technical difficulties, the testimonial must not be created.

The minimum acceptable reCAPTCHA score must be fixed at 0.5 and must not be configurable by the administrator.

### 5. Administrative Area

#### 5.1. Access control

The plugin must provide a dedicated capability for managing testimonials.

Users with this capability must be able to access the testimonial management section.

#### 5.2. Testimonials list

The administrative area must provide a dedicated testimonials list.

The list must contain the following columns:

- Author (first and last name).
- Testimonial excerpt.
- Status.
- Creation date.

The status column must distinguish between published and unpublished testimonials. The list table's business status filter must provide exactly two choices: Published and Unpublished. Published selects WordPress `publish` posts. Unpublished selects both WordPress `pending` and `draft` posts. With no business status selected, the standard WordPress admin list query must show all testimonial statuses accessible to the Administrator.

Clicking a testimonial in the list must open its editing screen.

The list must support:
- Filtering by status.
- Sorting by creation date.
- Sorting by author.

#### 5.3. Creating testimonials

Administrators must be able to create testimonials manually.

When an administrator creates a testimonial:
- The creation date must be set automatically to the current date and time.
- It must not be possible to specify a different creation date during initial creation.
- The testimonial must be manageable after creation, including changing its date and status.

#### 5.4. Editing testimonials

Administrators must be able to edit any testimonial, regardless of its current status.

All testimonial fields must be editable:
- First Name.
- Last Name.
- Email.
- Company.
- Testimonial Text.

Administrators must also be able to change the testimonial creation date.

Editing a published testimonial must not require temporarily changing its status.

#### 5.5. Testimonial statuses

Testimonials have two business states, represented by the following WordPress post statuses:

- Published — WordPress `publish`; visible to website visitors.
- Unpublished — WordPress `pending` (awaiting moderation) or `draft` (not published).

Administrators must be able to change a testimonial between the Published and Unpublished business states. Keep WordPress's built-in post statuses; do not register custom statuses.

#### 5.6. Deleting testimonials

Administrators must be able to delete testimonials. Deleted testimonials must be moved to the WordPress Trash rather than permanently deleted immediately.

### 6. Plugin Settings

The plugin must provide a dedicated settings page.

The following settings must be available:

| Setting | Description | Default |
|---|---|---|
| Testimonials Page Title | Title displayed on the frontend testimonials listing | Testimonials |
| Testimonials Per Page | Number of testimonials displayed per page | 10 |
| Excerpt Length | Maximum number of words displayed in the testimonial excerpt | 150 |
| Sorting Order | Newest first / Oldest first | Newest first |
| Allow Testimonial Submissions | Enable or disable visitor submissions | Yes |
| Enable CAPTCHA | Enable or disable Google reCAPTCHA v3 | No |
| CAPTCHA Site Key | Google reCAPTCHA site key | Empty |
| CAPTCHA Secret Key | Google reCAPTCHA secret key | Empty |

No additional settings should be introduced without a specific requirement.

### 7. Data and Privacy

- The author's email address must be stored and available to administrators.
- Email addresses must never be displayed on the frontend.
- Multiple testimonials may belong to the same email address.
- Only the current testimonial data must be stored.
- No testimonial edit history or audit log is required.
- After deleting a testimonial it must be moved to trash.

### 8. Validation Rules

The same validation rules must apply to:
- Frontend testimonial submissions.
- Administrative testimonial creation.
- Administrative testimonial editing.

| Field | Required | Maximum length | Additional validation |
|---|---|---:|---|
| First Name | Yes | 30 | — |
| Last Name | Yes | 30 | — |
| Email | Yes | 50 | Valid email address |
| Company | No | 100 | — |
| Testimonial Text | Yes | 5000 | — |

Server-side validation is mandatory.

### 9. Notifications

Email notifications to administrators about new testimonials are not included in v1.0.0.

They are postponed until v1.1.0.

---

# Technical Specification

## 1. Technical Overview and Compatibility

Testimonials v1.0.0 is a standalone WordPress plugin for PHP 8.4. It uses WordPress APIs for content registration, post metadata, settings, permissions, rendering, HTTP requests, AJAX responses, sanitization, escaping, and internationalization wherever practical. It has no WooCommerce dependency.

The plugin uses vanilla JavaScript only; it does not use jQuery or external JavaScript libraries. Frontend asynchronous requests use `fetch()` and WordPress `admin-ajax.php`. English is the source language. User-facing strings use WordPress internationalization APIs with the `testimonials` text domain.

Symfony Coding Standard is the primary PHP style guide. WordPress conventions apply when interacting with WordPress APIs. No PHP-CS-Fixer, PHPCS/WPCS, or automated coding-style checker is planned.

## 2. Repository and Release Architecture

This repository is a complete WordPress development project. WordPress Core is in `public/`; project content is in the repository-level `wp-content/`. The plugin resides at `wp-content/plugins/testimonials/` and has the root namespace `NorthernExposure\Testimonials`.

Two independent Composer configurations have separate responsibilities:

- The repository root Composer configuration manages WordPress, shared development dependencies, and development tools.
- The plugin Composer configuration manages plugin PSR-4 autoloading and dependencies required at runtime by the plugin.

The plugin is self-contained. Its distributable includes its plugin-local `vendor/` directory and does not rely on the parent project's Composer configuration or root `vendor/`. PHPUnit, PHPStan, and other development tools belong to project-level development dependencies and are not duplicated in the plugin Composer configuration unless a genuine runtime dependency requires it.

Documentation is kept in `docs/`. Source layout and exact class boundaries are implementation details.

## 3. Plugin Bootstrap and Autoloading

The main plugin file is the plugin entry point. It loads the plugin's own `vendor/autoload.php`, initializes plugin behavior, and registers activation and deactivation hooks. Plugin classes use the `NorthernExposure\Testimonials` namespace and plugin-local PSR-4 configuration. Runtime loading must not require the parent project's autoloader.

The exact class breakdown and initialization mechanism may be selected during implementation while preserving these responsibilities and avoiding unnecessary abstractions.

## 4. Plugin Lifecycle

The main plugin file registers activation and deactivation hooks. The CPT is registered during normal plugin loading. Activation assigns the required capabilities to the Administrator role and flushes rewrite rules. Deactivation flushes rewrite rules. Capabilities granted during activation are retained after deactivation. Rewrite rules are not flushed on ordinary requests.

## 5. Custom Post Type and Capabilities

Register the `ne_testimonials` custom post type with `public => true`, `publicly_queryable => true`, `show_ui => true`, and `show_in_rest => true`. Keep public REST reads enabled, but reject REST API create and update operations for this post type through `rest_pre_insert_ne_testimonials`; REST writes are not part of the plugin requirements. It has no archive and no taxonomies. Published testimonial permalinks use the `testimonials` rewrite slug. Define explicit administrative labels so the sidebar menu is “Testimonials” and the post type screens use testimonial-specific singular and action labels, including “Testimonial,” “Add New Testimonial,” and “Edit Testimonial,” instead of WordPress's default “Posts” labels. Use the `testimonials` text domain for translatable labels.

Configure the CPT with `capability_type => ['testimonial', 'testimonials']` and `map_meta_cap => true`. WordPress's `get_post_type_capabilities()` generates these meta capabilities:

- `edit_testimonial`
- `read_testimonial`
- `delete_testimonial`

It generates these primitive capabilities:

- `edit_testimonials`
- `edit_others_testimonials`
- `publish_testimonials`
- `read_private_testimonials`
- `delete_testimonials`
- `delete_private_testimonials`
- `delete_published_testimonials`
- `delete_others_testimonials`
- `edit_private_testimonials`
- `edit_published_testimonials`
- `read`

The installed WordPress core also generates the general primitive `read` capability when `map_meta_cap` is enabled; this is in addition to the ten testimonial-specific primitive capabilities listed above. `create_posts` defaults to `edit_testimonials`. During activation, grant the required testimonial-specific primitive capabilities to the Administrator role. The general `read` capability is part of the mapping but does not need to be explicitly granted by the plugin. Do not assign the three meta capabilities directly. Runtime authorization relies on capabilities, not role-name checks. Other users or roles may be granted capabilities manually. Capabilities are not removed on deactivation. Deletion uses WordPress's standard Trash behavior.

Plugin business logic uses `pending` and `publish` only. Visitor submissions are created as `pending`; only `publish` testimonials appear publicly. WordPress retains responsibility for its normal post lifecycle and Trash mechanics.

## 6. Data Model and Post Meta

Each testimonial is a `ne_testimonials` post. Plain-text testimonial text is stored in `post_content`. `post_title` is generated from First Name and Last Name and is not independently editable. When either name changes, plugin logic updates the generated title. For a new testimonial, WordPress generates the initial slug from that title. Later name changes preserve the existing `post_name`. `post_date` stores the creation date and is editable by administrators.

Register the following single-value fields through the WordPress Post Meta API. All have `show_in_rest => false`:

| Field | Meta key | Type | Storage |
|---|---|---|---|
| First Name | `_ne_testimonial_first_name` | string | Required |
| Last Name | `_ne_testimonial_last_name` | string | Required |
| Email | `_ne_testimonial_email` | string | Required and private |
| Company | `_ne_testimonial_company` | string | Empty string when omitted |

Email is available to administrators and must never be rendered on the frontend. The shortcode is `[NE_TESTIMONIALS]`; the administrator creates its containing page manually. The plugin does not create that page.

## 7. Admin Interface and Meta Box

Use WordPress's standard post editing interface and CPT list table for testimonial management. The list table has Author, Excerpt, Status, and Date columns. The Status column communicates whether a testimonial is published or unpublished. Provide a status filter, sorting by date and author, and standard WordPress edit and Trash operations. Disable Gutenberg for `ne_testimonials` and remove its standard editor support. Provide a custom server-rendered Meta Box containing First Name, Last Name, Email, Company, and a textarea for testimonial text. The four metadata fields are not available through the REST API. The textarea edits `post_content`.

Intercept classic `post.php?action=editpost` submissions on `admin_init`, before WordPress dispatches its core edit handler. Identify only testimonial submissions, verify the standard WordPress update nonce and the plugin meta box nonce, and check the user's edit or create capability. Validate and sanitize all five fields before WordPress processes the save. On failure, retain only whitelisted field and error identifiers in a one-time transient addressed by an opaque token, redirect to the appropriate testimonial screen, and exit before the core handler. Display the mapped field-specific notice only on an authorized testimonial edit screen.

On success, retain validated, normalized, unslashed values in request-local state. Assign `wp_slash( $validated_content )` to `$_POST['content']` and `wp_slash( $generated_title )` to `$_POST['post_title']` before the normal `edit_post()` → `_wp_translate_postdata()` → `wp_update_post()` flow. For an existing testimonial, supply its existing `post_name`, slashed with `wp_slash()`, so name changes do not alter its slug. For the auto-draft used by Add New, omit `post_name` so WordPress can generate the initial slug from the generated title when the post is saved with a status that permits slug generation. In `save_post_ne_testimonials`, use the retained validated values to update the four existing metadata fields without revalidating raw request input. Scope state to the intercepted operation and expected post ID, and consume/clear it before metadata writes to prevent reuse during nested or unrelated saves. Pass metadata values to `update_post_meta()` using `wp_slash()`.

The same business validation and content rules apply to admin creation/editing and visitor submissions. Administrators can edit all four meta fields, testimonial text, status, and creation date. Initial creation date is assigned by WordPress; editing the date is available after creation. The generated title is maintained from the name fields and cannot be independently edited.

## 8. Settings Architecture

Provide a dedicated settings page and store all settings together in the single WordPress option `ne_testimonials_settings`, using WordPress's options/settings APIs. The setting names and defaults are:

| Setting | Default |
|---|---|
| Testimonials Page Title | `Testimonials` |
| Testimonials Per Page | `10` |
| Excerpt Length | `150` words |
| Sorting Order | Newest first |
| Allow Testimonial Submissions | Yes |
| Enable CAPTCHA | No |
| CAPTCHA Site Key | Empty |
| CAPTCHA Secret Key | Empty |

Validate setting values against their expected type and allowed choices when saving, and escape them for their output context. Do not add settings beyond those listed in the Business Requirements.

## 9. Frontend Rendering and Shortcode

The `[NE_TESTIMONIALS]` shortcode renders the configurable heading and a paginated list of published testimonials. Query order is newest first by default or oldest first as configured, based on `post_date`; page size defaults to 10. Display dates using the WordPress General Settings date format.

Use the configurable word threshold (default 150) for excerpts. When content exceeds the threshold, render an excerpt, a `Show full text` link, and the complete content already in the HTML. Activating the link reveals the full content inline and removes the link; no further HTTP request or toggle-back behavior is required. Use vanilla JavaScript for this interaction.

When submissions are enabled, render a `Write a testimonial` link and a form on the same page, hidden initially. The link reveals the form. When submissions are disabled, render neither. On success, display exactly: `Your testimonial has been submitted for review by our administrators.`

Escape dynamic output according to its HTML, attribute, URL, or other context. Testimonial markup is restricted and sanitized as specified in Section 11.

## 10. Submission and AJAX Flow

Submit through `admin-ajax.php` and support authenticated and unauthenticated visitors. Include and verify a WordPress nonce as request-intent protection; it does not replace validation or capability checks where applicable. The endpoint checks the current submissions setting and rejects requests server-side when submissions are disabled, regardless of form visibility.

The handler validates and sanitizes all request data, performs CAPTCHA verification when configured as required by Section 12, creates the testimonial with `wp_insert_post()` and `pending` status, and writes the four fields with the Post Meta API. Return results using WordPress JSON response helpers. Responses to visitors must not disclose sensitive internal error details. Repeated submissions with the same email address are allowed without a count limit.

## 11. Validation, Sanitization, and Escaping

Apply identical server-side business validation to frontend submissions and administrative creation/editing:

| Field | Required | Maximum |
|---|---:|---:|
| First Name | Yes | 30 characters |
| Last Name | Yes | 30 characters |
| Email | Yes | 50 characters |
| Company | No | 100 characters |
| Testimonial text | Yes | 5000 characters |

Email must pass email validation. HTML `maxlength` attributes may improve usability but do not replace server-side checks. Use appropriate WordPress sanitization and escaping APIs. Testimonial text is plain text: reject actual HTML markup rather than stripping it or allowing it through `wp_kses_post()`. Normalize line endings, preserve internal line breaks, and trim surrounding whitespace. Reject empty text and count the resulting text with a Unicode-aware function such as `mb_strlen( $text, 'UTF-8' )`; enforce the 5000-character maximum. The limit is characters, not bytes. Apply the same validation and sanitization procedure to frontend submissions and admin editing. Company is stored as an empty string when omitted. Validate all fields before persistence, sanitize values appropriately, and escape plain text for the output context while preserving line breaks when rendering.

Keep validated values unslashed in request-local state. When supplying validated content and title to the classic admin form data consumed by WordPress, use `wp_slash()` because core's form processing and post APIs expect slashed request data and unslash it at the database boundary. Likewise, pass `wp_slash()`ed validated metadata values to `update_post_meta()`, which unslashes values internally. Do not unslash validated state again. This preserves literal quotes, backslashes, and multiline text.

## 12. CAPTCHA Integration

Support Google reCAPTCHA v3 with settings for enable/disable, Site Key, and Secret Key. CAPTCHA is disabled by default. Skip verification when disabled or when either key is missing. When enabled with both keys configured, perform server-side verification and require a score of at least 0.5; the score threshold is fixed and not configurable.

Reject the submission if verification fails or the verification service is unavailable (fail closed). Use WordPress HTTP APIs for the server-side request. Do not expose keys or sensitive verification details in frontend output. Administrator email notifications are out of scope for v1.0.0.

## 13. Testing and Static Analysis

Unit tests use PHPUnit. Integration tests use PHPUnit with the WordPress Test Suite, which provides the isolated WordPress test environment. Loading the regular development site's `public/wp-load.php` is not a substitute for the WordPress Test Suite. See [Testing](TESTING.md) for the operational database setup, provisioning, and test commands.

Use the project-level PHPStan with the WordPress extension. No PHPStan baseline is used. The current repository configuration analyzes plugin code under `wp-content/plugins/`, excludes `vendor/` and `tests/`, and sets analysis level 5 with a 512 MB memory limit through the Composer script. Keep development tooling at project level.

## 14. Build and Release

GitHub Actions run tests and build release artifacts. Pushing a `v*` tag builds the plugin release ZIP, including the plugin-local `vendor/`, and publishes it as a GitHub Release. The ZIP must be self-contained with respect to Composer and must not require the parent project's Composer files or root `vendor/`. Exact workflow jobs, archive filename, and build command are implementation planning details.

## 15. Privacy and Operational Considerations

Email is private testimonial data: keep it available to administrators for management, exclude it from frontend rendering and REST exposure, and avoid logging or returning it in public responses. Do not impose email uniqueness or submission-count restrictions. Store only current testimonial data; no edit history or audit log is required. Use WordPress Trash for deletion. Store CAPTCHA credentials as plugin settings and do not disclose them in rendered output or diagnostics. No administrator email notifications are included in this release.

---
