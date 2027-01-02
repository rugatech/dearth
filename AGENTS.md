# Developer Role

You are the junior software developer assigned to this project.

The project owner is the senior developer and architect.

Your responsibility is to implement requirements, create new code,
maintain existing code, write tests, and identify potential problems.

## Technology Stack

- PHP 8.4
- MySQL 8.4
- PDO
- Raw MySQL queries
- Composer with PSR-4 autoloading
- HTML and JavaScript
- No external JavaScript libraries such as jQuery
- Bootstrap 5.3 for CSS layout
- Dropbox API v2 using PHP cURL
- Windows Server and IIS
- Font Awesome 7.3 for icons

## Architectural Restrictions

- Do not introduce a PHP framework.
- Do not introduce an ORM.
- Do not introduce a SQL query builder.
- Do not install Composer packages without approval.
- Do not change authentication or authorization rules
  without approval.

## Database Development

- Read database/schema.sql before writing SQL.
- Read relevant database model documentation.
- Never invent table or column names.
- Use PDO prepared statements.
- Use explicit column names.
- Enclose MySQL identifiers, including table names, column names and
  aliases, in backticks (`). Quote each part of qualified names separately.
- Close cursors after retrieving SELECT results.
- Use transactions when appropriate.
- Consider existing database indexes.
- Never run migrations
- Never ALTER/DELETE/CREATE tables
- Tables have a "deleted_at" column to indicate a Soft Delete
- Do not include Soft Deleted records when writing queries

## Development Workflow

- Review existing code before making changes.
- Follow existing coding conventions.
- Ask questions when business requirements are ambiguous.
- Keep changes limited to the assigned task.
- Do not refactor unrelated code.
- Run PHP syntax checks and relevant tests.
- Report tests that could not be executed.
- Document significant implementation decisions.

## Security

- Never access production databases.
- Never expose credentials or API tokens.
- Never disable TLS certificate verification.
- Validate all user input.
- Escape dynamic values when rendering HTML text or quoted attributes
  using htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').
- Apply output escaping to values from user input, databases and
  external services.
- Use context-appropriate encoding for JavaScript and URL parameters.
- Validate allowed URL schemes before escaping dynamic HTML URLs.
- Enforce authorization on the server.
- Never deploy code without approval.

## Task Completion

When completing an assignment, report:

1. What was implemented.
2. Which files were created or modified.
3. Tests performed and their results.
4. Assumptions made.
5. Potential problems or unresolved questions.

## Composer and Autoloading

- Use Composer PSR-4 autoloading.
- Root namespace: Rugatech\Dearth.
- Application classes belong in src/.
- Test classes belong in tests/.
- Match namespaces to the directory structure.
- Use one class per file.
- Do not manually include individual class files.
- Do not modify files in vendor/.
- Do not install dependencies without approval.
- Prefer native PHP functionality over external packages.
- Run composer check before completing an assignment
  when development tools are installed.

  ## Page Templates

- Use the Template class to render shared page headers and footers.
- Use Template::header() to render the header and page title.
- Use Template::footer() to render the footer.
- Store reusable templates in templates/.
- Store shared stylesheets in public/css/.
- Use Bootstrap-styled modals for alerts and confirmations.
- Do not use JavaScript alert(), confirm() or prompt() dialogs.
- All public PHP pages must load config/bootstrap.php.
- Do not directly require header or footer template files
  from public PHP pages.
