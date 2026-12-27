# SIGMA - Special Interest Group Management Assistant
Conference planning software for furry conventions

> [!WARNING]
> This project is being actively developed and some features are still in progress!
> A full guide for installation and setup will follow as soon as all core features has been implemented!

> [!NOTE]
> If you experience any issues or want to give some feedback feel free to [open a new issue](https://github.com/sachsenfurs/sigma/issues/new)

This project uses Laravel 13, Livewire 4, Filament 5, Bootstrap, Vue and Alpine.js.

Convention & Event Management System for the [EAST Convention](https://www.sachsenfurs.de/east) featuring:
- Manage SIGs/Panels/Events/Hosts/Locations
- Displaying timetable (Responsive UI, mobile friendly)
- API for digital signage and external services (eg. LASSIE)
- Application for SIGs, Art Show, Dealers Den
- Creating event reminders via Telegram
- Registering for specific events or even timeslots within the event (Photoshooting etc.)

# Installation

## System requirements
- PHP 8.4.1 or later in the PHP 8 series, tested with PHP 8.6.1
- Composer 2 and the [Laravel 13 PHP extensions](https://laravel.com/docs/13.x/deployment#server-requirements), plus GD, Intl, ZIP and PDO MySQL
- Node.js 22.12+ with npm for the frontend build, tested with Node.js 24

## Local installation
1. Clone git repository
2. Copy file `.env.example` to `.env`
3. Add your local database credentials
4. Run `composer install`, `npm ci` and `npm run build` (or `npm run dev` during development)
5. Generate app key with this command `php artisan key:generate`
6. (Optional) Test connection with `php artisan db`, when successful, exit with typing `exit`
7. Create tables in database `php artisan migrate`
8. (Optional) Fill with testing data `php artisan db:seed` or if you want to refresh the whole database `php artisan migrate:fresh --seed`
9. run local webserver with `php artisan serve` [`--port=80`]

## Tests
Run `php artisan test` with PDO SQLite enabled. The default test database is in memory. To use MariaDB, set the database environment variables to point to a dedicated test database. The test suite rebuilds its tables.

## Production
- Install the locked dependencies with `composer install --no-dev --optimize-autoloader` and `npm ci`.
- Run `npm run build`, `php artisan migrate --force` and `php artisan optimize`.
- To quickly create the initial data run the ` php artisan db:seed ProductionSeeder`

# FAQ

## Adding a custom repository to composer.json
If you need to extend the features of, lets say, filament-fullcalendar, create a fork and add the following

```
    "repositories": [
        {
            "type": "package",
            "package": {
                "name": "saade/filament-fullcalendar",
                "version": "4.0.1",
                "source": {
                    "url": "https://github.com/URL-TO-YOUR-REPO OR local file path (absolute)",
                    "type": "git",
                    "reference": "4.x"
                },
                "autoload": {
                    "psr-4": {
                        "Saade\\FilamentFullCalendar\\": "src"
                    }
                },
                "extra": {
                    "laravel": {
                        "providers": [
                            "Saade\\FilamentFullCalendar\\FilamentFullCalendarServiceProvider"
                        ]
                    }
                }
            }
        }
    ],
```
