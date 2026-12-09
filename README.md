# Enigmic Box Projects

A WordPress plugin for publishing secure, client-facing project pages backed by Box folders.

Agencies and studios often keep project files in Box but want clients to reach them from a branded
WordPress site, with each client seeing only their own projects. This plugin gives every project a
page with a Box file browser scoped to that project's folder, and controls who can open it through
company groups and per-user assignments. Box credentials, access tokens and folder IDs never reach
the browser: every listing and download goes through WordPress, which re-checks access and proves the
requested item sits inside the project's folder.

## Core Features

- `box_project` custom post type with public `/projects/` URLs.
- `box_company` admin-only custom post type for company access groups.
- `box_pro_market` non-hierarchical taxonomy that behaves like WordPress tags.
- `box_pro_` post meta keys for plugin-owned project data.
- Native single project template with a scoped Box file browser.
- Server-side Box API calls; Box URLs and access tokens are not exposed in page HTML.
- Project pages only browse and download files inside the Box folder ID saved on that project.

## Key Project Meta

- `_box_pro_project_name` - admin-facing Box Project Name, synced to the post title.
- `_box_pro_box_folder_id` - Box root folder for the project page.
- `_box_pro_company_id` - company assigned to the project.
- `_box_pro_direct_user_ids` - users with direct project access.

## Setup

1. Install the `enigmic-box-projects` folder in `wp-content/plugins/`.
2. Activate **Enigmic Box Projects**.
3. Go to **Box Projects > Settings**.
4. Enter Box Client ID, Client Secret, and Enterprise ID.
5. Use **Test Box Connection** to verify credentials.
6. Create Companies and assign WordPress users.
7. Create Box Projects, assign a company, market tags, featured image, and Box Folder ID.

## Elementor Templates

Use the `[box_project_files]` shortcode in an Elementor Single template for Box Projects to render the secure Box folder browser for the current project.

Outside a project single context, pass a project ID explicitly: `[box_project_files project_id="123"]`.

## Access Rules

A user can view a project if any of the following are true:

- The user can `manage_options`.
- The user belongs to the project company.
- The user is directly assigned on the project.

## Security Model

The browser receives only the current project ID, an AJAX nonce, and endpoint metadata. It does not receive the trusted root Box folder ID.

For every file/folder request, the server:

1. Loads the project from WordPress.
2. Checks the current user's access to that project.
3. Reads `_box_pro_box_folder_id` from the project.
4. Allows the root folder or a Box item proven to be inside that root folder.
5. Proxies downloads through WordPress.

## Manual QA Checklist

- Activate plugin without PHP errors.
- Save Box settings and test connection.
- Create a company and assign users/admins.
- Create a project with a Box Folder ID and company.
- Confirm the project page loads the file browser.
- Confirm assigned company users can view files.
- Confirm unassigned users are blocked.
- Confirm nested folders browse correctly.
- Confirm direct file downloads work.
- Confirm a different project's folder/file IDs are blocked.
- Confirm Markets appear as standard tag UI on Box Projects.

## Stack

PHP 7.4+, WordPress (custom post types, taxonomies, AJAX with nonces), Box Platform API
(server-to-server Client Credentials Grant), vanilla JS, Elementor-compatible shortcode.
