# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is an **Expense Management System** built with Laravel 12 and Vue 3. The system allows users to track their expenses with an integrated WhatsApp bot powered by ChatGPT for automatic expense registration.

The application uses:
- **Backend**: Laravel 12 (PHP 8.2+)
- **Frontend**: Vue 3 + Inertia.js + PrimeVue
- **Styling**: Tailwind CSS v4
- **Database**: SQLite (default)
- **Authentication**: Laravel Jetstream with Sanctum
- **Authorization**: Spatie Laravel Permission (roles & permissions)
- **WhatsApp**: Twilio API for WhatsApp integration
- **AI**: OpenAI ChatGPT (gpt-4o-mini) for natural language expense parsing
- **Build Tool**: Vite 6

### Key Features

1. **Expense Management** - CRUD operations for tracking expenses with categories, amounts, dates, and payment methods
2. **WhatsApp Integration** - Send expenses via WhatsApp messages (e.g., "Gasté 40 pesos en café")
3. **AI-Powered Parsing** - ChatGPT automatically extracts and categorizes expense details from natural language
4. **Interactive UI** - PrimeVue DataTable with filtering, sorting, and pagination
5. **Multi-user Support** - User roles for different permission levels

### User Roles

1. **Administrador** - Full system access, can manage all expenses and users
2. **Mesero** - Can manage specific operations
3. **Usuario** - Can manage their own expenses

## Development Commands

### Initial Setup
```bash
composer setup
```
This runs installation, generates app key, runs migrations, installs npm dependencies, and builds assets.

### Development Server
```bash
composer dev
```
This starts all development services concurrently:
- Laravel development server (port 8000)
- Queue worker
- Laravel Pail (log viewer)
- Vite dev server (HMR)

Alternative individual commands:
```bash
php artisan serve          # Start Laravel dev server
npm run dev               # Start Vite dev server only
php artisan queue:work    # Run queue worker
php artisan pail          # Watch logs
```

### Testing
```bash
composer test              # Run PHPUnit tests
php artisan test          # Alternative test command
php artisan test --filter TestName  # Run specific test
```

### Code Quality
```bash
./vendor/bin/pint         # Format PHP code (Laravel Pint)
```

### Database
```bash
php artisan migrate              # Run migrations
php artisan migrate:fresh        # Drop all tables and re-run migrations
php artisan migrate:fresh --seed # Fresh migrations + seeders
php artisan db:seed              # Run seeders
```

### Frontend Build
```bash
npm run build             # Build for production
npm run dev              # Development with HMR
```

## Architecture

### Backend Structure

**Routes**: Defined in `routes/web.php` (web routes) and `routes/api.php` (API routes). Jetstream auto-registers authentication routes.

**Controllers**: Located in `app/Http/Controllers/`. Currently minimal as the starter uses closure-based routes.

**Models**: Located in `app/Models/`. The `User` model includes Jetstream traits:
- `HasApiTokens` (Sanctum)
- `HasProfilePhoto` (Jetstream)
- `TwoFactorAuthenticatable` (Fortify)
- `HasRoles` (Spatie Permission)

**Actions**: Jetstream uses action classes (not controllers) for profile management operations in `app/Actions/Fortify/` and `app/Actions/Jetstream/`.

**Middleware**: Custom middleware in `app/Http/Middleware/`. Authentication uses Sanctum with session middleware.

**Database**: Uses SQLite by default (`database/database.sqlite`). Migrations in `database/migrations/` include:
- User authentication tables (users, password resets)
- Jetstream 2FA and personal access tokens
- Spatie Permission tables (roles, permissions, model_has_roles, role_has_permissions)
- Cache and job queue tables

**Seeders**: `database/seeders/RolePermissionSeeder.php` creates the three roles and assigns permissions. Run with `php artisan db:seed --class=RolePermissionSeeder`

### Frontend Structure

**Entry Point**: `resources/js/app.js` initializes Inertia with Vue 3 and Ziggy (for Laravel route helpers in JS).

**Pages**: Vue components in `resources/js/Pages/` correspond to Inertia page responses:
- `Home.vue` - Public homepage for the coffee shop (route: `/`)
- `Dashboard.vue` - Authenticated dashboard
- `Profile/` - User profile pages (Jetstream)
- `Auth/` - Authentication pages (login, register, etc.)
- `API/` - API token management

**Components**: Reusable Vue components in `resources/js/Components/`:
- Form components (TextInput, Checkbox, etc.)
- UI components (Modal, Dropdown, Button variants)
- Jetstream-specific components (AuthenticationCard, FormSection, etc.)

**Layouts**: Page layouts in `resources/js/Layouts/` (AppLayout, GuestLayout provided by Jetstream).

**Styling**: Tailwind CSS in `resources/css/app.css`. Configuration in `tailwind.config.js` using Tailwind v4 with Vite plugin.

### Inertia.js Pattern

- Backend controllers/routes use `Inertia::render('PageName', $props)` to return page components with data
- Frontend uses `<Link>` components for navigation (not `<a>` tags) to preserve SPA behavior
- Shared data (auth user, flash messages) available via `usePage()` composable
- Forms use Inertia form helpers (`useForm()`) for validation and processing

### Authentication Flow

- Jetstream with Inertia stack provides complete authentication UI
- Uses Sanctum for API token authentication
- Fortify handles authentication logic (login, registration, password reset)
- 2FA support available via `TwoFactorAuthenticatable` trait
- Profile management pages auto-generated by Jetstream

### Configuration

**Jetstream Features** (`config/jetstream.php`):
- Stack: `inertia`
- Guard: `sanctum`
- Currently enabled features: Account deletion
- Disabled features: Terms/Privacy, Profile photos, API, Teams

**Environment**: Configuration in `.env` file. Copy `.env.example` for new installations.

## Key Development Patterns

### Adding New Pages
1. Create Vue component in `resources/js/Pages/`
2. Add route in `routes/web.php` returning `Inertia::render('YourPage', $data)`
3. Use authenticated middleware for protected pages: `Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])->group(...)`

### Accessing Routes in Frontend
Use Ziggy's `route()` helper:
```js
import { router } from '@inertiajs/vue3';
router.visit(route('dashboard'));
```

### Form Handling
Use Inertia forms for validation and submission:
```js
import { useForm } from '@inertiajs/vue3';
const form = useForm({ /* fields */ });
form.post(route('your.route'));
```

### Accessing Authenticated User
In Vue components:
```js
import { usePage } from '@inertiajs/vue3';
const page = usePage();
const user = page.props.auth.user;
```

### Working with Roles and Permissions

**Checking roles in backend:**
```php
// Check if user has a role
if ($user->hasRole('Administrador')) { }

// Check if user has permission
if ($user->can('manage products')) { }

// Middleware usage
Route::middleware(['role:Administrador'])->group(...);
Route::middleware(['permission:create products'])->group(...);
```

**Assigning roles:**
```php
$user->assignRole('Usuario');
$user->syncRoles(['Mesero']);
```

Available permissions:
- Product management: `view products`, `create products`, `edit products`, `delete products`
- Order management: `view orders`, `create orders`, `edit orders`, `delete orders`, `manage own orders`
- User management: `view users`, `create users`, `edit users`, `delete users`
- Waiter operations: `manage tables`, `serve customers`, `process payments`

## Database

SQLite database file: `database/database.sqlite`

When creating new models, follow Laravel conventions and place in `app/Models/`.
