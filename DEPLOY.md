# Free hosting and automatic deploys

Samadhaan runs on [InfinityFree](https://www.infinityfree.com) (free PHP + Apache + MySQL, no payment card)
in the hosting account whose main domain is <http://ameer-kisaan.42web.io>; its files are in `/htdocs/`.
The old address, `samadhaansindri.42web.io`, is no longer attached to any hosting account. To use it
again, add it under the account's **Domains** and point the deploy at its folder by setting the repository
variable `FTP_SERVER_DIR` (e.g. `/samadhaansindri.42web.io/htdocs/`).

Every push to `main` uploads the site there automatically
through `.github/workflows/deploy.yml`, the same way Ameer Kisaan redeploys on every push. Files never
have to be uploaded by hand again.

| Part | Service | Cost |
|---|---|---|
| Website (PHP + Apache) and MySQL database | InfinityFree, account already in use | Free, no card |
| Automatic deploy on push | GitHub Actions (public repository) | Free |

## Why not Render like Ameer Kisaan

- Render gives each workspace 750 free hours a month, shared by all its free services. Ameer Kisaan uses
  about 744 of them to stay awake. A second service would run out the pool, and Render would then
  suspend both until the next month.
- Supabase (Ameer Kisaan's database) is PostgreSQL. Samadhaan is written for MySQL, and Aiven's free MySQL
  plan has been retired.
- InfinityFree already runs PHP, Apache and MySQL, holds the existing data, and never sleeps, so it needs
  no keep-awake job. Only the upload step was manual, and the workflow now does it.

## Zero-cost rules

1. Never add a payment card to InfinityFree or GitHub.
2. Keep this GitHub repository public. Actions minutes are free only for public repos. On a private repo
   the deploy job skips itself instead of being billed.

## One-time setup

### 1. Bring the database up to date (phpMyAdmin)

InfinityFree client area → your account → **MySQL Databases** → **phpMyAdmin** next to the database.

1. **Export** the database first as a backup.
2. Open the **SQL** tab, paste the contents of `migrations/001_security.sql` and press **Go**. It adds the
   login-throttling table, widens the password column so the new secure hashes fit, and stops "after"
   photos from being cut off at 64 KB. It is safe to run more than once.

Old passwords keep working: each user's MD5 hash is replaced with a bcrypt hash the next time they log in.

### 2. Add the secrets to GitHub

GitHub → `vipulroxx/samadhaan` → **Settings → Secrets and variables → Actions**.

**Secrets** tab, **New repository secret**:

| Name | Value | Where to find it |
|---|---|---|
| `FTP_USERNAME` | `if0_...` | InfinityFree account → **FTP Details** |
| `FTP_PASSWORD` | the hosting account password | InfinityFree account → **FTP Details** (show password) |
| `DB_HOST` | `sqlNNN.infinityfree.com` | InfinityFree account → **MySQL Databases** |
| `DB_USER` | `if0_...` | same page |
| `DB_PASS` | usually the same as `FTP_PASSWORD` | same page |
| `DB_NAME` | `if0_..._something` | same page |

The values the live site uses today are also in `htdocs/connection.php` (InfinityFree **File Manager**).

**Variables** tab, **New repository variable**:

| Name | Value |
|---|---|
| `DB_SCHEMA_VERSION` | `1` (set this only after step 1 is done) |
| `ADMIN_EMPLOYEE_IDS` | optional, comma-separated admin employee IDs; defaults to `EMP99999` |

From a terminal instead: `gh secret set FTP_PASSWORD` (it asks for the value without showing it) and
`gh variable set DB_SCHEMA_VERSION --body 1`.

### 3. Deploy

Push to `main`, or run it by hand: GitHub → **Actions → Deploy → Run workflow**. Each run:

1. checks every PHP file for syntax errors,
2. stops with a clear message if a secret is missing or the database is behind the code (see below),
3. writes `config.local.php` from the secrets. Never edit it on the server, because the next deploy
   overwrites it. To change a value, change the secret and re-run the deploy,
4. uploads the site to `/htdocs/` over encrypted FTP (FTPS) with `lftp`.

Only files that changed since the last successful deploy are uploaded, so a normal deploy takes
seconds. The list of what is live (file names and SHA-256 hashes) is kept on the server in
`.deploy-manifest`, which `.htaccess` hides from visitors, and is updated only when every file went
through. If a deploy fails halfway, re-run it and it finishes the job. A file deleted from the
repository is deleted from the server; files put on the server by hand are left alone, but never edit
the site there: change the repository and push.

The upload is `.github/scripts/ftp-deploy.sh` (using `lftp`), written for InfinityFree's FTP server:

- it aborts a transfer now and then (`451`), so each file is retried on its own;
- an aborted upload stays behind as a 0-byte file that can't be overwritten (`553`), so a retry deletes
  it first;
- it rewrites uploaded PNG images (losslessly, stripping metadata), so file sizes on the server can't
  confirm an upload; that is why the hash list is kept;
- the popular SamKirkland/FTP-Deploy-Action fails against it with `ECONNRESET`.

Not uploaded: `.git*`, `.github/`, `migrations/`, `table.sql`, `config.local.php.example`,
`composer.json`, `LICENSE`, `DEPLOY.md`.

## Changing the database later

1. Add the change as the next file in `migrations/`, e.g. `migrations/002_add_phone.sql`.
2. Run it in phpMyAdmin (back up first).
3. Set the repository variable `DB_SCHEMA_VERSION` to `2`.

Until step 3, the deploy refuses to upload. Code that needs the new columns therefore can't go live
before the database has them.

## HTTPS

Once SSL is active for the domain in the InfinityFree client area (**SSL Certificates**), uncomment the
"Force HTTPS" block in `.htaccess` and push. Login cookies then become HTTPS-only automatically.

## Troubleshooting

- **Login failed / 530 in the upload step:** `FTP_USERNAME` or `FTP_PASSWORD` is wrong. The FTP password is
  the hosting account password, not the InfinityFree client-area login.
- **"Could not upload ...":** InfinityFree's FTP server dropped the file five times in a row. Re-run the
  job (Actions → the failed run → **Re-run jobs**); it uploads only what is still missing.
- **To see the FTP conversation:** set the repository variable `LFTP_DEBUG` to `1` and re-run; delete
  the variable afterwards.
- **Site shows "Something went wrong" after a deploy:** check the `DB_*` secrets against
  **MySQL Databases**, then re-run the deploy.
