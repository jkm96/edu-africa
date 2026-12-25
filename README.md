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
- **Authentication**: none for reading; Sanctum tokens for writing
- **Documentation**: `/docs`, and OpenAPI in [docs/openapi.yaml](docs/openapi.yaml)

## ⚡ Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan db:seed              # optional: fictional sample data
php artisan serve
php artisan queue:work           # checks submissions, sends mail, runs batches
php artisan schedule:work        # nightly export and cleanup
```

Submissions are not checked and emails are not sent unless a queue worker runs.

In production, also set `APP_ENV=production`, `APP_DEBUG=false`, a real `MAIL_MAILER`, and
`TRUSTED_PROXIES` if the app is behind a CDN or load balancer. Without `TRUSTED_PROXIES`, everyone
behind the proxy shares one rate limit. Limit the request body size in the web server too.

## 🔌 Using the API

```bash
curl 'http://localhost:8000/api/v1/institutions?country=KE&type=university&sort=name&include=tags'
```

- Countries are ISO codes (`/api/v1/countries`); fixed values are in `/api/v1/reference`.
- To stay in sync, use `updated_since`. It does not report deletions, so also compare with a full export now and then.
- For the whole dataset, download `/api/v1/exports/institutions.csv` (also `.json`, and `programs`). It is rebuilt every night.
- Errors follow [RFC 9457](https://www.rfc-editor.org/rfc/rfc9457).
- Limits: 60 requests a minute per IP address, 600 with a token.

## 🤝 Contributing data

Anyone can send a new institution or a correction to `POST /api/v1/submissions`. Nothing is published before review.
By submitting, you agree to publish the data under [CC BY 4.0](LICENSE-DATA.md).

1. Without a token, the sender confirms their email address first.
2. Automatic checks flag likely duplicates, missing sources, suspicious text and accreditation changes.
3. A moderator approves or rejects. New, unflagged entries from partners are published automatically.

Partners can import up to 1000 institutions from a CSV file at `POST /api/v1/submissions/import`.

### Roles and tokens

| Role | Can |
|---|---|
| contributor | submit without confirming an email |
| partner | also import files and publish clean new entries |
| moderator | also edit records and review submissions |
| admin | also delete and restore |

```bash
php artisan api:token someone@example.org --role=moderator --days=90
php artisan api:revoke someone@example.org
```

### Reviewing in bulk

`POST /api/v1/admin/submissions/bulk-review` takes up to 100 `references` or one `batch_id`. Add
`"dry_run": true` to see the result first. Flagged submissions are skipped unless you list them and
send `"include_flagged": true`. Undo a whole batch with `POST /api/v1/admin/submissions/batches/{batch}/revert`.

## 🧪 Development

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
composer docs                    # after changing an endpoint; use a database with sample data only
```

## 📘 License

The code is under the [MIT License](LICENSE). The data is under [CC BY 4.0](LICENSE-DATA.md): use it freely, with credit.

---

Built with ❤️ to empower African education through open data.
