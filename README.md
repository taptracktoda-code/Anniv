# A Mixtape for You

A Laravel 12 anniversary invitation with a private content studio. The recipient opens an envelope, accepts the invitation, and enters an illustrated vintage room with a cassette playlist, recorded voice messages, and configurable surprises.

## Run locally

Install PHP 8.2 or newer with PDO SQLite or MySQL, fileinfo, OpenSSL, mbstring, XML, and zip. Install Composer 2 and Node.js 22.12 or newer. Open a terminal in this directory.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -Path database/database.sqlite -ItemType File
php artisan migrate --seed
php artisan anniversary:create-admin
npm ci
npm run build
php artisan anniversary:serve
```

For bash, use `cp .env.example .env` and `touch database/database.sqlite`. During frontend development run `npm run dev` in a second terminal instead of rebuilding for every edit. The project’s local server command and Docker image both configure a 100 MB per-file PHP limit and a 115 MB request limit. The local command uses a writable upload directory inside the project.

Open [the invitation](http://127.0.0.1:8000/) or [Mixtape Studio](http://127.0.0.1:8000/admin/login). The Artisan prompt creates your account. The local seeder adds generic invitation text, liner notes, a bouquet, and the final gift. Add your own media from the studio. If Node dependencies are temporarily unavailable, the PHP server can run the browser-native version with a CSS flower transition. A Vite build enables the GSAP timeline and Alpine.

## Personalize and publish

- In **Settings**, edit the recipient and sender, relationship dates, artwork, colors, and publication switch. Dates and times you enter in the studio use the configured timezone.
- In **Invitations**, publish a card and select its availability window. If several published invitations are active, the newest one is shown.
- Upload songs and recordings from **Songs** and **My Voice Messages**. MP3 offers broad compatibility. You can also record through the browser on localhost or HTTPS and review or download the recording before saving it. Recording format depends on the browser. Use the normal upload field if the recording cannot be attached automatically.
- Add letters, reasons, memories, bouquets, videos, and the final surprise. Lower display-order numbers appear first. Use the move controls or drag rows to rearrange items on the current list page, then save the order. Uncheck **Published** to keep an individual item as a draft. Editing a published item updates the site immediately. Open recipient pages check for updates every five seconds while visible. If the room was open, the refreshed page returns to it without restarting playback. Use the locked voice option and link that recording to the final surprise to reveal it with the gift.
- Use **Preview website** or **Mobile preview** to review drafts and test the flow without creating an acceptance. Publish the intended records and enable the desired features before publishing the site itself.
- To restrict access, set a website password and enable access protection in **Settings**. Share the password privately. The studio account has separate credentials.
- **Acceptances** shows unique invitation accepts from the retained browser session. Replay clears recipient playback and access state while preserving session-based acceptance deduplication. A different browser or a cleared or expired session can record a new acceptance.

Uploads are kept in the private file disk. Audio is limited to 20 MB for songs and 25 MB for recordings. Photos use JPEG, PNG, or WebP and are limited to 10 MB each. The server limits a single upload request to 115 MB, including batches. Videos use MP4 or WebM and are limited to 100 MB. Upload music you have permission to share. The artwork and motion follow the written specification. Decorative SVGs are original project assets. Vite serves the requested typefaces locally.

## Test

```powershell
php artisan test
npm run build
```

For a headless Edge smoke test, serve the seeded local site with `php artisan serve --port=8017` and run `node tests/browser/smoke.mjs` from this directory. Set `ANNIVERSARY_BROWSER` to use a different Chromium executable or `ANNIVERSARY_TEST_URL` to change the base URL. For the extended smoke test, use a separate SQLite database named `browser.sqlite` and a private media directory named `browser-media`. Set `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE`, and `ANNIVERSARY_MEDIA_ROOT` in the server terminal before running `php artisan migrate --seed` and `php tests/browser/fixtures.php`. Set `ANNIVERSARY_TEST_FIXTURES=1` in the browser-test terminal.

For broader browser QA, open the public page at 320px, a typical phone width, and desktop. Open the envelope with touch or Enter, accept, watch the full bloom, then repeat using **Skip animation** and the OS reduced-motion setting. With your own test audio, check reel state, seeking, mute, switching tracks, voice starting and pausing music, closing the drawer, video playback, and music resume. Try the microphone with permission granted and denied. Open and reseal a letter, swipe and enlarge a photo, verify the counter, reveal and reset the hearts, replay the bouquet, and open and replay the final gift. Repeat on Safari, Chrome, Edge, and Firefox, including actual iOS and Android devices when available.

## Deploy to Railway

The Dockerfile builds assets with Vite and serves Laravel with PHP and Apache. Set this folder as the web service's source root if your repository contains other projects. The runtime listens on `PORT` and exposes `/up` for health checks.

For a new Railway project, use Infrastructure as Code with `.railway/railway.ts` or configure the equivalent service settings in the dashboard. For the TypeScript configuration, define the shared variables `ANNIVERSARY_APP_KEY` and `ANNIVERSARY_APP_URL` in the target environment, then run `railway config plan` and review the plan before applying it. Connect the web service to your source repository or deploy the local source with `railway up`. Set the URL variable to your HTTPS domain once generated. The supplied `railway.json` supports existing services that still use Railway Config as Code. [Railway Infrastructure as Code](https://docs.railway.com/infrastructure-as-code) · [Railway Config as Code](https://docs.railway.com/config-as-code)

For dashboard setup, create a web service, add MySQL, and mount a persistent volume on the web service at `/data`. Configure the health check path `/up` and pre-deploy command `php artisan migrate --force`. Access the volume through the web service instance that owns it.

Set web service variables through Railway. Generate the application key locally with `php artisan key:generate --show` and store it as a secret. Keep that key stable across deployments.

```dotenv
APP_NAME="A Mixtape for You"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-service-domain
APP_KEY=base64:your-generated-key
TRUSTED_PROXIES=*
LOG_CHANNEL=stderr

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
ANNIVERSARY_MEDIA_ROOT=/data/anniversary
```

Use Railway's generated HTTPS domain. Trust forwarded headers only behind Railway's managed proxy. From a shell connected to the deployed web service, run `php artisan db:seed --force` once if you want the sample content, then `php artisan anniversary:create-admin`. Seeded production settings start offline. Open the production studio, configure access and content, preview, then publish.

### Acceptance email

Set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS` for your provider. Set the notification recipient email in **Settings** and enable **Acceptance email** under **Features**. Add a Railway worker using the same image and database/mail configuration. Set its start command to `php artisan queue:work --sleep=3 --tries=3 --timeout=90`, with no HTTP health check or public domain. The worker does not need the media volume.

### Backups

Back up MySQL and the mounted `/data/anniversary` directory together. Export MySQL with a managed database backup or a transaction-consistent dump, and archive the persistent media volume using restricted operator access. Retain an encrypted backup of the application key separately. Test restores against a separate database and volume before replacing production data. Keep private uploads, database dumps, and secrets outside Git.
