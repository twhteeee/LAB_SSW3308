# Lab 3 – Campus Event Portal (Laravel)

Server-rendered event list, event detail and registration form built with Laravel 12 and Blade.
Registrations are validated only and not stored yet (persistence comes in Lab 4).

## Requirements

- PHP 8.2+ (tested with PHP 8.2.12)
- Composer 2.x (tested with Composer 2.11.0)

## Install

```bash
cd C:\Lab_Exercise
composer create-project laravel/laravel:^11.0 lab03-laravel
cd lab03-laravel
git checkout lab03-laravel
composer install
copy .env.example .env
php artisan key:generate
```

`.env` is listed in `.gitignore` and is never committed.

## Run

```bash
php artisan serve
```

Open http://127.0.0.1:8000

## Useful commands

```bash
php artisan route:list --except-vendor  # named routes
php artisan test                        # feature tests
vendor/bin/pint                         # code formatter
```

## Routes

| Method | URI             | Name                | Action                         |
| ------ | --------------- | ------------------- | ------------------------------ |
| GET    | /               | events.index        | EventController@index          |
| GET    | /events/{event} | events.show         | EventController@show (numeric) |
| POST   | /registrations  | registrations.store | RegistrationController@store   |
