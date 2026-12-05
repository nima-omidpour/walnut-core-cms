# 0008 Media library

## Context
Editors upload images and documents for pages and posts (docs/01). Uploads are one of the three paths to a full site takeover (docs/07: a PHP file in a web path), and the site must run on cheap shared hosting: GD but often no Imagick, no optimiser binaries, `exec()` often disabled, small `upload_max_filesize`, sometimes no symlinks, and a database queue run by cron. docs/02 names spatie/laravel-medialibrary and intervention/image. Task 1.11 builds the backend; task 1.12 the screens.

## Decision
- **Packages:** spatie/laravel-medialibrary 11 (conversions, file storage, URLs) and intervention/image 3 (re-encoding), both MIT. No optimiser binaries, and only the Image, WebP and AVIF generators (no PDF or video thumbnails, which need Imagick/Ghostscript or ffmpeg).
- **Owner model:** the package attaches media to a model. Every file belongs to `MediaLibrary` (`media_libraries`, one row `default`), not to a user or an entry, so files never vanish with their uploader or the first page that used them. Entries and blocks point to files by media id.
- **Schema:** the package's `media` table plus `folder_id`, `original_name`, `alt`, `caption`, `width`, `height` and `uploaded_by`. `media_folders` (id, name, parent_id) nest; deleting a folder moves its files and subfolders up to its parent. `media_uploads` holds chunked uploads in progress.
- **Storage:** a `media` disk rooted at `public/media` (a real folder, not the `storage:link` symlink some hosts forbid), URLs under `/media`. Paths are `<media id>/<ULID>.<ext>` and conversions `<media id>/conversions/<ULID>-<size>.webp`. Nothing the user typed is ever part of a path.
- **Upload pipeline** (`UploadMedia`, the same for one-request and chunked uploads):
  1. size within `walnut.media.max_upload_mb` (64 MB by default);
  2. `MediaFileGuard`: no control characters, direction overrides or hidden names; every dot-separated part after the first checked against the always-blocked list (scripts, server config, HTML, JS, SVG), so `shell.php.jpg` is refused; the last part on the allow-list (`walnut.media.allowed_extensions`); and the MIME type `finfo` reads from the content must be one listed for that extension. The client's MIME type is never read;
  3. `ImageSanitizer` for jpg, png, gif, webp and avif: size read from the header with `getimagesize()`, refused over 40 megapixels (all frames together for animated GIFs, counted without decoding), then decoded and encoded again in the same format. That removes EXIF/GPS and anything hidden in the file. Without GD or Imagick image uploads are refused;
  4. `ProtectMediaFolder` rewrites `public/media/.htaccess` if it is missing or changed (no script execution or listing, script extensions and hidden files denied, `nosniff`);
  5. stored under a random ULID name; the uploaded name is kept in `original_name` and `name` only.
- **Conversions:** `thumb` (400 px), `md` (960 px) and `lg` (1920 px) on the longest side, WebP, never upscaled, made by queued jobs (database queue). The image block resolver (`LibraryMediaResolver`) uses `lg` as the source and `md` and `lg` in `srcset` once they exist, and the re-encoded original until then.
- **Chunked uploads:** start (`POST /media/uploads` with name and total size; the name is checked at once), send chunks in order (`POST .../chunks` with `index`), complete (`POST .../complete`). The server sets the chunk size (2 MB, lowered to fit `upload_max_filesize` and `post_max_size`). Each chunk must be exactly that size except the last, and the total can never pass the announced size. Parts are appended to `storage/app/private/media-chunks/<ULID>.part` with the row locked; a chunk sent again is acknowledged without being written twice. On completion the file goes through the same pipeline; if it is refused the upload is deleted. A user may have 5 open uploads; uploads older than 24 hours and orphan parts are deleted hourly (`PruneMediaUploads`).
- **Permissions:** `media.view`, `media.upload`, `media.update` / `media.update_any`, `media.delete` / `media.delete_any`, `media.folders`. Admin and Editor hold all of them; Author holds view, upload, and update and delete of their own files. A chunked upload can only be touched by the user who started it.
- **SVG** stays blocked: no permissively licensed sanitiser has been chosen yet, so `media.upload_svg` (docs/07) does not exist yet.

## Consequences
- Local development and every host need the GD (or Imagick) PHP extension; without it image uploads answer 422 with a clear message. Other files still work.
- Nginx ignores `.htaccess`: on a VPS the server config must deny scripts and send `nosniff` under `/media` (to be covered by the VPS provisioning). The health check that probes the folder with a harmless `.php` file is part of task 2.5.
- A page that public routing gives the slug `media` would clash with the folder: task 1.15 must reserve it.
- Deleting a file does not touch entries that use it: their blocks render nothing for it once the render cache expires (`walnut.render_cache_ttl`).
- Office Open XML files are accepted when `finfo` reports a plain zip (older libmagic), so a renamed zip can be stored as `.docx`. It is only ever served as a download with its extension's type.
