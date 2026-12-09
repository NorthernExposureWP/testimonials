# Testimonials WordPress Plugin — v1.0.0 Implementation Plan

This roadmap divides implementation into reviewable stages. The Technical Specification is the authoritative source for approved requirements and architecture. Stage 1 is broken into agreed tasks; detailed task breakdowns for Stages 2–9 will be designed and approved separately before implementation of those stages.

## Overall Implementation Roadmap

### Stage 1 — Project and Plugin Bootstrap

- **Objective:** Establish the standalone plugin structure, local Composer setup, entry point, startup coordination, and lifecycle hooks.
- **Expected outcome:** WordPress recognizes a self-contained plugin that can be initialized and activated/deactivated, with its bootstrap verified.
- **Main scope:** Plugin directory and initial files, plugin-local Composer configuration, entry point, bootstrap class, activation/deactivation classes, and incremental verification.

### Stage 2 — Custom Post Type and Capabilities

- **Objective:** Add the testimonial content type and its agreed access-control and URL behavior.
- **Expected outcome:** Testimonials have the specified WordPress registration, capabilities, rewrite behavior, and lifecycle integration.
- **Main scope:** `ne_testimonials` registration, capabilities, rewrite rules, activation behavior, and deactivation behavior.

### Stage 3 — Testimonial Data Management

- **Objective:** Support consistent administrative creation and editing of testimonial data.
- **Expected outcome:** Testimonial fields, generated titles, validation, and persistence follow the Technical Specification.
- **Main scope:** Post metadata, administrative Meta Box, generated titles, shared validation rules, and data persistence.

### Stage 4 — Plugin Settings

- **Objective:** Provide the agreed administrative settings and persist validated values.
- **Expected outcome:** All approved settings are available with their specified defaults and validation.
- **Main scope:** Settings page, registration, validation, and persistence of all agreed settings.

### Stage 5 — Frontend Testimonials Listing

- **Objective:** Display published testimonials through the agreed shortcode.
- **Expected outcome:** Visitors can browse the listing with configured excerpts, inline full-text expansion, sorting, and pagination.
- **Main scope:** Shortcode, published testimonials display, excerpts, full-text expansion, sorting, and pagination.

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

## Stage 1 — Project and Plugin Bootstrap: Detailed Tasks

Implement these tasks in order. Keep each task independently reviewable and small enough for a separate Codex assignment. Run relevant checks throughout development; Task 1.6 is the final verification of Stage 1, not the first time these checks are run.

### Task 1.1 — Plugin Directory Structure

- **Objective:** Create the plugin's initial directory and required files.
- **Scope:** Create `wp-content/plugins/testimonials/`, add `testimonials.php` with a valid WordPress Plugin Header, and add one `index.php` in the plugin root. Do not create empty directories or files for future functionality, or add `index.php` files to subdirectories.
- **Dependencies:** None; this establishes the files used by subsequent tasks.
- **Acceptance Criteria:**
  - The plugin root directory exists.
  - The two agreed files exist.
  - No unnecessary directories or placeholder files have been created.

### Task 1.2 — Plugin Composer Configuration

- **Objective:** Configure plugin-local runtime autoloading and dependency metadata.
- **Scope:** Add plugin-local `composer.json` with package name `northernexposure/testimonials`, PHP requirement `^8.4`, namespace `NorthernExposure\Testimonials\` mapped to `src/`, and no runtime dependencies. Keep development dependencies in the repository-level Composer configuration. Do not modify the root `composer.json`.
- **Dependencies:** Task 1.1.
- **Acceptance Criteria:**
  - Plugin-local `composer.json` exists.
  - The PSR-4 mapping is correct.
  - Composer validation succeeds.
  - No unnecessary dependencies are introduced.

### Task 1.3 — Plugin Entry Point

- **Objective:** Complete the main plugin file as the plugin's runtime entry point.
- **Scope:** In `testimonials.php`, provide the WordPress Plugin Header and the plugin's main constants, load the plugin-local `vendor/autoload.php`, and load the main `Plugin` bootstrap class. Keep general initialization logic out of the entry point.
- **Dependencies:** Tasks 1.1 and 1.2.
- **Acceptance Criteria:**
  - The entry point performs only the agreed responsibilities.
  - Runtime autoloading does not depend on the parent project's Composer autoloader.
- Register activation and deactivation callbacks using register_activation_hook() and register_deactivation_hook(), delegating lifecycle logic to the corresponding classes.

### Task 1.4 — Plugin Initialization

- **Objective:** Implement the central class that coordinates plugin startup.
- **Scope:** Add `NorthernExposure\Testimonials\Plugin` in `src/Plugin.php`. It initializes plugin components, registers necessary WordPress hooks, and coordinates startup. Do not introduce a Service Container, Service Providers, or other unnecessary architectural layers.
- **Dependencies:** Tasks 1.1–1.3.
- **Acceptance Criteria:**
  - The bootstrap class is autoloadable.
  - Plugin initialization can be started through the main entry point.
  - Responsibilities remain consistent with the Technical Specification.

### Task 1.5 — Activation and Deactivation

- **Objective:** Add lifecycle callbacks with responsibilities in their corresponding classes.
- **Scope:** Add `Activator` in `src/Activator.php` and `Deactivator` in `src/Deactivator.php`. Register their callbacks from the main plugin file using `register_activation_hook()` and `register_deactivation_hook()`. Keep lifecycle logic in those classes. CPT-related capabilities and rewrite-rule operations belong to the relevant later stage.
- **Dependencies:** Tasks 1.1–1.4.
- **Acceptance Criteria:**
  - Both lifecycle classes are autoloadable.
  - Activation and deactivation callbacks are registered correctly.
  - Lifecycle responsibilities are not unnecessarily mixed into the main entry point.

### Task 1.6 — Bootstrap Verification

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

## General Implementation Principles

- Implement one task at a time.
- Review and accept each task before proceeding to the next.
- Run relevant tests and quality checks throughout development.
- Do not implement functionality belonging to a later stage prematurely.
- Do not introduce abstractions or dependencies without a demonstrated need.
- The Technical Specification takes precedence over assumptions made during implementation.
- Agree detailed task breakdowns for later stages before those stages begin.
