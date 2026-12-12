# tindahanPOS: restyle package

Only visual files changed. No database, route or logic changes.

## Install

From your project folder:

    tar -xf tindahanpos-restyle.zip
    npm run build
    php artisan test

(If `npm run dev` is running, just save; it reloads by itself.)
To preview the look quickly: `php artisan serve`, then open http://localhost:8000

## Files replaced

resources/css/app.css                                   theme, buttons, fields, awning, responsive tables
resources/views/layouts/app.blade.php                   sidebar + phone menu
resources/views/layouts/guest.blade.php                 login / password / error pages (awning)
resources/views/auth/login.blade.php
resources/views/auth/change-password.blade.php
resources/views/coming-soon.blade.php
resources/views/components/flash.blade.php
resources/views/components/field.blade.php
resources/views/components/products/<bolt>index.blade.php
resources/views/components/categories/<bolt>index.blade.php
resources/views/components/dashboard/<bolt>index.blade.php
resources/views/pagination/saripos.blade.php

## New files

resources/views/components/page-header.blade.php
resources/views/components/stat.blade.php
resources/views/components/money.blade.php
resources/views/components/stock-badge.blade.php
resources/views/errors/403.blade.php, 404.blade.php, 419.blade.php
tests/Feature/ErrorPagesTest.php

## Design tokens (all in resources/css/app.css, under @theme)

forest = primary green     cream = awning and highlights     gold = accent
brick = out of stock and errors     mist = page background and borders     ink = text
Change a color there and the whole app follows.
