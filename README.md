# ClearCut

ClearCut is a student-friendly PHP web application that removes image backgrounds with the [Pixelcut Background Removal API](https://www.pixelcut.ai/docs/api-reference/remove-background). Users upload an image, preview it, send it to a PHP backend, and download a transparent PNG named `no-bg.png`.

The Pixelcut API key stays on the server. It is never placed in HTML, CSS, JavaScript, or browser storage.

> Never upload your real Pixelcut API key to GitHub or expose it in frontend JavaScript.

## Website preview

Home page with sample photos you can edit:

![ClearCut home page](assets/img/screenshot-01-home.png)

Upload area:

![ClearCut upload area](assets/img/screenshot-02-upload.png)

User manual:

![ClearCut user manual](assets/img/screenshot-03-manual.png)

FAQ:

![ClearCut FAQ](assets/img/screenshot-04-faq.png)

The home page also includes four example photos (product, portrait, pet, and fashion) so visitors can see what kinds of images ClearCut is built for.

## Features

- Drag-and-drop or click-to-upload image selection
- Client and server image validation (type, size, real image content)
- Live preview of the selected file
- AJAX upload with no full-page reload
- Pixelcut AI background removal from PHP using cURL
- Side-by-side original and transparent result preview
- Checkerboard background so PNG transparency is visible
- Secure download of `no-bg.png`
- Automatic cleanup of old upload and output files
- MySQL storage of each successful result id
- English-only interface and user manual
- Responsive layout for desktop, tablet, and mobile
- No PHP framework and no JavaScript framework

## Technology Stack

- **HTML5** — page structure
- **CSS3** — layout and styling (no Bootstrap, no Tailwind)
- **Vanilla JavaScript** — upload, preview, AJAX, and UI state
- **PHP 8+** — validation, Pixelcut request, file storage, download
- **MySQL** — stores result identifiers for secure download checks
- **PHP cURL** — HTTPS calls to Pixelcut
- **Pixelcut Background Removal API** — AI background removal

## Project Structure

```text
clearcut/
│
├── index.php                 # Home page: upload, process, preview, download
├── manual.php                # English user manual
├── config.php                # App settings (no real secrets)
├── config.local.example.php  # Example local secrets file
├── database.sql              # Optional phpMyAdmin schema
├── README.md
├── LICENSE
├── .htaccess                 # Disable directory listing; protect config.php
├── .gitignore
│
├── api/
│   ├── process.php           # Upload + Pixelcut processing endpoint
│   └── download.php          # Secure PNG download/preview endpoint
│
├── assets/
│   ├── css/
│   │   ├── style.css         # Shared application styles
│   │   └── manual.css        # Manual and FAQ styles
│   │
│   └── js/
│       ├── app.js            # Home page behaviour
│       └── manual.js         # FAQ accordion
│   └── img/                  # Website intro photos
│
├── includes/
│   ├── init.php              # Shared PHP bootstrap
│   ├── helpers.php           # Validation, Pixelcut, JSON, cleanup helpers
│   ├── db.php                # MySQL connection and result records
│   ├── header.php            # Site header
│   ├── footer.php            # Site footer
│   └── .htaccess
│
├── uploads/                  # Temporary originals (not committed)
│   └── .htaccess
│
└── outputs/                  # Generated transparent PNGs (not committed)
    └── .htaccess
```

If this folder is named `remove_background` inside XAMPP `htdocs`, the local URL will use that folder name instead of `clearcut`.

## Requirements

- PHP 8.0 or newer
- PHP cURL extension enabled
- Fileinfo (`finfo`) extension enabled
- PHP PDO MySQL extension enabled
- A MySQL database (see `config.php`)
- A modern web browser (Chrome, Edge, Firefox, or Safari)
- Internet access so the server can reach Pixelcut
- A Pixelcut API key
- A PHP-compatible web server (Apache with XAMPP, PHP built-in server, or shared hosting)

No Composer, Node.js, npm, React, Vue, Laravel, or other frameworks are required.

## Pixelcut API

ClearCut uses the official Pixelcut Background Removal API:

```text
https://api.developer.pixelcut.ai/v1/remove-background
```

Authentication uses the `X-API-KEY` header. The JSON form of the request looks like this:

```json
{
    "image_url": "https://your-domain.com/uploads/example.jpg",
    "format": "png"
}
```

Pixelcut also accepts a multipart file upload (`image=@file`). ClearCut uses multipart by default so the project works on **localhost / XAMPP**. Pixelcut’s servers cannot download files from `http://localhost/...`.

To use the public `image_url` method on real hosting:

1. Set `APP_PUBLIC_URL` in `config.php` to your public site URL.
2. Set `PIXELCUT_USE_IMAGE_URL` to `true`.

A successful Pixelcut JSON response includes a temporary `result_url`. ClearCut downloads that PNG, stores it in `outputs/`, and returns only a safe result id to the browser.

API usage consumes credits according to your Pixelcut plan. Do not put a real API key in this README, in JavaScript, or in a public GitHub commit.

## Getting a Pixelcut API Key

1. Open the [Pixelcut API site](https://www.pixelcut.ai/api).
2. Create or sign in to a Pixelcut account.
3. Open the [developer settings / dashboard](https://www.pixelcut.ai/developer-settings).
4. Generate an API key.
5. Keep the key private. Treat it like a password.

Official docs:

- [Quickstart](https://www.pixelcut.ai/docs/developer-guide/getting-started/quickstart)
- [Remove Background endpoint](https://www.pixelcut.ai/docs/api-reference/remove-background)
- [Request formats](https://www.pixelcut.ai/docs/developer-guide/core-concepts/request-formats)

## Configuration

All server settings live in `config.php`.

### 1. Environment variable (preferred)

Set:

```text
PIXELCUT_API_KEY
```

Apache example in a local vhost or `.htaccess` (do not commit a real key):

```apache
SetEnv PIXELCUT_API_KEY "sk_your_private_key"
```

On some hosts you can add the same variable in the control panel, PHP-FPM pool, or system environment.

### 2. Fallback in `config.php`

If you cannot set an environment variable, paste the key into `PIXELCUT_API_KEY_FALLBACK`:

```php
define('PIXELCUT_API_KEY_FALLBACK', 'sk_your_private_key');
```

Leave that value empty in any copy you upload to GitHub.

Other useful settings in `config.php`:

| Setting | Purpose |
| --- | --- |
| `APP_DEBUG` | Keep `false` on hosting so PHP errors stay hidden |
| `APP_PUBLIC_URL` | Public site URL for Pixelcut `image_url` mode |
| `PIXELCUT_USE_IMAGE_URL` | `false` = multipart (best for XAMPP) |
| `MAX_FILE_SIZE` | 8 MB upload limit |
| `CLEANUP_MAX_AGE` | Delete leftover files older than 1 hour |
| `DB_HOST` | MySQL host, usually `localhost` on cPanel |
| `DB_NAME` | MySQL database name |
| `DB_USER` | MySQL username |
| `DB_PASS` | MySQL password |

## Database

ClearCut stores each successful result in MySQL table `results`.

The app creates this table automatically on first connection. You can also import `database.sql` in phpMyAdmin.

Set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `config.php`. Do not put the database password in JavaScript or in a public GitHub copy.

When PHP runs on the same hosting as MySQL, keep `DB_HOST` as `localhost`. Local XAMPP usually cannot reach a remote cPanel database unless the host allows remote MySQL.

## Local Installation

1. Download or clone the project.
2. Place the folder in a PHP server directory, for example XAMPP `htdocs` or any folder you will serve with PHP.
3. Confirm the PHP cURL and Fileinfo extensions are enabled.
4. Add your Pixelcut API key with `PIXELCUT_API_KEY` or `PIXELCUT_API_KEY_FALLBACK`.
5. Make sure `uploads/` and `outputs/` exist and are writable.
6. Start the server and open the app in a browser.

PHP built-in server from the project folder:

```bash
php -S localhost:8000
```

Then open [http://localhost:8000/](http://localhost:8000/).

Check that cURL is enabled:

```bash
php -m
```

You should see `curl` in the list.

## XAMPP Setup

1. Copy this project into `C:\xampp\htdocs\` (or `C:\xampp1\htdocs\` if you use that XAMPP folder).
2. You can keep the folder name `remove_background` or rename it to `clearcut`.
3. Start **Apache** in the XAMPP Control Panel.
4. Edit `config.php` and add your Pixelcut API key.
5. Confirm `php.ini` allows at least 8 MB uploads:

```ini
upload_max_filesize = 8M
post_max_size = 10M
extension=curl
extension=fileinfo
```

6. Open the matching URL:

```text
http://localhost/clearcut/
```

or, if the folder was not renamed:

```text
http://localhost/remove_background/
```

## Shared Hosting Deployment

1. Upload all project files, keeping the folder structure.
2. Confirm the host provides PHP 8+ and cURL.
3. Set `PIXELCUT_API_KEY` in the host panel, or use `PIXELCUT_API_KEY_FALLBACK` in `config.php`.
4. Confirm the host MySQL database matches `config.php`.
5. Set `uploads/` and `outputs/` to writable permissions, usually `755` or `775`.
6. Keep `APP_DEBUG` set to `false`.
7. If the site has a public HTTPS URL and you want Pixelcut to fetch the file by URL, set `APP_PUBLIC_URL` and `PIXELCUT_USE_IMAGE_URL`.
8. Visit the site and test:
   - image upload
   - background removal
   - PNG download as `no-bg.png`

The `results` table is created automatically. Import `database.sql` only if you prefer to create it yourself.

## Security

- Never expose the Pixelcut API key in frontend code.
- Never commit a real API key or database password to GitHub.
- Do not put the API key inside JavaScript.
- Upload folders must not execute PHP files. `.htaccess` rules deny script execution in `uploads/` and deny direct web access to `outputs/`.
- User-uploaded filenames are never used as server filenames.
- MIME type, extension, file size, and `getimagesize()` are checked on the server.
- Result downloads accept only a hex id and only files inside `outputs/`.
- Pixelcut result URLs are accepted only from Pixelcut HTTPS hosts.
- PHP errors are hidden from visitors when `APP_DEBUG` is false.

## Usage

1. Open the home page.
2. Drop or choose a JPG, PNG, WEBP, or GIF image up to 8 MB.
3. Check the preview, file name, and size.
4. Click **Remove Background**.
5. Wait for the status messages. They are stages, not a fake percent complete.
6. Compare **Original Image** and **Background Removed**.
7. Click **Download PNG** to save `no-bg.png`.
8. Click **Upload Another** to start again.

Read `manual.php` in the app for the full user manual.

## Limitations

- Pixelcut requires outbound internet access from the PHP server.
- API calls consume Pixelcut credits according to your plan.
- Processing depends on Pixelcut availability and network speed.
- The API key must be configured before background removal can work.
- Localhost `image_url` values cannot be fetched by Pixelcut. Multipart upload is the default for that reason.
- This project stores result identifiers in MySQL, not user accounts.
- Generated files are temporary and are cleaned up after `CLEANUP_MAX_AGE`.

## Troubleshooting

### Pixelcut API does not work

Check:

- The API key in `config.php` or `PIXELCUT_API_KEY`
- That the key is not the empty placeholder
- Internet access from the server
- PHP cURL is enabled (`php -m` should list `curl`)
- Pixelcut credits remaining in the developer dashboard
- PHP error log if `APP_DEBUG` logging is needed
- That you are not blocking outbound HTTPS to `api.developer.pixelcut.ai`

### Upload fails

Check:

- `upload_max_filesize` and `post_max_size` in `php.ini`
- The file is 8 MB or smaller
- The format is JPG, PNG, WEBP, or GIF
- `uploads/` exists and is writable
- The Fileinfo extension is enabled

### Download fails

Check:

- A result was created in `outputs/`
- The result id in the download URL is the value returned by `api/process.php`
- `outputs/` is writable by PHP
- `api/download.php` is reachable
- The file was not already removed by cleanup (default: 1 hour)

### “Unable to connect to Pixelcut”

The PHP server could not complete the HTTPS request. Confirm cURL, SSL, and firewall rules.

### Result preview does not look transparent

The checkerboard is only a preview aid. Open the downloaded `no-bg.png` in an editor that supports alpha, such as Photoshop, GIMP, Photopea, or Figma.

## Browser Requirements

Use a current version of Chrome, Edge, Firefox, or Safari with JavaScript enabled. The upload UI uses the File API, Drag and Drop, `FormData`, and `fetch`.

## What Each File Does

| File | Role |
| --- | --- |
| `index.php` | Main UI |
| `manual.php` | User manual and FAQ |
| `config.php` | Names, folders, size limits, API key |
| `api/process.php` | Validates the upload and calls Pixelcut |
| `api/download.php` | Serves `no-bg.png` safely |
| `includes/helpers.php` | Shared PHP helpers |
| `assets/js/app.js` | Upload, preview, AJAX, result display |
| `assets/css/style.css` | Visual design |

## License

This project is released under the MIT License. The complete license text is in `LICENSE`.

Pixelcut is a third-party service. Pixelcut names, APIs, and trademarks belong to their owners. Using the Pixelcut API is subject to Pixelcut’s own terms and pricing.
