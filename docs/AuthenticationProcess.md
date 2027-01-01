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
- Retrieve the current role using users.role and roles.pkey.
- Restrict public/users.php to authenticated users with users.role = 1.
- Display the Users navigation link only to users with users.role = 1.
- Restrict public/roles.php and its navigation link to authenticated
  users with users.role = 1.
- Restrict public/edit_role.php to authenticated users with users.role = 1.
- Use the permissions defined in roles.permissions.
- Store permission assignments as a JSON array of permissions.pkey values.
- Display all active permissions in the role editor directly from the
  permissions table. Permission checkboxes are initially unchecked.
- Save only the role name and description until permission assignment
  editing is requested.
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
