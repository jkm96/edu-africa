# 🎓 EduAfrika API

EduAfrika API is a public, open-source API that provides structured access to data on educational institutions across Africa — from universities and colleges to high schools and vocational training centers.

## 🌍 Project Purpose

Africa has a vast and diverse educational landscape, but reliable, standardized data is often scattered or unavailable. **EduAfrika API** addresses this by offering a centralized, developer-friendly platform for discovering and analyzing schools across the continent.

## 🧱 Core Features

- 🔍 Search and filter institutions by country, region, type, and accreditation
- 📚 View detailed academic programs including level, duration, and requirements
- 📍 Browse institutions by geographic location
- 🏷️ Categorize institutions using thematic tags (e.g., STEM, public, religious)
- 📞 Access contact channels such as email, phone, WhatsApp
- 📈 (Planned) Statistics


## 🚀 Use Cases

- Students researching schools and programs
- Developers creating EdTech apps
- Researchers analyzing access to education
- NGOs/governments tracking education infrastructure

## 🛠️ Tech Stack

- **Framework**: Laravel 12 (PHP 8.2+)
- **Database**: MySQL 8 or SQLite (both tested in CI)
- **Authentication**: none for reading; Sanctum tokens for writing; Fortify and emailed links for the panels
- **Panels**: Blade, Livewire 3 and Tailwind 4 (needs Node.js to build)
- **Documentation**: `/docs`, and OpenAPI in [docs/openapi.yaml](docs/openapi.yaml)

## ⚡ Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
npm ci && npm run build          # styles for the panels
php artisan migrate
php artisan db:seed              # optional: fictional sample data
php artisan serve
php artisan queue:work           # checks submissions, sends mail, runs batches
php artisan schedule:work        # nightly export and cleanup
```

Then create the system admin. Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` (at least 12 characters, with letters and numbers) and run:

```bash
php artisan db:seed --class=AdminSeeder    # in production, add --force
```

Remove `ADMIN_PASSWORD` from `.env` afterwards, then sign in at `/admin` and set up two-factor authentication.
Running the seeder again never changes an existing staff account. To add more, use the Users page or
`php artisan admin:invite someone@example.org --role=moderator`.

Submissions are not checked and emails are not sent unless a queue worker runs.
With `APP_ENV=local`, the link that confirms a submission is also written to the log in `storage/logs` right away.
Every email is logged there too when it is sent, with its address and subject.
Set `APP_URL` to the address you open in the browser, port included: links in emails point to it.
Restart the queue worker after changing `.env`, because it keeps the old values.

In production, also set `APP_ENV=production`, `APP_DEBUG=false`, a real `MAIL_MAILER`, and
`TRUSTED_PROXIES` if the app is behind a CDN or load balancer. Without `TRUSTED_PROXIES`, everyone
behind the proxy shares one rate limit. Limit the request body size in the web server too.
The panels need HTTPS in production, because sign-in cookies are then sent over HTTPS only.

### HTTPS and the web server

When `APP_URL` starts with `https://`, the app sends HTTP visitors to HTTPS and tells browsers to use only HTTPS for a year.

- **Behind a proxy or CDN, set `TRUSTED_PROXIES` before you change `APP_URL` to https.** Otherwise the app thinks every visit uses HTTP, and redirects forever.
- `/robots.txt` and `/sitemap.xml` are made by the app. Laravel's sample Nginx configuration has a `location = /robots.txt` block: remove it, or the file may be reported as missing.
- `public/.htaccess` turns on compression and caching in Apache (`mod_deflate`, `mod_headers`). For Nginx, add:

```nginx
gzip on;
gzip_types text/css text/plain text/csv application/javascript application/json application/yaml application/xml image/svg+xml;
location /build/assets/ { add_header Cache-Control "public, max-age=31536000, immutable"; }
```

Search engines are asked to list only the pages in [app/Support/Seo.php](app/Support/Seo.php), which also fill the sitemap.

## 🔌 Using the API

```bash
curl 'http://localhost:8000/api/v1/institutions?country=KE&type=university&sort=name&include=tags'
```

- Countries are ISO codes (`/api/v1/countries`); fixed values are in `/api/v1/reference`.
- To stay in sync, use `updated_since`. It does not report deletions, so also compare with a full export now and then.
- For the whole dataset, download `/api/v1/exports/institutions.csv` (also `.json`, and `programs`). It is rebuilt every night.
- Every answer has `success` and `message`, then `data`, or `errors` if some fields are not valid. Lists add `meta.pagination`.
- Limits: 60 requests a minute per IP address, 600 with a token.

## 🤝 Contributing data

Anyone can send a new institution or a correction at `/contribute`, or to `POST /api/v1/submissions` with
`"accept_licence": true`. Nothing is published before review.
By submitting, you agree to publish the data under [CC BY 4.0](LICENSE-DATA.md).

1. Without a token, the sender confirms their email address first.
2. Automatic checks flag likely duplicates, missing sources, suspicious text and accreditation changes.
3. A moderator approves or rejects. New, unflagged entries from partners are published automatically.

Partners can import up to 1000 institutions from a CSV file, at `/contribute/import` or `POST /api/v1/submissions/import`.
Without an account, one person can send five submissions an hour. Contributors can send 30 and partners 300, imports not included.

## 🛡️ Admin panel

Moderators and admins review submissions, edit institutions and undo mistakes at `/admin`.

- Staff have their own accounts (table `admins`, guard `admin`), separate from contributors (table `users`, guard `web`).
- While signed in, staff only see the admin panel. The homepage, `/contribute` and `/docs` send them back to it.
- Staff add institutions and import files in the panel.
- **Invite staff** under Users → Team, or with `admin:invite`. They need a password and two-factor authentication. A contributor who becomes a moderator is invited too, and keeps the contributor account.
- **Make someone a partner** under Users → Contributors, after they have signed in at `/contribute` once. Partners' clean entries are published without review, so check who they are first.
- **See who submitted** under Users → Senders: everyone who sent something, also without an account. Each address opens that person's submissions.
- **Hide an institution** with Deactivate on its page, with a reason that only staff see. It leaves the site, the API and the next downloads, but stays editable. Deleting also hides it, but it cannot be edited until restored.
- **Rebuild the downloads** under Institutions, if something must leave the public files before the nightly run. This needs the queue worker.
- **Erase a person's data** under Users → Senders or Contributors, when a contributor asks for it.
- **Your own account** is under Profile: name, password, two-factor authentication and signing out elsewhere.
- **Lost phone:** Users → Team, or `php artisan admin:reset-two-factor someone@example.org`.
- Changing a role or disabling an account ends that person's sessions and revokes their API tokens.

### Roles and tokens

| Role | Can |
|---|---|
| contributor | submit without confirming each time |
| partner | also import files and publish clean new entries |
| moderator | also edit records and review submissions |
| admin | also delete, restore, deactivate and manage users |

```bash
php artisan api:token someone@example.org --role=moderator --days=90
php artisan api:revoke someone@example.org
```

If an address has both a contributor and a staff account, add `--role` to say which one you mean.

### Reviewing in bulk

`POST /api/v1/admin/submissions/bulk-review` takes up to 100 `references` or one `batch_id`. Add
`"dry_run": true` to see the result first. Flagged submissions are skipped unless you list them and
send `"include_flagged": true`. Undo a whole batch with `POST /api/v1/admin/submissions/batches/{batch}/revert`.

## 🔒 Privacy and terms

The licences cover the code and the data. They do not cover running the site: **whoever runs a copy is responsible
for the personal data it collects**, and for following the law where they are.

- Set `LEGAL_OPERATOR`, `LEGAL_EMAIL` and `LEGAL_HOST` in `.env`. Until all three are set, `/privacy` and `/terms` return 404 and nothing links to them.
- The texts are in [resources/views/legal](resources/views/legal), written for Kenyan law. They are not legal advice: have a lawyer check them, and adapt them if you run your own copy.
- They describe what the code does. If you add analytics, a CDN or an email provider, or change how long data is kept, update the text and the date in [config/legal.php](config/legal.php).
- The scheduler must run, because it deletes old data on time.
- To erase a contributor who asks for it: use Users → Senders in the panel, or `php artisan privacy:erase someone@example.org`. Check first that the request comes from that address.

## 🧪 Development

```bash
npm run build                    # the panel tests need the built styles
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
composer docs                    # after changing an endpoint; use a database with sample data only
```

Panel text is in `__()` and [lang/en](lang/en), ready for translation. The components in
[resources/views/components/ui](resources/views/components/ui) are based on the author's `gaturu/ui` kit and are under this project's licence.

## 📘 License

The code is under the [MIT License](LICENSE). The data is under [CC BY 4.0](LICENSE-DATA.md): use it freely, with credit.

---

Built with ❤️ to empower African education through open data.
