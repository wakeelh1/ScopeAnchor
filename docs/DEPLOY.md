# Deploy and live test

Goal: ScopeAnchor running on a free host with a real link, then a full test on that link.

## 1. Prepare on your computer

Run these in the Laragon Terminal.

1. Make sure the tests pass:
   ```
   php artisan test
   ```
2. Build the frontend files. The host may not build them for you, so we commit them:
   ```
   npm run build
   git add -f public/build
   ```
   The `-f` is needed because `public/build` is normally ignored by git.
3. Create an app key for the live site and copy the output somewhere safe:
   ```
   php artisan key:generate --show
   ```
4. Commit and push:
   ```
   git status
   git add .
   git commit -m "Phase 9: deploy files"
   git push
   ```
   Check that `.env` is NOT in the list before you commit.

## 2. Create the app on Wasmer

1. Go to https://wasmer.io and sign in with GitHub. The free Hobby plan needs no card.
2. Open https://wasmer.io/new?intent=laravel and choose the `ScopeAnchor` repository. It is private, so allow Wasmer to see it when GitHub asks.
3. Before the first deploy, add the environment variables from `.env.production.example`. Use the dashboard, not a file.
4. Create the managed MySQL database from the Wasmer dashboard and copy its host, name, user and password into the `DB_` variables.
5. Deploy. Every push to GitHub deploys again.

## 3. Create the tables on the live database

The live database is empty. It needs the tables, and optionally the demo data. How to run this depends on what the Wasmer dashboard offers (a console, or a database address you can reach from your computer). Follow what the dashboard shows and ask for help with the exact step.

Only run the seeder if you want the demo accounts on the live site:
```
php artisan migrate --force
php artisan db:seed --force
```
For a public demo, change the demo passwords after seeding, or register a new account instead.

## 4. Live test checklist

Use the live link and a private window for the client.

Basics
- The site opens on https and the style looks right (fonts and colors load).
- `/.env` and `/storage/logs/laravel.log` show a 404 page, not a file.
- A wrong page shows the 404 page, not a debug screen.

Freelancer flow
- Register a new freelancer account and log in.
- Create a project. Add a few deliverables, an exclusion and a note. Submit the scope.
- Create a client link. Copy it. The address must start with https.
- Click Email link to client (only if email is set up).

Client flow (private window)
- Open the link. Ask for changes with a note. Check the freelancer sees the note.
- Submit again. Approve with a name. Check the project is Active.
- Reload the client link. It should be read only.

AI and change requests
- Add a client request that is inside the scope. Expected: Included.
- Add one that is clearly extra. Expected: Extra.
- Add a Roman Urdu request. Check the verdict makes sense.
- Mark one as Extra work with a cost and send it. Approve it as the client.
- Check the new Version 2, the new price and the new deadline.

Security
- Open the client link with one letter changed. It must show "This link is not valid".
- Create a new link. The old one must stop working.
- Log in as a second freelancer. They must not see the first freelancer's projects.
- Log in as admin. Turn a freelancer off and check they cannot log in.

Run the 30 messages from `docs/ai-test-messages.md` and fill in the results sheet. Save screenshots for the project report.

## 5. If something goes wrong

- Blank page or error 500: check the logs in the Wasmer dashboard. Set `APP_DEBUG=true` only for a minute, then set it back to `false`.
- Style missing: `public/build` was not committed. Run step 1.2 again.
- "Too many redirects" or http links: `APP_URL` must start with https.
- AI always says "not available": check `GEMINI_API_KEY` in the dashboard and the free limit of the model.
- If Wasmer does not work for you, the project still runs locally for the demo with `php artisan serve`.
