# Giusti Riccardo

Author portfolio built with Vue, PHP, and MySQL.
Public website: giustiriccardo.it

## Local setup

1. Run `mise install` (installs Mago, the PHP formatter and linter), then `npm ci`.
2. Copy `config/.env.example` to `config/.env` and fill in the site, database and mail settings. Copy `config/config.example.php` to `config/config.php`. PHP reads the adjacent `.env` directly on each load. Keep every key, use double quotes and one line per value. Dollar signs, backslashes and semicolons are literal inside the quotes.
3. Import `database/schema.sql` into a new MySQL database.
4. Run `npm run dev:api` and `npm run dev` in separate terminals.

Create an admin account with `php scripts/create-user.php email@example.com`.

## Admin chat

Enable PHP cURL and set `GENESYS_BASE_URL` (HTTPS including `/v1`), `GENESYS_MODEL` and `GENESYS_API_KEY` in the private `config/.env`. Existing installations need the AI mapping from `config/config.example.php` in their private PHP configuration. Sign in at `/#/admin` and open **Assistente AI** from the bottom right of any page.

The backend expects a bearer-authenticated Chat Completions endpoint. It sends the current question and up to four previous exchanges, subject to a 24,000-byte limit. The site keeps the conversation in memory until you sign out, reload the site or start a new chat. The provider may apply its own retention policy.

PHP adds the instructions and site manual from `config/chat-guide.md` and a predefined label for the current page. The browser sends the route name without URL parameters. The model may repeat information from the manual in its answers, so keep credentials and confidential material out of it.

The build copies only the guide from the project’s `config/` directory to `dist/production/public/config/chat-guide.md`. The deploy script updates it automatically. PHP reads the guide alongside the active `config.php`. Chat requires a nonempty guide.

The provider must accept native Chat Completions tools with automatic tool selection. PHP validates a single proposal for creating a book or moving one category before or after another. The browser resolves category names against the authenticated portfolio and displays a preview. Only confirmation invokes the existing authenticated upload, save or order APIs. Book visibility defaults to off. The selected cover goes directly to the site. The model receives neither the file nor the category lists. Cancelling discards the preview. If an upload succeeds but saving fails, the uploaded file may remain unused.

Run `php tests/chat.php` to check message validation, page context and tool arguments without credentials. Run `npm test` to check previews and API dispatch.

## Build and test

- `npm test` runs the JavaScript tests.
- `npm run check` checks formatting and lint: Vite+ for JS, Vue and CSS, Mago for PHP. `npm run fix` fixes what it can. A pre-commit hook runs the same fixes on staged files.
- `npm run build` writes the production build to `dist/production/public/`.
- `npm run build:dev` writes the development build to `dist/development/public/`.

## Deployment

Put FTP credentials in `.env.local` (`DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PASS`, `DEPLOY_PATH`), then run `npm run deploy:check` to preview and `npm run deploy` to publish. The script needs `lftp`. It never uploads or deletes `uploads/` or `config/config.php`, and never deletes anything on the server.

Deploy the contents of `dist/production/public/`, including hidden files. On shared hosting, use `giustiriccardo.it/config/` alongside `api/`. Keep its `.htaccess` set to `Require all denied`. Verify that requesting `/config/chat-guide.md` returns HTTP 403 before installing credentials. Upload `config.php` and `.env` manually to this protected directory. The deploy script preserves both files and `uploads/`.

An explicit absolute `APP_CONFIG_FILE` takes precedence. Otherwise PHP looks for `config/config.php` inside the site first and falls back to the parent directory for local development. For an external configuration, maintain `chat-guide.md` beside that PHP file manually.

For existing servers, the current PHP configuration stays active until you migrate it manually. Back it up privately. Create the adjacent `.env` from the template using the server’s own values, then install `config/config.example.php` as `config.php`. If you use `APP_CONFIG_FILE`, place `.env` beside that PHP file. Verify database and mail access before retiring the backup. The root `.env.local` remains separate for deployment credentials.

For older databases, apply any pending scripts in order: `upgrade-photos.sql`, `upgrade-book-categories.sql`, then `upgrade-book-order.sql`.
