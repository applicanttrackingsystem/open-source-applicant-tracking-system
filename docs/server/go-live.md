---
description: "Put Open ATS on your own server for your team."
---

# Go live

Use this page to put Open ATS on a server for your team.

## What you need

- A server with Linux
- PHP 8.4 or newer with PHP-FPM, MySQL 8, Composer and Node.js 22
- A web server, for example Nginx
- A domain name with HTTPS

## Install on the server

1. Do steps 1 to 3 of [Install](/start/install).
2. Change these lines in `.env` **before** you run the installer:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://jobs.example.com
SESSION_SECURE_COOKIE=true
```

3. Use a MySQL user for this app only, with a strong password. Do not use `root`.
4. Run `php artisan app:install`.
5. Let the web server write in `storage` and `bootstrap/cache`:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
```

6. Set up the web server and the timer. Both are below.

## Nginx

The web address must point to the folder `public`. Never point it to the main folder, because `.env` is there.

```nginx
server {
    listen 80;
    server_name jobs.example.com;
    root /var/www/open-ats/public;
    index index.php;
    client_max_body_size 25M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

Then add HTTPS, for example with [Certbot](https://certbot.eff.org).

If a proxy does the HTTPS, set `TRUSTED_PROXIES` in `.env` to the address of the proxy.

## The timer

The app gets email and changes voice to text every five minutes. Add this line with `sudo crontab -u www-data -e`:

```bash
* * * * * cd /var/www/open-ats && php artisan schedule:run >> /dev/null 2>&1
```

## Upload size

Resumes can be up to 20 MB. The file `public/.user.ini` sets this for PHP-FPM. If uploads fail, set `upload_max_filesize = 20M` and `post_max_size = 25M` in `php.ini`.

## Check before you invite your team

- [ ] The address starts with `https://`.
- [ ] `APP_DEBUG` is `false`.
- [ ] You did not load the sample records.
- [ ] `https://jobs.example.com/.env` does not show a file.
- [ ] **Administration > Support** shows no problem.
- [ ] The test email arrives.
- [ ] You have a [backup](/server/maintain).
- [ ] Administrators use two-factor authentication.
