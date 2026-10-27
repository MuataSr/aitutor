> **Status:** an early foundation build from late 2025, kept public as a reference for the
> Laravel 12 + Vue 3 + Inertia stack. It is not under active development.
> For the current free, open study apps see [Sabal](https://fcle.mu2.solutions) (FCLE) and
> [Tupelo Honey](https://tupelo.mu2.solutions) (TEAS and HESI A2).

# aitutor

AI-Powered Learning Management System built with Laravel 12, Vue 3, and Inertia.js.

<div align="center">

![PHP 8.2+](https://img.shields.io/badge/PHP-8.2+-777bb4?style=flat-square&logo=php&logoColor=white)
![Laravel 12](https://img.shields.io/badge/Laravel-12-ff2d20?style=flat-square&logo=laravel&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-4fc08d?style=flat-square&logo=vue.js&logoColor=white)
![Tailwind CSS v4](https://img.shields.io/badge/Tailwind-4.0-38bdf8?style=flat-square&logo=tailwindcss&logoColor=white)

</div>

## Features

### AI-Powered Features

| Feature | Description |
|---------|-------------|
| **AI Course Generator** | Create courses from document uploads |
| **The Oracle** | AI gradebook with at-risk student detection |
| **Dynamic Cohorts** | AI-suggested study groups |
| **Context Lens** | Auto-generated glossary terms |
| **AI Chat Assistant** | Interactive learning Q&A |
| **AI Quiz Generator** | Automated assessment creation |

### Core LMS Features

- User authentication and role-based access
- Course management (public/protected/private)
- Lesson content with social marginalia
- Assessment system
- Notification stream
- User calendar

## Tech Stack

- **Backend**: Laravel 12, PHP 8.2, SQLite
- **Frontend**: Vue 3, Inertia.js, Tailwind CSS v4
- **Build**: Vite

## Quick Start

```bash
# Install PHP dependencies
composer install

# Install Node dependencies
npm install

# Setup environment
cp .env.example .env
php artisan key:generate
php artisan migrate --force
npm run build

# Development server
composer run dev
```

## Project Structure

```
aitutor/
├── app/
│   ├── Http/Controllers/    # HTTP controllers
│   ├── Models/              # Eloquent models
│   ├── Services/            # Business logic
│   └── Providers/           # Service providers
├── database/migrations/     # Database schema
├── resources/js/
│   ├── Pages/               # Inertia pages
│   ├── Components/          # Vue components
│   └── Layouts/             # Page layouts
├── routes/web.php           # Route definitions
└── tests/                   # Feature/Unit tests
```

## Commands

```bash
# Run tests
composer test

# Lint code style
./vendor/bin/pint

# Clear cache
php artisan config:clear

# View logs
php artisan pail
```

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for guidelines.

## License

MIT License - see [LICENSE](LICENSE) for details.
