# Dropbox API Integration

## General Rules

- Use Dropbox API v2.
- Use PHP cURL for HTTP requests.
- Do not introduce a third-party Dropbox SDK.
- Use a reusable DropboxService class.
- Verify API endpoints against official Dropbox documentation.

## Authentication

- Use OAuth 2.0.
- Support automatic access token renewal.
- Store refresh tokens securely.
- Never hardcode access tokens.
- Never log authentication credentials.

## Error Handling

- Handle HTTP 401 authentication errors.
- Handle HTTP 409 Dropbox API errors.
- Handle HTTP 429 rate limiting.
- Respect Retry-After response headers.
- Set appropriate connection and request timeouts.

## Security

- Always verify TLS certificates.
- Validate uploaded files.
- Never expose Dropbox credentials to JavaScript.
- Do not log confidential file contents.

## Application Configuration

- All public PHP pages must load bootstrap.php.
- Use Config::get() to retrieve configuration values.
- Use dot notation for configuration keys.
- Only configuration files may directly access $_ENV.
- Environment-specific settings belong in config/local.php.
- Application defaults belong in config/*.php.
- Copy config/local.example.php to config/local.php when setting up
  an environment.
- Keep config/local.php out of version control and outside the IIS
  public document root.
- Update config/local.example.php with non-sensitive examples when
  introducing new environment-specific settings.
- Never read or modify the actual .env file.
- Never hardcode database credentials or API tokens.
- Never log or display sensitive configuration values.
- Use Database::getConnection() for PDO connections.
- Do not create additional configuration mechanisms.
