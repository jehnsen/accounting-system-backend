# Postman Collection Guide - Accounting System API

## Overview

This guide will help you import and use the complete Postman collection for the Accounting System API.

## Files Included

1. **Accounting_System_API.postman_collection.json** - Main collection with all API endpoints
2. **Accounting_System.postman_environment.json** - Environment variables for local development

## Import Instructions

### Step 1: Import the Collection

1. Open Postman
2. Click **Import** button (top left)
3. Select **Accounting_System_API.postman_collection.json**
4. Click **Import**

### Step 2: Import the Environment

1. Click **Import** button again
2. Select **Accounting_System.postman_environment.json**
3. Click **Import**
4. Select "Accounting System - Local" from the environment dropdown (top right)

## Quick Start Guide

### 1. Authentication Flow

**Step 1: Login**
```
POST /api/auth/login
Body:
{
    "email": "john@example.com",
    "password": "password"
}
```

**Result:** The auth token is automatically saved to the environment variable `{{auth_token}}` and will be used for all subsequent requests.

**Available Demo Users:**
- john@example.com / password
- sarah@example.com / password
- michael@example.com / password
- emily@example.com / password
- david@example.com / password

### 2. Select a Business

After login, you'll receive a list of businesses. The first business ID is automatically saved.

**Manually select a business:**
```
POST /api/businesses/{{business_id}}/select
```

### 3. Start Making Requests

All requests automatically include:
- **Authorization:** Bearer token from login
- **X-Business-Id:** Active business context (for business-scoped endpoints)

## Collection Structure

The collection is organized into 10 modules:

### 01. Authentication
- **Register** - Create new user account
- **Login** - Get authentication token
- **Logout** - Revoke token
- **Get Current User** - View profile

### 02. Businesses (Multi-Tenancy)
- List all businesses
- Create business
- Get business details
- Update business
- Delete business
- Select active business

### 03. Customers
- List customers
- Create customer
- Get customer details
- Update customer
- Delete customer

### 04. Vendors
- List vendors
- Create vendor
- Get vendor details
- Update vendor
- Delete vendor

### 05. Chart of Accounts
- List all accounts
- List accounts by type (Asset, Liability, Equity, Revenue, Expense)
- Create account
- Get account details
- Update account
- Delete account

### 06. Journal Entries
- List journal entries
- Create manual journal entry
- Get journal entry details

### 07. Invoices (Sales)
- List invoices
- Filter by status
- Create invoice
- Get invoice details
- Update invoice
- Mark as Sent (triggers journal entry)
- Mark as Paid (triggers journal entry)
- Delete invoice

### 08. Bills (Expenses)
- List bills
- Filter by status
- Create bill
- Get bill details
- Update bill
- Mark as Approved (triggers journal entry)
- Mark as Paid (triggers journal entry)
- Delete bill

### 09. File Uploads (AI Processing)
- Upload bill document
- List uploads
- Get upload details

### 10. Reports
- Profit & Loss Statement
- Balance Sheet

## Environment Variables

The collection uses the following variables (automatically managed):

| Variable | Description | Set By |
|----------|-------------|--------|
| `base_url` | API base URL | Manual (default: http://localhost:8000/api) |
| `auth_token` | Authentication token | Auto-set on login |
| `business_id` | Active business ID | Auto-set on login/create |
| `customer_id` | Last created customer | Auto-set on customer create |
| `vendor_id` | Last created vendor | Auto-set on vendor create |
| `invoice_id` | Last created invoice | Auto-set on invoice create |
| `bill_id` | Last created bill | Auto-set on bill create |
| `account_id` | Last created account | Auto-set on account create |

## Testing Workflow Examples

### Example 1: Create and Send an Invoice

1. **Login** → `POST /api/auth/login`
2. **Create Customer** → `POST /api/customers`
3. **Create Invoice** → `POST /api/invoices`
   ```json
   {
       "customer_id": 1,
       "invoice_number": "INV-001",
       "issue_date": "2024-01-20",
       "due_date": "2024-02-20",
       "status": "Draft",
       "lines": [
           {
               "description": "Consulting Services",
               "quantity": 10,
               "unit_price": 100.00,
               "tax_rate": 0.10
           }
       ]
   }
   ```
4. **Mark as Sent** → `PUT /api/invoices/{{invoice_id}}`
   ```json
   {
       "status": "Sent"
   }
   ```
   *This creates a journal entry: DR Accounts Receivable, CR Sales Revenue*

5. **View Journal Entry** → `GET /api/journal-entries`

### Example 2: Record and Pay a Bill

1. **Login** → `POST /api/auth/login`
2. **Create Vendor** → `POST /api/vendors`
3. **Create Bill** → `POST /api/bills`
   ```json
   {
       "vendor_id": 1,
       "bill_number": "BILL-001",
       "bill_date": "2024-01-20",
       "due_date": "2024-02-20",
       "status": "Draft",
       "lines": [
           {
               "description": "Office Supplies",
               "quantity": 5,
               "unit_price": 50.00,
               "tax_rate": 0.08
           }
       ]
   }
   ```
4. **Mark as Approved** → `PUT /api/bills/{{bill_id}}`
   ```json
   {
       "status": "Approved"
   }
   ```
   *This creates a journal entry: DR Expense, CR Accounts Payable*

5. **Mark as Paid** → `PUT /api/bills/{{bill_id}}`
   ```json
   {
       "status": "Paid"
   }
   ```
   *This creates a journal entry: DR Accounts Payable, CR Cash*

### Example 3: Generate Financial Reports

1. **Login** → `POST /api/auth/login`
2. **Profit & Loss** → `GET /api/reports/profit-loss?start_date=2024-01-01&end_date=2024-12-31`
3. **Balance Sheet** → `GET /api/reports/balance-sheet?as_of_date=2024-12-31`

### Example 4: Upload Bill for AI Processing

1. **Login** → `POST /api/auth/login`
2. **Upload Document** → `POST /api/upload/bill`
   - Select a file (PDF, PNG, or JPG)
   - File is uploaded to S3
   - Background job is queued for AI processing
3. **Check Status** → `GET /api/uploads`
4. **View Results** → `GET /api/uploads/1`

## Key Features

### Auto-Save Variables
Many requests include test scripts that automatically save IDs to environment variables:
- Login saves `auth_token` and `business_id`
- Create endpoints save their respective IDs

### Automated Journal Entries
When you change invoice/bill statuses, journal entries are automatically created:

**Invoice Flow:**
- Draft → Sent: DR Accounts Receivable, CR Sales Revenue
- Sent → Paid: DR Cash, CR Accounts Receivable

**Bill Flow:**
- Draft → Approved: DR Expense, CR Accounts Payable
- Approved → Paid: DR Accounts Payable, CR Cash

### Multi-Tenancy
All business-scoped endpoints require the `X-Business-Id` header, which is automatically included in requests.

## Double-Entry Bookkeeping Validation

When creating manual journal entries, the system enforces:
- Debits must equal Credits
- Minimum 2 lines required
- All amounts must be positive

Example valid journal entry:
```json
{
    "date": "2024-01-15",
    "description": "Bank reconciliation adjustment",
    "lines": [
        {
            "account_id": 1,
            "type": "Debit",
            "amount": 500.00,
            "description": "Cash adjustment"
        },
        {
            "account_id": 10,
            "type": "Credit",
            "amount": 500.00,
            "description": "Miscellaneous income"
        }
    ]
}
```

## Error Handling

The API returns standard HTTP status codes:

- **200 OK** - Success (GET, PUT)
- **201 Created** - Resource created (POST)
- **204 No Content** - Success with no content (DELETE)
- **400 Bad Request** - Validation error
- **401 Unauthorized** - Missing or invalid token
- **403 Forbidden** - Not a member of the business
- **404 Not Found** - Resource not found
- **422 Unprocessable Entity** - Validation failed
- **500 Internal Server Error** - Server error

## Tips & Best Practices

1. **Always login first** - The auth token expires after 2 hours
2. **Check environment selection** - Make sure "Accounting System - Local" is selected
3. **Use the demo data** - 5 businesses with customers, vendors, invoices, and bills are pre-seeded
4. **Watch the console** - Test scripts log saved variables for debugging
5. **Check journal entries** - After changing invoice/bill status, view journal entries to see automated accounting
6. **Filter by status** - Use query parameters to filter invoices/bills by status
7. **Date format** - Always use YYYY-MM-DD format for dates

## Troubleshooting

### "No active business selected" error
- Make sure the `X-Business-Id` header is included (should be automatic)
- Check that `{{business_id}}` variable has a value in your environment

### "Unauthenticated" error
- Run the Login request again to get a fresh token
- Check that the environment is selected (top right dropdown)

### Variables not saving
- Check the Console tab (bottom of Postman) for script errors
- Ensure you're using the imported environment, not a duplicate

### File upload not working
- Make sure your `.env` has correct AWS S3 credentials
- For local testing, you can use `FILESYSTEM_DISK=local` instead

## API Documentation Links

For detailed endpoint documentation, see:
- [README.md](README.md) - Main project documentation
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md) - Complete API reference

## Support

If you encounter issues:
1. Check the Laravel logs: `storage/logs/laravel.log`
2. Verify the server is running: `php artisan serve`
3. Test database connection: `php artisan migrate:status`
4. Check queue worker: `php artisan queue:work`

## Next Steps

After testing the API with Postman:
1. Integrate with your frontend application
2. Implement the FastAPI AI service for bill processing
3. Add unit and feature tests
4. Deploy to production

---

**Happy Testing! 🚀**
