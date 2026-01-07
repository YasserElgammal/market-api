# Market API

A Laravel-based API that manages orders and payments with a clean, extensible structure, enabling easy integration of additional payment gateways.

## 🚀 Features

- **JWT Authentication**: Secure user registration and login using `tymon/jwt-auth`.
- **Order Management**: Complete CRUD operations for orders, including status tracking and automatic total calculation.
- **Payment Strategy System**: A flexible payment processing system using the Strategy Pattern.
  - Supported Gateways: **Credit Card**, **PayPal**.
  - Easily extendable for new payment methods.
- **Bulk Stock Management**: Efficiently handles product inventory updates using atomic database operations.
- **Service-Repository Architecture**: Separated business logic and data access layers for better maintainability and testability.
- **Modern Tech Stack**: PHP 8.2+, Laravel 12, MySQL/SQLite.

---

## 🛠️ Architecture & Technical Highlights

### Strategy Pattern (Payments)
The project implements a `PaymentStrategyContext` that dynamically selects the appropriate gateway implementation (`CreditCardGateway`, `PaypalGateway`) based on the request. All gateways implement the `PaymentGatewayInterface`.

### Database Integrity
- **Transactions**: All critical operations (like order creation and stock adjustment) are wrapped in database transactions to ensure data consistency.
- **Atomic Operations**: Stock adjustments use raw SQL CASE statements to update multiple product records in a single query, preventing race conditions.

### Service-Repository Pattern
- **Models**: Simple Eloquent models.
- **Repositories**: Handle database queries.
- **Services**: Contain business logic and interact with repositories and external systems.
- **Controllers**: Handle HTTP requests and delegate work to services.

---

## 📦 Installation

### Prerequisites
- PHP >= 8.2
- Composer
- MySQL or SQLite

### Quick Setup (Recommended)
The project includes a unified setup script:
```bash
composer setup
```
*This command will install dependencies, create the `.env` file, generate keys, jwt secet , and run migrations.*

### Manual Setup
1. **Clone the repository**:
   ```bash
   git clone <repository-url>
   cd market-api
   ```

2. **Install dependencies**:
   ```bash
   composer install
   ```

3. **Environment Setup**:
   ```bash
   cp .env.example .env
   ```
   *Edit `.env` to configure your database settings.*

4. **Generate App Key & JWT Secret**:
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   ```

5. **Run Migrations & Seeders**:
   ```bash
   php artisan migrate --seed
   ```

6. **Start the server**:
   ```bash
   php artisan serve
   ```

---

## 📡 API Endpoints

### Authentication
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Register a new user |
| `POST` | `/api/auth/login` | Login and receive JWT token |
| `POST` | `/api/auth/me` | Get authenticated user info |
| `POST` | `/api/auth/refresh` | Refresh JWT token |
| `POST` | `/api/auth/logout` | Logout user |

### Orders
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/orders` | List all orders (Paginated) |
| `POST` | `/api/orders` | Create a new order |
| `GET` | `/api/orders/{id}` | Get order details |
| `PUT` | `/api/orders/{id}` | Update an order |
| `DELETE` | `/api/orders/{id}` | Delete an order |

### Payments
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/payments` | List payment history |
| `POST` | `/api/payments` | Process a payment for an order |

#### Example: Process Payment Request
```json
{
    "order_id": 1,
    "payment_method": "credit_card",
    "details": {
        "card_number": "1234567890123456",
        "cvv": "123",
        "details": "Test Payment"
    }
}
```

---

## 🧪 Testing

The project includes comprehensive Feature and Unit tests.

Run tests using:
```bash
php artisan test
```

---

## 📄 Documentation

A Postman collection is available in the root directory: `Market-API-YasserElgammal.postman_collection.json`. Import it into Postman to quickly test all endpoints.

## ⚖️ License
This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
