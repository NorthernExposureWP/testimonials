> **Document status:** Business Requirements approved.
> Technical architecture and implementation details are to be defined.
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

The status column must distinguish between published and unpublished testimonials.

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

The plugin must support two statuses:

- `pending` — unpublished testimonial awaiting moderation.
- `publish` — published testimonial visible on the frontend.

Administrators must be able to change the status of any testimonial in either direction.

A separate `draft` status is not required.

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