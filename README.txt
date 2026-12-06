CineSync
========

A watch-party app for creating rooms, inviting guests, and watching video together.

Technology
----------
- Laravel 12 and PHP 8.2+
- Vue 3 with Inertia.js
- Video.js for video playback
- Vue Sonner for toast notifications
- MySQL for db
- Vite and Node.js for frontend development

Requirements
------------
- PHP 8.2 or newer
- Composer
- Node.js and npm
- Git

Get the project
---------------

    git clone https://github.com/subhobiswas/CineSync.git
    cd CineSync

Install dependencies
--------------------

    composer install
    npm install

Configure the application
-------------------------

Copy the example environment file:

    cp .env.example .env

Generate the Laravel application key:

    php artisan key:generate

To use MySQL , create a database and update these settings in .env:

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=CineSync
    DB_USERNAME=root
    DB_PASSWORD=

Then run the migrations:

    php artisan migrate

Run the application
-------------------

In the first terminal, start Laravel:

    php artisan serve

In another terminal, from the project directory, start Vite:

    npm run dev

In a third terminal, start the WebSocket server for live room chat:

    php artisan reverb:start

Open the URL shown by `php artisan serve` (usually http://127.0.0.1:8000) in your browser. Keep all three terminal processes running while developing.
