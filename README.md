# 68k.epoch

A lightweight, text-first view of The Epoch Times designed for vintage computers and browsers.

## Requirements

- PHP 7.4 or newer
- PHP cURL and DOM extensions
- PHP GD is not currently required (image proxying is not used by this version)
- Composer
- The repository's bundled SimplePie library

## Install

1. Clone the repository into your web server's document root.
2. Install the Composer dependency:

   ```sh
   composer install --no-dev --prefer-dist
   ```

3. Enable PHP's cURL and DOM extensions if they are not already enabled.
4. Configure Apache or Nginx to serve the directory.
5. Open `index.php`.

The homepage uses The Epoch Times' official RSS feeds. The category links currently map to U.S., World, Business & Markets, Tech, Entertainment, Science, and Health & Wellness feeds. The Top and U.S. links both use the U.S. feed.

## Security notes

The article reader only fetches HTTPS URLs on The Epoch Times' main domains and follows redirects manually, validating each destination. Extracted article markup is rebuilt using a small allowlist of HTML elements and attributes.

The legacy image proxy scripts are not used by the current reader. Do not expose them publicly until they have been replaced with a similarly restricted implementation.

## Vintage-browser goals

The output intentionally avoids JavaScript and modern layout dependencies. It uses simple HTML and UTF-8; very old browsers with limited UTF-8 support may need a future selectable character-encoding option.
