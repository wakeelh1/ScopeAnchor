# ScopeAnchor

ScopeAnchor helps a freelancer and a client agree on what a project includes, and keeps both sides honest later.

The freelancer writes the scope. The client approves it through a secure link. When the client later asks for something new, an AI checks the message against the approved scope and suggests: Included, Extra or Unclear. The freelancer makes the final decision. Extra work becomes a change request, and when the client approves it, a new scope version is created.

Made for the Web Engineering semester project by Wakeel Hussain (BSE-24S-054).

## Main features

- Own register, login and logout with two roles: freelancer and admin.
- Projects with a scope made of deliverables, exclusions and notes.
- Scope versions. An approved version is locked. Every change creates a new version.
- Secure client link with no account. Only a hash of the token is stored, the link expires after 14 days and can be revoked.
- The client approves by typing their name, or asks for changes with a note.
- AI scope check using the Laravel AI SDK and a Gemini model. It understands English, Urdu and Roman Urdu.
- If the AI fails, the request is saved as Unclear with a note to review it manually. The app never breaks.
- Change requests with extra cost and days. When the client approves, the price and deadline are updated.
- Activity history for every project.
- Admin page to turn user accounts on or off.
- Optional "Email link to client" button.

## Tech

- Laravel 13 and PHP 8.3
- MySQL
- Blade, Tailwind CSS and a little vanilla JavaScript
- Laravel AI SDK with Google Gemini
- Pest for tests

## Run it on your computer (Windows with Laragon)

1. Install Laragon with PHP 8.3, MySQL and Node.js.
2. Open the Laragon Terminal and go to the project folder:
   ```
   cd D:\laragon\www\scopeanchor
   composer install
   npm install
   copy .env.example .env
   php artisan key:generate
   ```
3. Create an empty database called `scopeanchor` in MySQL and check the `DB_` lines in `.env`.
4. Add your Gemini key to `.env`. Never share it and never commit `.env`:
   ```
   GEMINI_API_KEY=your-key-here
   ```
5. Create the tables and the demo data:
   ```
   php artisan migrate:fresh --seed
   ```
6. Start the app in two terminals:
   ```
   npm run dev
   php artisan serve
   ```
7. Open http://127.0.0.1:8000

Always run `composer install`, not `composer update`, so everyone keeps the same package versions.

## Demo accounts

Both use the password `password`.

- Freelancer: `freelancer@scopeanchor.test`
- Admin: `admin@scopeanchor.test`

The demo data has a Bakery Website project with an approved scope and three client requests, and a Portfolio Website project with a draft scope.

## AI settings

The AI settings are in `config/scopeanchor.php` and can be changed in `.env`:

```
SCOPE_AI_PROVIDER=gemini
SCOPE_AI_MODEL=gemini-3.5-flash-lite
SCOPE_AI_FALLBACK_MODEL=gemini-3.1-flash-lite
SCOPE_AI_TIMEOUT=12
```

If the first model fails, the second one is tried. If both fail, the request is saved as Unclear and the freelancer reviews it manually. Free AI limits are small and can change, so this fallback matters.

A list of 30 test messages is in `docs/ai-test-messages.md`.

## Email

During development, `MAIL_MAILER=log` writes emails to `storage/logs/laravel.log`. To send real emails, put SMTP details in `.env`. The "Copy link" button always works without email.

## Tests

```
php artisan test
```

The tests use a temporary in-memory database (see `phpunit.xml`), so they never touch your real data. They never call the real AI, because it is replaced with a fixed answer. This needs the `pdo_sqlite` PHP extension, which Laragon enables by default.

## Security notes

- Passwords are hashed. Login attempts are limited.
- Roles are checked on the server. A user can only open their own projects (policy).
- The client link token is random, stored only as a hash, expires, can be revoked, and the pages are rate limited.
- The client pages tell the browser not to cache them and not to send the link in the Referer header.
- Every form uses a CSRF token. All output is escaped.
- An approved scope version cannot be edited.
- The AI only suggests. A message from a client is treated as data, never as instructions.
- The API key lives only in `.env`, which is not committed.

## Folder guide

- `app/Services` holds the business logic (scope versions, client links, change requests, AI check).
- `app/Ai/Agents` holds the AI agent.
- `app/Http/Controllers` and `app/Http/Requests` hold the web layer and validation.
- `app/Policies` holds the project access rules.
- `resources/views` holds the Blade pages.
- `tests` holds the Pest tests.
- `docs` holds the AI test messages.
