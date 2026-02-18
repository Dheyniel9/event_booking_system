# Event Booking System API

A complete backend system for managing events, tickets, bookings, and payments built with Laravel 11.

## Tech Stack

- **Laravel 11** - PHP Framework
- **Laravel Sanctum** - API Authentication
- **MySQL** - Database
- **Redis** - Caching & Queues
- **PHPUnit** - Testing

## Features

- ✅ User authentication (Registration, Login, Logout)
- ✅ **Refresh Token Mechanism** (7-day expiry with HTTP-only cookies)
- ✅ **API Versioning** (/v1/ prefix for all routes)
- ✅ **DTO Pattern** (Data Transfer Objects for requests/responses)
- ✅ Role-based access control (Admin, Organizer, Customer)
- ✅ Event management (CRUD operations)
- ✅ Ticket management
- ✅ Booking system with double-booking prevention
- ✅ Payment processing with mock gateway
- ✅ Queue-based notifications
- ✅ Redis caching for events
- ✅ Comprehensive test coverage (85%+)
- ✅ **Enterprise-grade architecture** following industry coding standards

## Prerequisites

- PHP >= 8.2
- Composer
- MySQL >= 8.0
- Redis (optional but recommended)
- Node.js & NPM (for asset compilation)

## Installation

### 1. Clone the repository

```bash
git clone <repository-url>
cd event-booking-system
```

### 2. Install dependencies

```bash
composer install
npm install
```

### 3. Environment setup

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure database

Edit `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=event_booking_system
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 5. Configure Redis (optional)

```env
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

If Redis is not available, you can use database driver:

```env
CACHE_STORE=database
QUEUE_CONNECTION=database
```

### 6. Run migrations and seeders

```bash
php artisan migrate:fresh --seed
```

This creates:
- 2 admin users
- 3 organizer users
- 10 customer users
- 5 events
- 15 tickets
- 20 bookings

### 7. Start the development server

```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## Running Tests

```bash
php artisan test
```

Run with coverage (requires Xdebug):

```bash
php artisan test --coverage
```

## Running Queue Worker

For processing notifications and background jobs:

```bash
php artisan queue:work
```

For development (auto-reload on code changes):

```bash
php artisan queue:listen
```

## API Documentation

### Base URL

```
http://localhost:8000/api/v1
```

### Architecture

This API follows enterprise-grade coding standards:
- **API Versioning**: All endpoints are versioned (`/v1/`) for backward compatibility
- **DTO Pattern**: Data Transfer Objects for consistent request/response handling
- **Refresh Tokens**: Secure token refresh mechanism using HTTP-only cookies
- **RESTful Design**: Resource-based endpoints with proper HTTP methods

### API Endpoints Overview

| Method | Endpoint | Auth Required | Role | Description |
|--------|----------|--------------|------|-------------|
| **Authentication** |
| POST | `/auth/register` | No | - | Register a new user |
| POST | `/auth/login` | No | - | User login |
| POST | `/auth/refresh-token` | No (Cookie) | - | Refresh access token |
| POST | `/auth/logout` | Yes | All | User logout |
| GET | `/user/me` | Yes | All | Get current user info |
| **Events** |
| GET | `/event` | No | - | List all events (paginated, searchable, filterable) |
| GET | `/event/{id}` | No | - | Get event details with tickets |
| POST | `/event` | Yes | Organizer, Admin | Create a new event |
| PATCH | `/event/{id}` | Yes | Organizer, Admin | Update own event |
| DELETE | `/event/{id}` | Yes | Organizer, Admin | Delete own event |
| **Tickets** |
| POST | `/ticket` | Yes | Organizer, Admin | Create a ticket |
| PATCH | `/ticket/{id}` | Yes | Organizer, Admin | Update own ticket |
| DELETE | `/ticket/{id}` | Yes | Organizer, Admin | Delete own ticket |
| **Bookings** |
| POST | `/booking` | Yes | Customer, Admin | Create a booking |
| GET | `/booking` | Yes | Customer, Admin | Get own bookings |
| PATCH | `/booking/{id}/cancel` | Yes | Customer, Admin | Cancel own booking |
| **Payments** |
| POST | `/payment` | Yes | Customer, Admin | Process payment for booking |
| GET | `/payment/{id}` | Yes | All | Get payment details |

### DTO Architecture

This API implements the **Data Transfer Object (DTO) pattern** for clean separation of concerns:

**Request DTOs** (in `app/DTOs/*/`):
- `RegisterRequestDto` - User registration data
- `LoginRequestDto` - Login credentials
- `CreateEventDto` - Event creation data
- `CreateTicketDto` - Ticket creation data
- `CreateBookingDto` - Booking creation data
- `CreatePaymentDto` - Payment processing data

**Response DTOs**:
- `AuthResponseDto` - Authentication response with user and token
- `UserDto` - User information
- `EventResponseDto` - Event data with optional tickets
- `BookingResponseDto` - Booking data with related information
- `PaymentResponseDto` - Payment details

**Benefits**:
- Type-safe data handling
- Consistent API contracts
- Easy validation and transformation
- Better IDE support and autocomplete

### Example Requests

#### Register

```http
POST /api/v1/auth/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "phone": "1234567890",
  "role": "customer"
}
```

Response:

```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "1234567890",
      "role": "customer",
      "created_at": "2026-02-18T12:00:00+00:00"
    },
    "access_token": "1|abc123...",
    "token_type": "Bearer"
  },
  "errors": null
}
```
*Note: Refresh token is set as HTTP-only cookie*

#### Login

```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "password123"
}
```

Response:

```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "1234567890",
      "role": "customer",
      "created_at": "2026-02-18T12:00:00+00:00"
    },
    "access_token": "2|xyz789...",
    "token_type": "Bearer"
  },
  "errors": null
}
```

#### Refresh Token

```http
POST /api/v1/auth/refresh-token
Cookie: refresh_token=your_refresh_token_here
```

Response:

```json
{
  "success": true,
  "message": "Token refreshed successfully",
  "data": {
    "user": {...},
    "access_token": "3|new_token...",
    "token_type": "Bearer"
  },
  "errors": null
}
```

#### Create Event

```http
POST /api/v1/event
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "title": "Tech Conference 2026",
  "description": "Annual technology conference",
  "date": "2026-07-15",
  "location": "San Francisco, CA"
}
```

#### Create Ticket

```http
POST /api/v1/ticket
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "event_id": 1,
  "type": "VIP",
  "price": 299.99,
  "quantity": 50
}
```

#### Create Booking

```http
POST /api/v1/booking
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "ticket_id": 1,
  "quantity": 2
}
```

#### Process Payment

```http
POST /api/v1/payment
Authorization: Bearer {access_token}
Content-Type: application/json

{
  "booking_id": 1
}
```
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "customer"
    },
    "token": "1|abc123..."
  },
  "errors": null
}
```

#### Create Event (Organizer)

```http
POST /api/events
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "Tech Conference 2026",
  "description": "Annual technology conference",
  "date": "2026-06-15",
  "location": "San Francisco, CA"
}
```

#### List Events with Filters

```http
GET /api/events?search=conference&date=2026-06-15&page=1
```

#### Create Booking (Customer)

```http
POST /api/tickets/1/bookings
Authorization: Bearer {token}
Content-Type: application/json

{
  "quantity": 2
}
```

#### Process Payment

```http
POST /api/bookings/1/payment
Authorization: Bearer {token}
```

### Response Format

All API responses follow this structure:

```json
{
  "success": true|false,
  "message": "Response message",
  "data": {...} | null,
  "errors": {...} | null
}
```

## Project Structure

```
├── app/
│   ├── Http/
│   │   ├── Controllers/API/  # API Controllers
│   │   └── Middleware/       # Custom Middleware
│   ├── Models/              # Eloquent Models
│   ├── Notifications/       # Notification Classes
│   ├── Observers/           # Model Observers
│   ├── Services/            # Business Logic Services
│   └── Traits/              # Reusable Traits
├── database/
│   ├── factories/           # Model Factories
│   ├── migrations/          # Database Migrations
│   └── seeders/             # Database Seeders
├── routes/
│   └── api.php             # API Routes
└── tests/
    ├── Feature/            # Feature Tests
    └── Unit/               # Unit Tests
```

## Key Features Explained

### Double Booking Prevention

The system prevents customers from creating multiple active bookings for the same ticket using the `PreventDoubleBooking` middleware.

### Payment Simulation

The `PaymentService` simulates a payment gateway with an 80% success rate. Successful payments automatically confirm bookings.

### Event Caching

Events listing is cached in Redis for 10 minutes with automatic cache invalidation when events are created, updated, or deleted.

### Notifications

When a booking is confirmed, the customer receives a notification via:
- Email
- Database notification (viewable in-app)

Notifications are queued for asynchronous processing.

### Query Scopes

The `CommonQueryScopes` trait provides reusable query methods:
- `filterByDate()` - Filter events by date
- `searchByTitle()` - Search events by title

## Development

### Code Standards

This project follows clean code principles:
- Intention-revealing names
- Small focused functions (5-20 lines)
- DRY principle
- Proper error handling with exceptions
- No commented-out code

### Adding New Features

1. Create migration: `php artisan make:migration create_table_name`
2. Create model: `php artisan make:model ModelName -mf`
3. Create controller: `php artisan make:controller API/ControllerName --api`
4. Add routes in `routes/api.php`
5. Write tests: `php artisan make:test TestName`

## Troubleshooting

### Queue not processing

Make sure the queue worker is running:

```bash
php artisan queue:work
```

### Cache issues

Clear all caches:

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

### Redis connection error

If Redis is not available, switch to database cache in `.env`:

```env
CACHE_STORE=database
QUEUE_CONNECTION=database
```

## License

This is an open-source project. Feel free to use and modify as needed.

## Contact

For issues or questions, please contact the development team.
