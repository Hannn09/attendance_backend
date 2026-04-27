# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a Laravel 13 backend application intended for an attendance tracking system. The project uses PHP 8.3+ and follows Laravel's MVC architecture with a SQLite database.

## Development Commands

### Initial Setup
```bash
composer setup
```
This installs all dependencies (Composer and NPM), generates the application key, runs database migrations, and builds frontend assets.

### Development
```bash
composer dev
```
Runs the Laravel development server, queue worker, log monitor, and Vite dev server concurrently.

### Testing
```bash
composer test
```
Runs the PHPUnit test suite.

### Asset Building
```bash
npm run dev      # Development mode with hot module replacement
npm run build    # Production build
```

## Architecture

### Request Flow
HTTP requests → Routes (`routes/`) → Controllers (`app/Http/Controllers/`) → Models (`app/Models/`) → Database (SQLite)

### Database
- SQLite database located at `database/database.sqlite`
- Migrations in `database/migrations/`
- Uses Eloquent ORM for database interactions

### Frontend Assets
- Vite for asset compilation
- Tailwind CSS v4 for styling
- Entry point: `resources/css/app.css` and `resources/js/app.js`

## Configuration

- Environment variables in `.env` (database connection, app settings)
- Main config files in `config/` directory
- Database configuration in `config/database.php` (defaults to SQLite)

## Key Conventions

- Controllers in `app/Http/Controllers/`
- Models in `app/Models/` (extend base `Illuminate\Database\Eloquent\Model`)
- Web routes in `routes/web.php`, API routes in `routes/api.php`
- Views in `resources/views/` using Blade templating
- Migrations in `database/migrations/`
- Tests in `tests/Feature/` and `tests/Unit/`

## Current State

This is a fresh Laravel installation with basic scaffolding. Attendance-specific features (models, controllers, API routes) have not yet been implemented.
