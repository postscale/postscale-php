# Packagist Release Runbook

This package is distributed through Composer as `postscale/postscale-php`.
Packagist resolves installable versions from Git tags in the public
`postscale/postscale-php` repository.

## First-Time Setup

1. Create the public repository:

   ```bash
   git@github.com:postscale/postscale-php.git
   ```

2. Push the SDK repository:

   ```bash
   git remote add origin git@github.com:postscale/postscale-php.git
   git push -u origin main
   ```

3. Submit `https://github.com/postscale/postscale-php` on Packagist.

4. Enable the GitHub/Packagist webhook so new tags update automatically.

## Pre-Release Checks

Run from `sdks/php`:

```bash
composer validate --strict
composer install
composer test
composer analyse
composer archive --format=zip --dir=/tmp
```

Smoke install from a clean Composer project:

```bash
mkdir -p /tmp/postscale-php-smoke
cd /tmp/postscale-php-smoke
composer init --no-interaction --name postscale/smoke
composer config repositories.postscale path /path/to/postscale-php
composer require postscale/postscale-php:@dev
```

## Release

Use semver tags:

```bash
git tag v1.0.0
git push origin v1.0.0
```

After Packagist updates, verify:

```bash
composer require postscale/postscale-php:^1.0
```

Do not publish the Laravel adapter from this repository. Use a separate package,
`postscale/postscale-laravel`, after the core SDK release is stable.
