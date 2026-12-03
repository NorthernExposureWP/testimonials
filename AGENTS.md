# Project Overview

- This repository is a reusable WordPress development template, primarily for standalone plugin development.
- Each project cloned from this template has its own Git history and may add its own plugins and requirements.
- The repository provides WordPress Core and development infrastructure; it is not itself a sample plugin.
- Preserve the existing architecture and avoid adding project-specific functionality to the template without an explicit task.
- Use repository configuration as the source of truth for PHP, WordPress, PHPUnit, PHPStan, and Docker versions.

## Repository Layout

- `public/` contains WordPress Core and is the web document root.
- Root `wp-content/` contains project WordPress content. Plugins belong in `wp-content/plugins/`; themes belong in `wp-content/themes/`.
- Root `vendor/` contains project Composer dependencies.
- Do not modify WordPress Core, Composer dependencies, or generated files to implement project functionality. Do not modify files in `vendor/`. Modify `composer.json` and `composer.lock` only when dependency or project configuration changes are explicitly authorized by the user.
- Extend platform behavior through supported APIs, hooks, and filters.

## WordPress Development

- Prefer public, documented WordPress APIs.
- Check the installed project versions and consult official documentation when API behavior or compatibility is uncertain.
- Avoid deprecated or internal APIs unless a task explicitly requires them and their use is justified.
- Put new WordPress functionality in a plugin. Use theme code only for presentation or behavior that is strictly theme-dependent.
- Follow existing project conventions. Keep implementation straightforward and avoid abstractions that do not solve a demonstrated need.
- Use WordPress APIs for options, metadata, HTTP requests, scheduling, and other platform-managed behavior.

## Security and Data Handling

- Treat request data, database values, and third-party responses as untrusted.
- Validate values against expected types, formats, ranges, and allowed choices. Sanitize when transformation is appropriate.
- Escape output as late as possible using the function appropriate to its HTML, attribute, URL, JavaScript, or other context.
- Check user capabilities for authorization before privileged actions.
- Use WordPress nonces to verify request intent and help prevent CSRF. A nonce is not authentication or authorization and does not replace capability checks.
- For REST API routes, define an appropriate `permission_callback`; validate and sanitize registered arguments.
- Use prepared queries for any justified direct database query. Prefer platform APIs when they provide the required behavior.
- Do not expose secrets in source code, logs, command output, documentation, or responses.

## Testing and Verification

- Inspect the existing test setup and relevant documentation before choosing checks.
- Add or change tests when requested or when needed to verify implemented behavior. Do not add test frameworks, dependencies, or directory structures without a clear reason.
- Use the existing unit and integration test suites for their intended purposes.
- For WordPress behavior, verify runtime behavior in the project environment when practical.
- Run the project's documented syntax checks, static analysis, and tests that are relevant to the change.
- Do not modify tests merely to make them pass; confirm the underlying behavior and requirement.
- Report exactly which checks were run and their results. State what remains unverified if a check could not run.

## Project Documentation

- Consult `docs/ARCHITECTURE.md` for project structure and Composer autoloading conventions.
- Consult `docs/TESTING.md` for test organization and test commands.
- Consult `docs/CODE_QUALITY.md` for static-analysis instructions.

## Working with Codex

- Read the applicable instructions, Git status, and relevant files before making changes.
- Treat existing modified, staged, and untracked files as user-owned. Do not overwrite, discard, or reformat unrelated work.
- Make only changes needed for the requested task. For non-trivial tasks, analyze requirements and propose an implementation plan before making changes. Wait for the user's approval before implementing the plan.
- Do not change dependency versions, database structures, public interfaces, or project configuration beyond the task scope.
- Do not install, remove, or update dependencies unless explicitly authorized.
- Do not run destructive commands or modify external services without explicit authorization.
- Do not stage, commit, push, publish, or send messages unless explicitly requested.
- Use English for development communication and artifacts.
- Before finishing, inspect the diff and report the files changed, relevant decisions, checks performed, and limitations. Never claim a check passed unless it was run successfully.
