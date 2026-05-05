# CollectHub — Web Application for Collectibles Management

Bachelor's Thesis Project

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.1+ (custom MVC, no framework) |
| Database | MySQL 8+ via PDO |
| Templates | Handlebars.js (client-side, SugarCRM pattern) |
| Styles | Tailwind CSS (CDN) |
| Images | Cloudinary |

## Design Patterns

- **MVC** — Router → Controller → Repository → View
- **Repository Pattern** — `BaseRepository` abstraction; controllers never touch PDO directly
- **Strategy Pattern** — Validator class with chainable rules
- **Front Controller** — single `public/index.php` entry point
- **Singleton** — `Database::getInstance()` for PDO connection reuse

## Setup

### 1. Requirements
- PHP 8.1+, Composer, MySQL 8+, Apache/Nginx (or `php -S`)

### 2. Install dependencies
```bash
composer install
```

### 3. Configure environment
```bash
cp .env.example .env
# Edit .env with your DB credentials and Cloudinary URL
```

### 4. Create database
```bash
mysql -u root -p < database/schema.sql
```

### 5. Run (development)
```bash
php -S localhost:8000 -t public
```

Visit [http://localhost:8000](http://localhost:8000)

## Project Structure

```
collectibles-manager/
├── public/              # Web root — index.php front controller
│   └── assets/          # CSS, JS, images
├── src/
│   ├── Core/            # Router, App, Database (Singleton), Session, Controller
│   ├── Controllers/     # One per feature (Auth, Collectible, Collection, Marketplace, Dashboard)
│   ├── Repositories/    # Repository Pattern — BaseRepository + domain repos
│   └── Helpers/         # Cloudinary upload, Validator (Strategy)
├── views/
│   ├── layouts/main.php # Tailwind layout shell
│   ├── partials/        # Navbar, footer, flash
│   └── */               # Feature views — PHP renders skeleton, HBS renders data
├── database/schema.sql  # Full MySQL schema + seed categories
└── .env.example
```

## Features

- **Auth** — Register, Login, Logout, session management
- **Collectibles** — Full CRUD, multi-image upload (Cloudinary), tags, search & filter
- **Collections** — Group collectibles, public/private, cover image
- **Marketplace** — List items for sale/trade, send/respond to offers
- **Dashboard** — Stats, value chart (Chart.js), wishlist, trade management
- **Wishlist** — Save items of interest
