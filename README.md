# Lumina PHP Framework

Ultra-light PHP microframework with HTMX integration and Auto-Routing.

## Features

- **Auto-Routing** — No manual route definitions. Controllers are resolved automatically.
- **HTMX Integration** — First-class HTMX support for modern web apps.
- **MVC Architecture** — Models, Views, Controllers with Service Layer.
- **Query Builder** — Fluent SQL query builder with PDO.
- **CLI Commands** — Built-in CLI for common tasks.
- **Container & DI** — Simple dependency injection container.
- **Collections** — Fluent collection utilities.
- **Error Handling** — Custom error handler with detailed responses.

## Requirements

- PHP >= 8.1
- PDO, JSON, and mbstring extensions

## Installation

```bash
composer create-project lumina/framework
```

Or clone and install:

```bash
git clone https://github.com/Erick-arch-bit/Lumina-P.git
cd Lumina-P
composer install
```

## Quick Start

```bash
php lumina serve
```

This starts the built-in PHP server. Your app will be available at `http://localhost:8000`.

## Directory Structure

```
├── app/
│   ├── Controllers/     # Application controllers
│   ├── Middleware/       # Middleware classes
│   ├── Models/           # Eloquent-like models
│   └── Services/         # Business logic layer
├── config/
│   ├── app.php           # Application configuration
│   └── database.php      # Database configuration
├── migrations/           # Database migrations
├── public/
│   └── index.php         # Entry point
├── resources/
│   └── views/            # View templates
├── src/
│   ├── Commands/         # CLI commands
│   ├── Core/             # Framework core
│   └── Helpers/          # Helper functions
├── vendor/               # Composer dependencies
├── composer.json
└── lumina                # CLI entry point
```

## Configuration

Edit `config/app.php` for app settings and `config/database.php` for database connection.

## License

MIT