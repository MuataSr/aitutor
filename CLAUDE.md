# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

aitutor - AI-Powered Learning Management System built with Laravel 12, Vue 3, Inertia.js, and Tailwind CSS v4.

## Development Commands

```bash
# Initial setup (installs dependencies, generates app key, runs migrations)
composer run setup

# Full development environment (PHP server + queue, logs, Vite)
composer run dev

# Run tests
composer test

# Build frontend assets for production
npm run build

# Development frontend only
npm run dev
```

### Artisan Commands

```bash
# Run a single test
php artisan test --filter=TestName

# Clear configuration cache
php artisan config:clear

# Run database migrations
php artisan migrate

# Lint code style
./vendor/bin/pint

# View logs in real-time
php artisan pail
```

## Architecture

### Backend (Laravel 12)

**Key Directories:**
- `app/Http/Controllers/` - HTTP controllers (Instructor, Reader namespaces)
- `app/Models/` - Eloquent models
- `app/Services/` - Business logic services
- `database/migrations/` - Database schema
- `routes/web.php` - Route definitions

**Controller Organization:**
- `Instructor\` - Course creation, AI generation, gradebook, assessments
- `Reader\` - Chat, marginalia comments
- Default namespace - Shared features (glossary, profile, calendar, notifications)

### Frontend (Vue 3 + Inertia)

- `resources/js/Pages/` - Inertia page components
- `resources/js/Components/` - Reusable Vue components
- `resources/js/Layouts/` - Page layouts

## Database

SQLite with database-backed session, cache, and queue:
- `DB_CONNECTION=sqlite`

## Middleware

- `instructor` - Custom middleware restricting routes to users with instructor role

## Tailwind Theme

- Background: `#FDFBF7`
- Primary: `#4A5D54` (Deep Sage Green)
- Secondary: `#334155`
- Accent: `#9F7AEA`
- Fonts: Inter (sans), Merriweather (serif)
