# Authentication Process

## General Rules

- Use native PHP session-based authentication.
- Use NetID and password for sign in.
- Support existing Laravel 5.6 bcrypt password hashes.
- Do not introduce an authentication framework or additional packages.
- Follow the database and security requirements in AGENTS.md.
- Do not change the database schema without approval.

## Application Files

- public/index.php displays the sign-in form and authentication errors.
- public/login.php handles sign-in POST requests.
- public/logout.php handles sign-out POST requests.
- public/dashboard.php is the protected landing page.
- src/Auth.php handles authentication, session management and
  authorization checks.
- src/Database.php provides PDO connections through getConnection().
- All public PHP pages must load config/bootstrap.php.

## Sign In

- Request NetID and password through the sign-in form.
- Submit credentials to /login.php using POST.
- Accept only POST requests in the login handler.
- Validate the CSRF token before processing credentials.
- Validate NetID against the users.netid column length.
- Validate the password without modifying its submitted value.
- Apply rate limiting to failed authentication attempts.
- Retrieve the user and associated organization using a PDO prepared
  statement with explicit column names.
- Require users.deleted_at IS NULL.
- Require organizations.deleted_at IS NULL.
- Verify the submitted password using password_verify().
- Return a generic authentication error for invalid credentials or
  inactive accounts.
- Redirect to index.php after unsuccessful authentication.
- Regenerate the session ID after successful authentication.
- Establish the authenticated session and redirect to dashboard.php.
- Use HTTP 303 redirects after processing form submissions.

## Password Handling

- Support the existing bcrypt hashes stored in users.password.
- Use native PHP password verification and hashing functions.
- Require new and changed passwords to contain at least eight characters,
  including a number, an uppercase letter and a lowercase letter.
- Never store or log plain-text passwords.
- Never include password hashes in session data or page output.
- Support future password hash upgrades using password_needs_rehash()
  and password_hash() after successful verification.
- Confirm the password hash upgrade policy before implementation.

## Session Management

- Use the session name defined in application configuration.
- Enable session.use_strict_mode and session.use_only_cookies.
- Use session cookies with a browser-session lifetime.
- Enable the HttpOnly cookie attribute.
- Enable the Secure cookie attribute when using HTTPS.
- Require HTTPS in production.
- Use the SameSite=Lax cookie attribute.
- Store the authenticated user's identifier and session timestamps.
- Use a 30-minute idle timeout.
- Use an eight-hour maximum authenticated session duration.
- Enforce both timeouts on the server.
- Retrieve current user and organization status during each protected
  request.
- End the session if the user or associated organization is soft deleted.
- Redirect unauthenticated users to index.php.

## Authorization

- Enforce authorization on the server for every protected request.
- Use Auth::requireEditorAccess() for create/edit pages to validate access,
  HTTP methods and POST CSRF tokens while preserving page-specific read,
  create and update permissions. Check archive permissions separately.
- Retrieve the current role using users.role and roles.pkey.
- Exclude soft-deleted roles from sign-in, active sessions, user assignment
  choices and role management queries.
- Require Auth::ROLE_ARCHIVE and a valid CSRF token to archive a role
  through the edit form. Set roles.deleted_at and record updated_by.
- Prevent archiving while any non-deleted user is assigned to the role.
- List assigned non-deleted users in the archive confirmation modal and
  disable the archive confirmation while assignments exist. Recheck
  assignments inside the archive transaction.
- Restrict public/users.php and its navigation link to authenticated
  users whose assigned role contains active Auth::USER_READ permission.
- Restrict public/organizations.php and its navigation link to authenticated
  users whose assigned role contains active Auth::ORGANIZATION_READ permission.
- Use Auth::ORGANIZATION_READ for read-only building and room navigation.
- Use Auth::BUILDING_CREATE and Auth::BUILDING_UPDATE for building creation
  and editing, and Auth::ROOM_CREATE and Auth::ROOM_UPDATE for room creation
  and editing.
- Display the Add Building button and permit creation mode in
  public/edit_building.php only with Auth::BUILDING_CREATE. Link each new
  building to the selected active organization.
- Open building rows in public/edit_building.php. Use organization read
  permission for read-only access and require Auth::BUILDING_UPDATE to save
  changes to an existing building. Navigate to rooms from the building page.
- Disable building form fields and hide Save changes for read-only users.
  Reject unauthorized building POST requests before processing form data.
- Require Auth::PARS_SETTINGS for the Settings navigation link and all
  requests to public/settings.php. Require a valid CSRF token for updates.
- Require Auth::RTKADMIN_READ for the manufacturer listing and editor.
  Require Auth::RTKADMIN_MANUFACTURER_CREATE for creation and
  Auth::RTKADMIN_MANUFACTURER_UPDATE for saving existing manufacturers.
  Require a valid CSRF token for both operations and permit read-only viewing.
- Require Auth::RTKADMIN_READ for the product listing and editor, with
  Auth::RTKADMIN_PRODUCT_CREATE for creation and Auth::RTKADMIN_PRODUCT_UPDATE
  for saving existing products. Require CSRF validation and an active
  manufacturer for updates. Load product and manufacturer search results on demand.
- Update the sole settings record using its database primary key. Display
  the State RTK password as an editable text field to authorized users.
- Use public/edit_room.php for room creation and editing within an active
  building. Require Auth::ROOM_CREATE to add rooms and Auth::ROOM_UPDATE
  to save existing rooms. Allow read-only access with Auth::ORGANIZATION_READ,
  disable form fields, and reject unauthorized POST requests.
- Reserve Auth::BUILDING_ARCHIVE and Auth::ROOM_ARCHIVE for future archive
  functionality. Do not implement building or room archiving yet.
- Validate that a building belongs to the selected organization and a room
  belongs to the selected building. Exclude soft-deleted records at every level.
- Require a building when listing rooms. Navigate from an organization
  to its buildings and then to the rooms within a selected building.
- Require Auth::ORGANIZATION_CREATE for the New Organization button and
  creation form, and Auth::ORGANIZATION_UPDATE for organization editing.
- Exclude archived organizations from editing and validate organization
  form fields against the database schema before saving.
- Require Auth::USER_CREATE for the New User button and for creating users
  through public/edit_user.php?new=1.
- Require Auth::USER_UPDATE for user editing links and for updating users
  through public/edit_user.php.
- Require Auth::USER_ARCHIVE and a valid CSRF token to archive an existing
  user through the edit form. Set users.deleted_at and record updated_by.
- Allow archiving any active user without assignment checks. End the
  session if the current user archives their own account.
- Generate a unique 10-character hexadecimal PID for new users. Keep
  the PID and NetID fixed when editing existing users.
- Require a password and matching confirmation for new users. Hash new
  and changed passwords with bcrypt and retain the existing password
  when both password fields are blank during editing.
- Validate selected roles and active organizations against database records.
- Restrict public/roles.php and its navigation link to authenticated
  users whose assigned role contains active permission ID 6.
- Restrict editing existing roles in public/edit_role.php to authenticated
  users whose assigned role contains active permission ID 7.
- Enable role editing links only for users with active permission ID 7.
- Require active permission ID 5 to display the New Role button and to
  access or submit public/edit_role.php?new=1. Let MySQL assign the role
  ID automatically.
- Use the permissions defined in roles.permissions.
- Define role-management permission IDs in the Auth class and use
  Auth::rolePermissions() for the create, read, update and archive checks.
- Store permission assignments as a JSON array of permissions.pkey values.
- Display all active permissions in the role editor directly from the
  permissions table. Check the permission IDs assigned in roles.permissions
  when loading the role editor.
- Save the role name, description and checked permission IDs together.
- Validate submitted IDs against the active permissions displayed in the
  editor. Preserve existing assignments outside the visible choices.
- Prevent stale permission forms from overwriting newer assignments.
- Validate the permission structure before granting access.
- Deny access when a required permission is absent or invalid.
- Confirm the permission structure and rules before implementing
  individual permission checks.

## Sign Out

- Accept only POST requests in the logout handler.
- Validate the CSRF token.
- Clear authenticated session data.
- Remove the session cookie using its existing cookie settings.
- Destroy the server-side session.
- Redirect to index.php using HTTP 303.

## Remember Me

- Remove the Remember me checkbox for the initial implementation.
- Use standard session-based authentication.
- Obtain approval before introducing persistent authentication.
- If persistent authentication is required, design a separate database
  table for securely generated and hashed tokens, expiration dates and
  revocation.

## Security and Configuration

- Use Config::get() to retrieve application settings.
- Keep environment-specific settings in config/local.php.
- Use a generic message when authentication fails.
- Never expose credentials, password hashes, session IDs or tokens.
- Log authentication events without recording sensitive information.
- Prevent caching of protected pages containing confidential data.
- Confirm rate limiting thresholds and storage before implementation.
