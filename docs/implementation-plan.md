# Testimonials WordPress Plugin — v1.0.0 Implementation Plan

This roadmap divides implementation into reviewable stages. The Technical Specification is the authoritative source for approved requirements and architecture. Detailed task breakdowns for Stages 5–9 will be added later, before implementation of those stages.

## Overall Implementation Roadmap

### Stage 1 — Project and Plugin Bootstrap

- **Objective:** Establish the standalone plugin structure, local Composer setup, entry point, startup coordination, and lifecycle hooks.
- **Expected outcome:** WordPress recognizes a self-contained plugin that can be initialized and activated/deactivated, with its bootstrap verified.
- **Main scope:** Plugin directory and initial files, plugin-local Composer configuration, entry point, bootstrap class, activation/deactivation classes, and incremental verification.

#### Stage 1 — Project and Plugin Bootstrap: Detailed Tasks

Implement these tasks in order. Keep each task independently reviewable and small enough for a separate Codex assignment. Run relevant checks throughout development; Task 1.6 is the final verification of Stage 1, not the first time these checks are run.

##### Task 1.1 — Plugin Directory Structure

- **Objective:** Create the plugin's initial directory and required files.
- **Scope:** Create `wp-content/plugins/testimonials/`, add `testimonials.php` with a valid WordPress Plugin Header, and add one `index.php` in the plugin root. Do not create empty directories or files for future functionality, or add `index.php` files to subdirectories.
- **Dependencies:** None; this establishes the files used by subsequent tasks.
- **Acceptance Criteria:**
  - The plugin root directory exists.
  - The two agreed files exist.
  - No unnecessary directories or placeholder files have been created.

##### Task 1.2 — Plugin Composer Configuration

- **Objective:** Configure plugin-local runtime autoloading and dependency metadata.
- **Scope:** Add plugin-local `composer.json` with package name `northernexposure/testimonials`, PHP requirement `^8.4`, namespace `NorthernExposure\Testimonials\` mapped to `src/`, and no runtime dependencies. Keep development dependencies in the repository-level Composer configuration. Do not modify the root `composer.json`.
- **Dependencies:** Task 1.1.
- **Acceptance Criteria:**
  - Plugin-local `composer.json` exists.
  - The PSR-4 mapping is correct.
  - Composer validation succeeds.
  - No unnecessary dependencies are introduced.

##### Task 1.3 — Plugin Entry Point

- **Objective:** Complete the main plugin file as the plugin's runtime entry point.
- **Scope:** In `testimonials.php`, provide the WordPress Plugin Header and the plugin's main constants, load the plugin-local `vendor/autoload.php`, and load the main `Plugin` bootstrap class. Keep general initialization logic out of the entry point.
- **Dependencies:** Tasks 1.1 and 1.2.
- **Acceptance Criteria:**
  - The entry point performs only the agreed responsibilities.
  - Runtime autoloading does not depend on the parent project's Composer autoloader.
  - Register activation and deactivation callbacks using `register_activation_hook()` and `register_deactivation_hook()`, delegating lifecycle logic to the corresponding classes.

##### Task 1.4 — Plugin Initialization

- **Objective:** Implement the central class that coordinates plugin startup.
- **Scope:** Add `NorthernExposure\Testimonials\Plugin` in `src/Plugin.php`. It initializes plugin components, registers necessary WordPress hooks, and coordinates startup. Do not introduce a Service Container, Service Providers, or other unnecessary architectural layers.
- **Dependencies:** Tasks 1.1–1.3.
- **Acceptance Criteria:**
  - The bootstrap class is autoloadable.
  - Plugin initialization can be started through the main entry point.
  - Responsibilities remain consistent with the Technical Specification.

##### Task 1.5 — Activation and Deactivation

- **Objective:** Add lifecycle callbacks with responsibilities in their corresponding classes.
- **Scope:** Add `Activator` in `src/Activator.php` and `Deactivator` in `src/Deactivator.php`. Register their callbacks from the main plugin file using `register_activation_hook()` and `register_deactivation_hook()`. Keep lifecycle logic in those classes. CPT-related capabilities and rewrite-rule operations belong to the relevant later stage.
- **Dependencies:** Tasks 1.1–1.4.
- **Acceptance Criteria:**
  - Both lifecycle classes are autoloadable.
  - Activation and deactivation callbacks are registered correctly.
  - Lifecycle responsibilities are not unnecessarily mixed into the main entry point.

##### Task 1.6 — Bootstrap Verification

- **Objective:** Complete final verification of the Stage 1 bootstrap.
- **Scope:** Verify plugin-local Composer autoloading, WordPress plugin recognition, activation and deactivation, bootstrap loading, PHPStan analysis, and independence from the root Composer autoloader. Checks are performed incrementally during implementation; this task records final Stage 1 verification.
- **Dependencies:** Tasks 1.1–1.5.
- **Acceptance Criteria:**
  - Plugin-local Composer autoloading works.
  - WordPress recognizes the plugin.
  - The plugin activates and deactivates successfully.
  - The bootstrap class loads without PHP errors or warnings.
  - PHPStan reports no issues in the plugin code.
  - Plugin runtime loading does not depend on the root Composer autoloader.
- **Verification Results (2026-12-09):**
  - Generated the plugin-local Composer autoloader successfully from its existing `composer.json`; verified `Plugin`, `Activator`, and `Deactivator` autoload without loading the root Composer autoloader.
  - WordPress recognized the plugin. WP-CLI deactivation and activation both succeeded, and the plugin was left active as it was before verification.
  - WP-CLI loaded the plugin bootstrap without PHP errors or warnings.
  - PHP syntax checks passed for the entry point and all three Stage 1 classes.
  - PHPStan completed with no errors after excluding nested plugin `vendor/` directories, which contain generated Composer files rather than plugin source.

### Stage 2 — Custom Post Type and Capabilities

- **Objective:** Add the testimonial content type and its agreed access-control and URL behavior.
- **Expected outcome:** Testimonials have the specified WordPress registration, capabilities, rewrite behavior, and lifecycle integration.
- **Main scope:** `ne_testimonials` registration, capabilities, rewrite rules, activation behavior, and deactivation behavior.

#### Stage 2 — Custom Post Type and Capabilities: Detailed Tasks

Implement these tasks in order. The Stage 1 bootstrap and lifecycle classes are prerequisites. The Technical Specification is the authority for post type, capability, and lifecycle behavior.

##### Task 2.1 — Register the Testimonial Post Type

- **Objective:** Register testimonials as a WordPress custom post type with the specified visibility and URL behavior.
- **Scope:** Register `ne_testimonials` during normal plugin loading. Set `public`, `publicly_queryable`, `show_ui`, and `show_in_rest` to `true`; disable its archive and taxonomies; set the published permalink rewrite slug to `testimonials`. Keep REST reads available, but reject REST create and update requests for this post type. Configure `capability_type` as `['testimonial', 'testimonials']` and enable `map_meta_cap`. Define explicit administrative labels, including `menu_name` as “Testimonials,” plus singular and action labels such as “Testimonial,” “Add New Testimonial,” and “Edit Testimonial,” using the `testimonials` text domain.
- **Dependencies:** Stage 1 Tasks 1.1–1.4 (plugin files, entry point, and initialization).
- **Acceptance Criteria:**
  - WordPress registers `ne_testimonials` with the specified settings.
  - REST reads remain available; REST create and update requests for testimonials are rejected.
  - It has no archive or taxonomies, and published testimonials use the `testimonials` URL slug.
  - Its capabilities are generated using the specified capability type and meta capability mapping.
  - The admin sidebar and post type screens use the specified testimonial labels rather than the default “Posts” labels.
  - Registration does not flush rewrite rules on ordinary requests.

##### Task 2.2 — Grant Testimonial Capabilities on Activation

- **Objective:** Give the Administrator role the testimonial permissions required by the post type.
- **Scope:** During plugin activation, grant the ten testimonial-specific primitive capabilities generated by the post type: `edit_testimonials`, `edit_others_testimonials`, `publish_testimonials`, `read_private_testimonials`, `delete_testimonials`, `delete_private_testimonials`, `delete_published_testimonials`, `delete_others_testimonials`, `edit_private_testimonials`, and `edit_published_testimonials`. Do not explicitly grant the general `read` capability or assign the three meta capabilities directly.
- **Dependencies:** Task 2.1 (the post type’s capabilities must be defined); Stage 1 Task 1.5 (activation callback and `Activator` class).
- **Acceptance Criteria:**
  - Activation grants all ten testimonial-specific primitive capabilities to the Administrator role.
  - The `read` capability and the meta capabilities `edit_testimonial`, `read_testimonial`, and `delete_testimonial` are not explicitly added by the plugin.
  - Runtime authorization uses WordPress capabilities rather than role-name checks.

##### Task 2.3 — Integrate Rewrite Flushing with Plugin Lifecycle

- **Objective:** Keep testimonial permalinks current when the plugin is activated or deactivated.
- **Scope:** Ensure the post type is registered before flushing rewrite rules during activation. Flush rewrite rules on activation and deactivation through the existing lifecycle classes. Keep capabilities granted during activation when the plugin is deactivated.
- **Dependencies:** Task 2.1; Stage 1 Task 1.5 (activation and deactivation hooks and classes).
- **Acceptance Criteria:**
  - Activation registers the post type before flushing rewrite rules.
  - Deactivation flushes rewrite rules.
  - Deactivation does not remove capabilities granted during activation.
  - Rewrite rules are not flushed on ordinary requests.

##### Task 2.4 — Verify Post Type, Access, and Lifecycle Behavior

- **Objective:** Confirm the Stage 2 behavior works in the project’s WordPress environment.
- **Scope:** Verify post type registration and settings, the Administrator’s capabilities after activation, capability-based access, published permalink behavior, and activation/deactivation rewrite flushing. Check the plugin’s PHP syntax and static analysis as applicable.
- **Dependencies:** Tasks 2.1–2.3.
- **Acceptance Criteria:**
  - WordPress recognizes the post type with the required settings.
  - The Administrator receives the required primitive capabilities on activation.
  - Published testimonial URLs use the configured rewrite slug after activation.
  - Activation and deactivation complete with rewrite rules flushed, while ordinary requests do not trigger a flush.
  - Relevant syntax and static analysis checks pass; any behavior that cannot be verified is recorded.

### Stage 3 — Testimonial Data Management

- **Objective:** Support consistent administrative creation and editing of testimonial data.
- **Expected outcome:** Testimonial fields, generated titles, validation, and persistence follow the Technical Specification.
- **Main scope:** Post metadata, administrative Meta Box, generated titles, shared validation rules, and data persistence.

#### Stage 3 — Testimonial Data Management: Detailed Tasks

##### Task 3.1 — Register Testimonial Metadata

- **Objective:** Define the four testimonial fields in WordPress's Post Meta API.
- **Scope:** Register First Name (`_ne_testimonial_first_name`), Last Name (`_ne_testimonial_last_name`), Email (`_ne_testimonial_email`), and Company (`_ne_testimonial_company`) as single-value string metadata for `ne_testimonials`. Set `show_in_rest` to `false` for all four fields.
- **Dependencies:** Stage 2, including registration of the `ne_testimonials` post type.
- **Acceptance Criteria:**
  - WordPress recognizes all four fields as single-value string metadata for testimonials.
  - None of the fields is exposed through the REST API.
  - Email remains available for administrative management.

##### Task 3.2 — Add the Administrative Testimonial Meta Box

- **Objective:** Let administrators manage testimonial author details in the standard post editor.
- **Scope:** Disable Gutenberg and remove standard editor support for `ne_testimonials`. Add a server-rendered Meta Box for First Name, Last Name, Email, Company, and testimonial text in a custom plain-text textarea backed by `post_content`. Support creating and editing testimonials, and provide appropriate labels and context-specific output escaping.
- **Dependencies:** Task 3.1; Stage 2 post type registration and capabilities.
- **Acceptance Criteria:**
  - The four fields appear in the `ne_testimonials` editor.
  - Administrators can enter and edit all four values.
  - Gutenberg and the standard editor are unavailable for testimonials; testimonial text is editable through the custom plain-text textarea.
  - Email is available in the admin editor but is not rendered on the frontend.

##### Task 3.3 — Implement Shared Testimonial Validation and Sanitization

- **Objective:** Apply the specification's business rules consistently to testimonial data.
- **Scope:** Provide reusable server-side validation and appropriate sanitization for administrative creation/editing and frontend submissions. Require First Name (30 characters), Last Name (30), Email (50 and valid), and Testimonial Text (5000); allow optional Company up to 100 characters. Treat testimonial text as plain text: reject actual HTML markup, normalize line endings, preserve internal line breaks, trim surrounding whitespace, reject empty text, and count the resulting text in Unicode characters. Store omitted Company as an empty string.
- **Dependencies:** Stage 1 plugin bootstrap; validation must be callable by both the admin save flow and the later frontend submission flow.
- **Acceptance Criteria:**
  - Server-side validation enforces all required fields, limits, and email validity.
  - Testimonial text is plain text; actual HTML markup is rejected, and line-ending, whitespace, and Unicode character-count rules are applied as specified.
  - Company is optional and stored as an empty string when omitted.
  - The same validation rules can be used for admin saves and frontend submissions.

##### Task 3.4 — Persist Administrative Testimonial Data

- **Objective:** Save all five validated testimonial fields atomically through the WordPress admin post-save flow.
- **Scope:** On `admin_init`, intercept classic `post.php?action=editpost` requests for testimonials before WordPress dispatches its core edit handler. Verify the standard update nonce and plugin Meta Box nonce, and check the user's create or edit capability. Validate and sanitize all five fields (First Name, Last Name, Email, Company, and testimonial text) before allowing the core save. If any field is invalid, abort the entire save so none of the five fields is persisted or updated, including generated `post_title` and `post_content`; do not partially save valid fields. For Add New, an invalid submission must not create a pending testimonial or any testimonial containing invalid values. Store only whitelisted field and error identifiers in a one-time transient addressed by an opaque token, redirect to the appropriate testimonial screen, and display a mapped field-specific notice only on an authorized testimonial edit screen. On success, keep validated normalized unslashed values in request-local state, assign `wp_slash()`ed testimonial text and generated title to the core form data, then let WordPress process the normal edit flow. In `save_post_ne_testimonials`, consume request-local state scoped to the expected operation and post ID before updating the four metadata fields; do not revalidate raw request input. Pass metadata values to `update_post_meta()` using `wp_slash()`. Preserve an existing testimonial slug on edits; omit `post_name` for the auto-draft so WordPress can generate the initial slug when saved with a status that permits slug generation. Support editing status and creation date through the core editor; WordPress assigns the initial creation date.
- **Dependencies:** Tasks 3.1–3.3; Stage 2 capabilities.
- **Acceptance Criteria:**
  - A valid admin save persists the four meta values and testimonial text from the same validated request.
  - If any of the five fields is invalid, the whole save is aborted: no field is partially persisted or updated, including `post_title` and `post_content`.
  - An invalid Add New submission does not create a pending testimonial or a testimonial containing invalid values.
  - Validation failures return the user to the appropriate screen and show a mapped field-specific notice only to an authorized user.
  - Initial creation date is assigned by WordPress and can be edited by administrators after creation.
  - Administrators can manage testimonial status through the standard editor.

##### Task 3.5 — Maintain Generated Testimonial Titles

- **Objective:** Keep each testimonial title synchronized with its author's name.
- **Scope:** Generate `post_title` from First Name and Last Name on creation and whenever either name changes. Prevent independent title editing. For an existing testimonial, supply its existing `post_name` so later name changes preserve the slug. For the Add New auto-draft, omit `post_name` so WordPress can generate the initial slug from the generated title when the post is saved with a status that permits slug generation.
- **Dependencies:** Tasks 3.1, 3.2, and 3.4.
- **Acceptance Criteria:**
  - A new testimonial's title is generated from its first and last name.
  - Changing either name updates the title.
  - The title cannot be independently edited.
  - A later name change does not replace the existing slug.

##### Task 3.6 — Complete the Testimonial Admin List Table

- **Objective:** Provide the specified overview and routine management controls for testimonials.
- **Scope:** Configure the CPT list table to show Author, Excerpt, Status, and Date; communicate published versus unpublished status; provide a status filter and sorting by date and author. Retain standard WordPress edit and Trash operations.
- **Dependencies:** Stage 2 post type registration; Task 3.4 for saved data and status behavior.
- **Acceptance Criteria:**
  - The list table includes the four specified columns.
  - The Status column distinguishes published from unpublished testimonials.
  - Administrators can filter by status and sort by date and author.
  - Standard edit and Trash operations work.

##### Task 3.7 — Verify Stage 3 Data Management

- **Objective:** Confirm administrative data management follows the specification.
- **Scope:** Verify metadata registration, Meta Box behavior, validation and sanitization, persistence, generated titles and slug handling, and list table controls. Add relevant tests in the project's existing PHPUnit structure and run applicable syntax checks and PHPStan analysis. Integration coverage should use the WordPress Test Suite when available; the regular development site's `public/wp-load.php` is not a substitute.
- **Dependencies:** Tasks 3.1–3.6.
- **Acceptance Criteria:**
  - Tests or documented checks cover the acceptance criteria for Tasks 3.1–3.6.
  - Relevant PHP syntax checks and PHPStan analysis pass.
  - Verification uses the documented test setup, and any behavior that cannot be verified is recorded.
- **Verification Results (2026-12-10):**
  - Added five PHPUnit unit tests for required values, email validity, name/email/company limits, optional Company normalization, allowed and unsafe markup, and Unicode/entity-aware testimonial text limits. The Unit suite passed with 5 tests and 23 assertions.
  - Read-only WP-CLI checks confirmed registration of all four meta keys as single-value strings with REST exposure disabled, all four Meta Box controls, the Author/Excerpt/Status/Date columns, sortable Author and Date columns, first-name/last-name author sort query configuration, and generated title/initial slug values from submitted names.
  - PHP syntax checks passed for `Plugin.php`, `TestimonialValidator.php`, and the new unit test. PHPStan and `git diff --check` passed.
  - The project does not provide a WordPress Test Suite environment. The existing PHPUnit bootstrap loads the regular development site, so no integration claim is made. Persistence through the admin save flow, preservation of a stored slug after later name changes, and list-table interactions in the admin UI remain unverified in the WordPress Test Suite.
  - These results predate the current plain-text validation and atomic admin-save requirements. The recorded markup/entity validation coverage does not establish compliance with the current rules; update the relevant tests and verify that invalid edits save none of the five fields and invalid Add New submissions create no testimonial.

### Stage 4 — Plugin Settings

- **Objective:** Provide the approved administrative settings through one dedicated settings page and persist validated values in the single `ne_testimonials_settings` option.
- **Expected outcome:** All eight approved settings are available with their specified keys, types, defaults, validation, and secret-key handling.
- **Main scope:** Settings API registration, settings page and controls, validation, persistence, and focused verification. Defaults are supplied through Settings API / `get_option()` default handling; activation does not write defaults to the database. Frontend consumption and submission/CAPTCHA behavior remain in their respective later stages.

#### Stage 4 — Plugin Settings: Detailed Tasks

##### Task 4.1 — Implement and Register the Settings Page

- **Objective:** Register the grouped option and expose the dedicated settings page to users with `manage_options`.
- **Scope:** Add one focused `NorthernExposure\Testimonials\Admin\PluginSettings` class. Register `ne_testimonials_settings`, its approved defaults, section, and eight fields through WordPress's Settings API. Connect the class through `Plugin::init()`. Do not introduce separate settings classes or implement later-stage behavior.
- **Expected files:** Create `wp-content/plugins/testimonials/src/Admin/PluginSettings.php`; modify `wp-content/plugins/testimonials/src/Plugin.php`.
- **Dependencies:** None.
- **Required tests:** Integration tests verifying option/default registration, settings-page capability, and presence of all specified fields.
- **Acceptance Criteria:**
  - The settings page is registered for `manage_options`.
  - One `ne_testimonials_settings` option contains the approved keys and defaults: `page_title` (`Testimonials`), `per_page` (10), `excerpt_length` (150), `order` (`DESC`), `allow_submissions` (true), `captcha_enabled` (false), `captcha_site_key` (empty string), and `captcha_secret_key` (empty string).
  - Defaults are available through Settings API / `get_option()` default handling and are not written during activation.
  - User-facing settings labels use the `testimonials` text domain.

##### Task 4.2 — Render Controls and Validate Saved Values

- **Objective:** Render the approved controls and validate submitted values before persisting the grouped option.
- **Scope:** Implement appropriate controls for all eight settings, validate types and allowed values, and implement the CAPTCHA secret password, preserve, and explicit-clear behavior.
- **Expected files:** Modify `wp-content/plugins/testimonials/src/Admin/PluginSettings.php`; add `tests/Integration/PluginSettingsTest.php` or extend the relevant existing integration test file.
- **Dependencies:** Task 4.1.
- **Required tests:** Integration tests covering valid and invalid values, numeric boundaries, checkbox behavior, rendered output escaping, password input behavior, and secret preservation and clearing.
- **Acceptance Criteria:**
  - `page_title`, `captcha_site_key`, and `captcha_secret_key` are strings.
  - `per_page` accepts integers from 1 through 100; `excerpt_length` accepts integers from 1 through 1000.
  - `order` accepts only `DESC` or `ASC`.
  - `allow_submissions` and `captcha_enabled` are persisted as booleans, including when their checkboxes are unchecked.
  - The secret key uses a password input that is always rendered empty, even when a value is stored.
  - An empty secret input preserves the existing secret; a separate clear checkbox explicitly clears it.
  - Invalid input cannot persist values outside the approved types, ranges, or choices; values are escaped for their output context.

##### Task 4.3 — Verify Stage 4

- **Objective:** Confirm the settings implementation meets the approved decisions and project conventions.
- **Scope:** Review Stage 4 changes and run focused tests and relevant project checks. Keep verification limited to settings; do not implement or test frontend consumption or submission/CAPTCHA behavior here.
- **Expected files:** No new files expected; adjust the Stage 4 implementation or tests if verification identifies defects.
- **Dependencies:** Tasks 4.1–4.2.
- **Required tests:** Run focused integration tests in the WordPress Test Suite, relevant PHPUnit tests, PHP syntax checks, and documented PHPStan analysis.
- **Acceptance Criteria:**
  - Tests cover defaults, option and settings-page registration, access capability, validation, control rendering, and secret preservation/clearing.
  - Relevant checks pass, and any environment limitation is recorded.
  - The changes remain scoped to Stage 4 settings.

### Stage 5 — Frontend Testimonials Listing

- **Objective:** Display published testimonials through the agreed shortcode.
- **Expected outcome:** Visitors can browse the listing with configured excerpts, inline full-text expansion, sorting, and pagination.
- **Main scope:** Shortcode, published testimonials display, excerpts, full-text expansion, sorting, and pagination.

#### Stage 5 — Frontend Testimonials Listing: Detailed Tasks

Implement these tasks in order. Use the existing grouped settings and WordPress APIs. This stage implements the listing only; the submission link and form are added in Stage 6.

##### Task 5.1 — Register the Testimonials Shortcode

- **Objective:** Provide the agreed `[NE_TESTIMONIALS]` entry point and configurable listing heading.
- **Scope:** Add one focused frontend shortcode component and connect it through `Plugin::init()`. The callback returns only the listing wrapper and configured heading; it must not print output directly. Read `page_title` from the existing grouped settings option, falling back to `Testimonials` if the option is missing or not an array, or if `page_title` is missing, not a string, or empty after trimming. Assume one shortcode instance per page. Do not query testimonials, render an empty-results message, create a page, or implement submission controls. Task 5.2 owns the query and empty-results state.
- **Expected files:** Create `wp-content/plugins/testimonials/src/TestimonialsShortcode.php`; modify `wp-content/plugins/testimonials/src/Plugin.php`; create `tests/Integration/TestimonialsShortcodeTest.php`.
- **Dependencies:** Stage 4 settings implementation.
- **Required tests:** WordPress integration tests for shortcode registration, configurable/default heading, the heading-only listing wrapper when no testimonials are present, and the callback's return-only contract (capture output while invoking it and assert that nothing was printed).
- **Acceptance Criteria:**
  - WordPress recognizes `[NE_TESTIMONIALS]` and its callback returns the listing markup.
  - The heading uses a non-empty string `page_title` and falls back to `Testimonials` for missing/malformed option data or a missing, non-string, or blank heading.
  - With no testimonials, the shortcode returns only the listing wrapper and heading; it does not render an empty-results message. Task 5.2 adds and tests that message.
  - The callback returns markup and prints nothing directly.
  - No page is created automatically and no submission UI is introduced in this task.

##### Task 5.2 — Query and Render Published Testimonials

- **Objective:** Display testimonial details with the approved sort order and date format.
- **Scope:** Use `WP_Query` for `ne_testimonials`, explicitly restricted to `publish`, and apply the configured `per_page` and `order` settings to a query ordered by `post_date`. Render each testimonial as an `<article>` with a heading for the author's full name, optional company, `<time datetime="...">` creation date, and a dedicated content container. Keep the existing outer wrapper and heading. Use consistent `ne-testimonials__*` and `ne-testimonial__*` classes. Format the displayed date using the WordPress General date format. Escape all dynamic output for its context, preserve plain-text line breaks, and never render email metadata. Do not create or enqueue JavaScript in this task; Task 5.3 creates and enqueues it for the expansion interaction, ideally only when at least one testimonial needs expansion.
- **Expected files:** Modify `wp-content/plugins/testimonials/src/TestimonialsShortcode.php`; extend `tests/Integration/TestimonialsShortcodeTest.php`.
- **Dependencies:** Task 5.1.
- **Required tests:** Integration coverage for published visibility when published, pending, draft, private, and trashed testimonials coexist; configured page size and ordering by `post_date`; semantic markup and metadata rendering; omitted company; machine-readable and displayed date formats; output escaping and plain-text line breaks; and email privacy. Verify Task 5.2 does not register or enqueue a listing script.
- **Acceptance Criteria:**
  - Only posts whose WordPress status is exactly `publish` are displayed.
  - Sorting follows the existing `order` setting and uses creation date (`post_date`).
  - The query respects the existing `per_page` setting.
  - The displayed date follows the General Settings date format.
  - Each testimonial uses the approved semantic structure and consistent CSS classes; the frontend shows names, optional company, and plain-text testimonial content, but never email addresses.
  - Task 5.2 creates or enqueues no JavaScript asset.

##### Task 5.3 — Implement Configured Excerpts and Inline Expansion

- **Objective:** Show complete short testimonials and provide inline expansion for longer ones.
- **Scope:** Use WordPress `wp_trim_words()` with the existing `excerpt_length` setting. When the content exceeds the configured word threshold, render the excerpt, the complete escaped text in initially hidden markup, and a translated `Show full text` link. Add the vanilla JavaScript asset and interaction to reveal the complete text and remove the link, enqueueing the asset only when at least one testimonial on the page needs expansion. No request or collapse behavior is required.
- **Expected files:** Modify `wp-content/plugins/testimonials/src/TestimonialsShortcode.php` and `wp-content/plugins/testimonials/assets/js/testimonials-listing.js`; extend `tests/Integration/TestimonialsShortcodeTest.php`.
- **Dependencies:** Task 5.2.
- **Required tests:** Integration tests for below, at, and above-threshold content; confirm complete text exists in the initial HTML; check translated link text and independent behavior for multiple testimonials on the page.
- **Acceptance Criteria:**
  - Content at or below the configured word threshold is displayed in full without an expansion link.
  - Longer content uses `wp_trim_words()`, has complete content present in the HTML, and initially hides that full content.
  - Activating `Show full text` reveals the full content inline and removes the link without an HTTP request or toggle-back behavior.

##### Task 5.4 — Add Pagination Using the Dedicated Query Parameter

- **Objective:** Allow visitors to navigate the configured number of published testimonials per page.
- **Scope:** Apply the existing `per_page` setting and use a dedicated `testimonial_page` URL query parameter for the listing page number. Generate navigation with WordPress pagination APIs and preserve the containing page URL. Assume one shortcode instance per page; do not add a setting or support multiple independent listings on one page.
- **Expected files:** Modify `wp-content/plugins/testimonials/src/TestimonialsShortcode.php`; extend `tests/Integration/TestimonialsShortcodeTest.php`.
- **Dependencies:** Task 5.2.
- **Required tests:** Integration tests for configured page size, first/middle/last pages, correct ordering across page boundaries, invalid/out-of-range page values, and suppression of pagination when only one page exists.
- **Acceptance Criteria:**
  - The listing uses the configured `per_page` value.
  - Page navigation uses the `testimonial_page` parameter and returns the correct ordered published results for each page.
  - Invalid page values cannot expose non-published records or produce malformed pagination.
  - Pagination controls are omitted when there is only one result page.

##### Task 5.5 — Verify Stage 5

- **Objective:** Confirm the frontend listing meets the specification and this task breakdown.
- **Scope:** Review Stage 5 changes and run focused WordPress integration tests, relevant PHP syntax checks, and documented PHPStan analysis. Keep verification limited to listing behavior; do not implement the Stage 6 submission form or Stage 7 CAPTCHA behavior.
- **Expected files:** No new files expected; adjust Stage 5 source or tests if verification identifies defects.
- **Dependencies:** Tasks 5.1–5.4.
- **Required tests:** Run the focused WordPress Test Suite integration tests for shortcode output, published-only querying, excerpts, expansion markup, conditional script enqueueing, and pagination, plus applicable syntax and static-analysis checks.
- **Acceptance Criteria:**
  - Tests cover the Stage 5 acceptance criteria above.
  - Relevant checks pass, and any environment limitation is recorded.
  - The implementation introduces no settings, dependencies, or submission/CAPTCHA behavior beyond the approved scope.

### Stage 6 — Frontend Submission Form

- **Objective:** Let visitors submit testimonials for administrator moderation.
- **Expected outcome:** Valid submissions are handled securely and created as pending testimonials, with the specified success response.
- **Main scope:** Submission form, AJAX handling, nonce verification, server-side validation, and creation of pending testimonials.

### Stage 7 — Google reCAPTCHA Integration

- **Objective:** Apply the approved Google reCAPTCHA v3 verification behavior to visitor submissions.
- **Expected outcome:** Verification follows the configured enablement and key rules, fixed score threshold, and fail-closed behavior.
- **Main scope:** Server-side Google reCAPTCHA v3 verification according to the Technical Specification.

### Stage 8 — Testing and Quality Assurance

- **Objective:** Confirm the completed plugin meets its behavioral, compatibility, and code-quality requirements.
- **Expected outcome:** Unit and integration coverage, PHPStan analysis, and final functional and compatibility checks are complete.
- **Main scope:** Unit testing, integration testing, PHPStan analysis, and final functional and compatibility checks.

### Stage 9 — CI/CD and Release

- **Objective:** Automate checks and production release packaging.
- **Expected outcome:** GitHub Actions build a self-contained plugin ZIP and publish GitHub Releases for `v*` tags.
- **Main scope:** GitHub Actions, automated ZIP builds, and GitHub Releases triggered by `v*` tags.

## General Implementation Principles

- Implement one task at a time.
- Review and accept each task before proceeding to the next.
- Run relevant tests and quality checks throughout development.
- Do not implement functionality belonging to a later stage prematurely.
- Do not introduce abstractions or dependencies without a demonstrated need.
- The Technical Specification takes precedence over assumptions made during implementation.
- Agree detailed task breakdowns for later stages before those stages begin.
