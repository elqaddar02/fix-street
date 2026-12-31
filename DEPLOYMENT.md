# Putting Madinup online

**Setup:** one Hetzner Cloud server, with [Coolify](https://coolify.io) running the site and its MySQL database.
Coolify builds the site from the `Dockerfile` in this repository.

| Part | Choice |
|------|--------|
| Server | Hetzner CX23 (2 vCPU, 4 GB, 40 GB), Ubuntu 24.04 |
| Site | `Dockerfile`: nginx and PHP 8.3, port 8080 |
| Database | MySQL 8, created in Coolify |
| Photos | A Coolify volume on `/var/www/html/storage/app` |
| Email | Any SMTP service, port 587 (Hetzner blocks 25 and 465 by default) |

There is no queue worker, Redis or cron job to set up: the site doesn't use them.

---

## 1. Server

1. Create the server, with **Backups** switched on (see section 6).
2. Install Coolify over SSH, then open `http://<server-ip>:8000` straight away and create its account:
   ```bash
   curl -fsSL https://cdn.coollabs.io/coolify/install.sh | bash
   ```
3. Point the domain's `A` record at the server's IP address.

## 2. Database

In Coolify, add a **MySQL 8** database with the name `madinup_production` and the user `madinup_user`.
Keep it private: don't give it a public port.

**Start with an empty database.** Don't import the one from a development PC: it holds trial reports and test accounts.

## 3. Site

1. Add a resource from this GitHub repository, branch `main`, build pack **Dockerfile**.
2. Set **Ports Exposes** to `8080` and the domain to `https://yourdomain.com`. Coolify gets the HTTPS certificate.
   HTTPS is required: phones refuse to share their position with a site that doesn't have it.
3. **Before the first deploy**, open **Persistent Storage** and add a **Volume Mount** with the destination path:
   ```
   /var/www/html/storage/app
   ```
   Without it, every citizen photo is lost at the next deploy.
4. Copy `.env.production.example` into the environment variables and fill in the blanks:
   - `APP_KEY`: a new one, made with `php artisan key:generate --show`. Never change it afterwards.
   - `APP_URL`: the real address, with `https://`.
   - `DB_HOST`, `DB_PASSWORD`: from the database's page in Coolify.
   - `MAIL_*`: from the mail service. Without them nobody can confirm a sign-up.
   - `CONTACT_EMAIL`: who receives the contact form.
5. Deploy. Each time the site starts, it updates its database tables and caches its settings by itself.

> Never reuse passwords or the `APP_KEY` from the old InfinityFree site. Its settings file was once
> uploaded to a public folder.

## 4. First start only

In the site's **Terminal** in Coolify:

```bash
php artisan db:seed --force      # categories, cities, Salé's districts
php artisan app:create-admin     # asks for the name, email and password
```

Only Salé is switched on. Open another city from the admin once its districts are filled in.

## 5. Check before telling people

- [ ] The site opens in French, over `https://`
- [ ] The admin can sign in, and there are no reports
- [ ] A real sign-up receives its confirmation email (look in spam too)
- [ ] "Forgot password" sends its email
- [ ] The contact form arrives at `CONTACT_EMAIL`
- [ ] On a phone: take a photo, share the position, send a report
- [ ] Redeploy, then check that the report's photo is still there
- [ ] A link sent on WhatsApp shows its preview
- [ ] Delete the test report

## 6. Backups

Use both. The first covers everything, photos included; the second lets you go back without touching the server.

1. **Whole server, daily:** Hetzner console → server → **Backups** → enable. Hetzner keeps the last seven days.
   This includes the photo volume, which is on the server's own disk. It would not include a separately
   attached Hetzner Volume.
2. **Database, daily:** Coolify → database → **Backups** → **+ Add** → `daily`, keep 14. Add an S3 storage and
   turn on **Enable S3**, so that a copy exists outside the server.

Try a restore once before launch, and again from time to time: a backup nobody has restored is only a hope.

## 7. Updates and going back

- **Update:** merge into `main`, then press **Deploy** in Coolify, or turn on automatic deploys.
- **Go back:** Coolify → the site → **Deployments** or **Rollback** → pick the previous one. This brings back the
  code only. Database changes stay, so restore a backup too if an update damaged data.

---

`deploy/deploy.sh` is for a server without Coolify. The GitHub workflow "Deploy Laravel to InfinityFree" belongs to
the old host: don't run it.

*Last updated: December 2026.*
