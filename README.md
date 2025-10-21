# Accounting System Backend API

A production-grade, multi-tenant SaaS accounting system built with Laravel 11. This application provides a complete accounting solution with automated journal entries and includes an AI-ready document processing hook for future enhancement.

## Tech Stack

- **Framework:** Laravel 11
- **Database:** MySQL
- **Authentication:** Laravel Sanctum (SPA/API tokens)
- **Storage:** AWS S3 (cloud file storage)
- **Queue:** Database driver (configurable to Redis/SQS)
- **Architecture:** Multi-tenant with business scoping

## Features

### Core Modules

1. **Authentication & Multi-Tenancy**
   - User registration and login with Sanctum tokens
   - Multi-business support (users can belong to multiple businesses)
   - Role-based access (admin/member)
   - Active business selection and scoping

2. **Contacts Management**
   - Customer management (CRUD)
   - Vendor management (CRUD)

3. **Chart of Accounts**
   - Pre-seeded default accounts for new businesses
   - Custom account creation
   - Protected system accounts
   - Account types: Asset, Liability, Equity, Revenue, Expense

4. **Sales & Invoicing**
   - Invoice management with line items
   - Automatic journal entry creation
   - Status tracking (Draft, Sent, Paid, Void)
   - Auto-generated invoice numbers

5. **Expense Management**
   - Bill management with line items
   - Automatic journal entry creation
   - Status tracking (Draft, Awaiting_Approval, Approved, Paid)
   - AI-ready document upload system

6. **Reporting**
   - Profit & Loss Statement
   - Balance Sheet
   - Period-based financial reports

7. **AI Document Processing Hook**
   - File upload endpoint for bills/invoices
   - Queue-based processing
   - S3 storage integration
   - Ready for FastAPI AI service integration

## Installation

### Prerequisites

- PHP 8.2+
- Composer
- MySQL 8.0+
- Node.js & NPM (for asset compilation)

### Setup Steps

1. **Clone and Install Dependencies**
   ```bash
   composer install
   npm install
   ```

2. **Environment Configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure Database**

   Edit `.env` file:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=accounting_system
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

4. **Configure AWS S3 (Required for file uploads)**

   Edit `.env` file:
   ```env
   FILESYSTEM_DISK=s3
   AWS_ACCESS_KEY_ID=your_access_key
   AWS_SECRET_ACCESS_KEY=your_secret_key
   AWS_DEFAULT_REGION=us-east-1
   AWS_BUCKET=your_bucket_name
   ```

5. **Run Migrations**
   ```bash
   php artisan migrate
   ```

6. **Install Laravel Sanctum**
   ```bash
   php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
   ```

7. **Start Queue Worker** (for background jobs)
   ```bash
   php artisan queue:work
   ```

8. **Start Development Server**
   ```bash
   php artisan serve
   ```

## API Documentation

### Authentication

#### Register
```http
POST /api/auth/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

#### Login
```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "password123"
}
```

Response includes:
- User data
- API token
- List of businesses

#### Logout
```http
POST /api/auth/logout
Authorization: Bearer {token}
```

### Business Management

#### Create Business
```http
POST /api/businesses
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "My Business LLC"
}
```

Note: When a business is created, the system automatically:
- Adds the creator as the owner
- Seeds default chart of accounts
- Assigns admin role to the owner

#### Select Active Business
```http
POST /api/businesses/{business_id}/select
Authorization: Bearer {token}
```

This sets the active business for subsequent requests. You can also pass the business ID via the `X-Business-Id` header.

### Protected Endpoints

All endpoints below require:
- `Authorization: Bearer {token}` header
- Active business selection (via session or `X-Business-Id` header)

#### Customers
```http
GET    /api/customers          # List all customers
POST   /api/customers          # Create customer
GET    /api/customers/{id}     # Get customer
PUT    /api/customers/{id}     # Update customer
DELETE /api/customers/{id}     # Delete customer
```

#### Vendors
```http
GET    /api/vendors            # List all vendors
POST   /api/vendors            # Create vendor
GET    /api/vendors/{id}       # Get vendor
PUT    /api/vendors/{id}       # Update vendor
DELETE /api/vendors/{id}       # Delete vendor
```

#### Chart of Accounts
```http
GET    /api/chart-of-accounts       # List all accounts
POST   /api/chart-of-accounts       # Create account
GET    /api/chart-of-accounts/{id}  # Get account
PUT    /api/chart-of-accounts/{id}  # Update account
DELETE /api/chart-of-accounts/{id}  # Delete account (system accounts protected)
```

#### Invoices
```http
GET    /api/invoices           # List all invoices
POST   /api/invoices           # Create invoice
GET    /api/invoices/{id}      # Get invoice
PUT    /api/invoices/{id}      # Update invoice (triggers journal entries on status change)
DELETE /api/invoices/{id}      # Delete invoice
```

**Create Invoice Example:**
```json
{
  "customer_id": 1,
  "date": "2024-01-15",
  "due_date": "2024-02-15",
  "tax": 10.00,
  "lines": [
    {
      "description": "Consulting Services",
      "quantity": 10,
      "unit_price": 150.00
    }
  ]
}
```

#### Bills
```http
GET    /api/bills              # List all bills
POST   /api/bills              # Create bill
GET    /api/bills/{id}         # Get bill
PUT    /api/bills/{id}         # Update bill (triggers journal entries on status change)
DELETE /api/bills/{id}         # Delete bill
```

#### File Upload (AI Hook)
```http
POST /api/uploads/bill
Authorization: Bearer {token}
X-Business-Id: {business_id}
Content-Type: multipart/form-data

file: [PDF/JPG/PNG file]
```

This endpoint:
1. Validates the file
2. Uploads to S3 at `business_{id}/uploads/`
3. Creates an Upload record with status "Pending"
4. Dispatches a queue job for processing
5. Returns immediately with upload details

**Get Upload Status:**
```http
GET /api/uploads/{upload_id}
```

**List Uploads:**
```http
GET /api/uploads
```

#### Reports

**Profit & Loss:**
```http
GET /api/reports/profit-and-loss?start_date=2024-01-01&end_date=2024-12-31
```

Response:
```json
{
  "report": "Profit & Loss Statement",
  "business": "My Business LLC",
  "period": {
    "start_date": "2024-01-01",
    "end_date": "2024-12-31"
  },
  "revenue": {
    "accounts": [...],
    "total": "50000.00"
  },
  "expenses": {
    "accounts": [...],
    "total": "30000.00"
  },
  "net_income": "20000.00"
}
```

**Balance Sheet:**
```http
GET /api/reports/balance-sheet?as_of_date=2024-12-31
```

Response:
```json
{
  "report": "Balance Sheet",
  "business": "My Business LLC",
  "as_of_date": "2024-12-31",
  "assets": {
    "accounts": [...],
    "total": "100000.00"
  },
  "liabilities": {
    "accounts": [...],
    "total": "40000.00"
  },
  "equity": {
    "accounts": [...],
    "total": "60000.00"
  },
  "total_liabilities_and_equity": "100000.00",
  "balanced": true
}
```

## Automated Journal Entries

The system automatically creates journal entries when:

### Invoice Created/Sent
```
Debit:  Accounts Receivable  $1,000
Credit: Sales Revenue        $1,000
```

### Invoice Paid
```
Debit:  Cash                 $1,000
Credit: Accounts Receivable  $1,000
```

### Bill Approved
```
Debit:  Office Expenses      $500
Credit: Accounts Payable     $500
```

### Bill Paid
```
Debit:  Accounts Payable     $500
Credit: Cash                 $500
```

All journal entries enforce the accounting equation: **Debits = Credits**

## AI Integration (Future)

The file upload system is designed for AI document processing:

**Current Flow:**
1. File uploaded → Saved to S3
2. Upload record created with status "Pending"
3. Queue job dispatched
4. Job simulates processing (5 second delay)
5. Status updated to "Failed" with placeholder data

**Production Flow (To Implement):**
1. File uploaded → Saved to S3
2. Upload record created with status "Pending"
3. Queue job dispatched
4. Job calls FastAPI service with file
5. AI extracts: vendor, date, line items, total
6. System creates Bill from extracted data
7. Links Bill to Upload record
8. Status updated to "Completed"

**Implementation Location:**
[app/Jobs/ProcessBillUploadJob.php:34-50](app/Jobs/ProcessBillUploadJob.php#L34-L50)

## Database Schema

### Core Tables
- `users` - System users
- `businesses` - Tenant businesses
- `business_user` - Many-to-many pivot with roles
- `customers` - Customer contacts
- `vendors` - Vendor contacts
- `chart_of_accounts` - Accounting accounts
- `journal_entries` - Journal entry headers
- `journal_entry_lines` - Journal entry lines (debits/credits)
- `invoices` - Sales invoices
- `invoice_lines` - Invoice line items
- `bills` - Expense bills
- `bill_lines` - Bill line items
- `uploads` - File upload tracking

### System Tables
- `sessions` - User sessions
- `cache` - Application cache
- `jobs` - Queue jobs
- `failed_jobs` - Failed queue jobs

## Architecture Highlights

### Multi-Tenancy Implementation
- Business scoping via middleware
- All queries filtered by active business ID
- Session-based or header-based business selection
- Policy-based authorization

### Double-Entry Bookkeeping
- Enforced at service layer
- JournalService validates debits = credits
- Automatic journal creation via observers
- Polymorphic relations to source documents

### Queue Architecture
- Async processing for AI operations
- Isolated from HTTP request lifecycle
- Configurable drivers (database/Redis/SQS)
- Automatic retry and failure handling

## Security Features

- Laravel Sanctum token authentication
- Business-level authorization
- Protected system accounts
- Request validation via FormRequests
- SQL injection protection (Eloquent ORM)
- XSS protection (API responses)

## Default Chart of Accounts

Each new business is seeded with:

**Assets:**
- 1000 - Cash
- 1010 - Bank Account
- 1200 - Accounts Receivable
- 1500 - Inventory
- 1700 - Equipment

**Liabilities:**
- 2000 - Accounts Payable
- 2100 - Credit Card
- 2500 - Loans Payable

**Equity:**
- 3000 - Owner's Equity
- 3200 - Retained Earnings

**Revenue:**
- 4000 - Sales Revenue
- 4100 - Service Revenue
- 4900 - Other Income

**Expenses:**
- 5000 - Cost of Goods Sold
- 6000 - Salaries and Wages
- 6010 - Office Expenses
- 6020 - Rent Expense
- 6030 - Utilities Expense
- 6040 - Insurance Expense
- 6050 - Marketing and Advertising
- 6060 - Travel Expense
- 6070 - Depreciation Expense
- 6900 - Miscellaneous Expense

## Testing

Run the test suite:
```bash
php artisan test
```

## Deployment

### Production Checklist

1. Set `APP_ENV=production` in `.env`
2. Set `APP_DEBUG=false`
3. Configure production database
4. Set up AWS S3 credentials
5. Configure queue driver (Redis/SQS recommended)
6. Set up supervisor for queue workers
7. Configure CORS if needed
8. Set up SSL/HTTPS
9. Run migrations: `php artisan migrate --force`
10. Cache configuration: `php artisan config:cache`
11. Cache routes: `php artisan route:cache`

### Queue Worker (Supervisor Config)

```ini
[program:accounting-queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/storage/logs/worker.log
```

## License

This is a proprietary application. All rights reserved.

## Support

For technical support or feature requests, please contact the development team.
