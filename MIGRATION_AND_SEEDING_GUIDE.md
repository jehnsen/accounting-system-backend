# Migration and Seeding Guide

## Migration Sequence Verified ✅

All migrations are properly ordered to respect foreign key dependencies.

### Migration Execution Order

```
1. users                    (0001_01_01_000000) - Base table
2. cache                    (0001_01_01_000001) - Independent
3. jobs                     (0001_01_01_000002) - Independent
4. businesses               (2024_01_01_000001) - Depends on: users ✅
5. business_user            (2024_01_01_000002) - Depends on: users, businesses ✅
6. customers                (2024_01_01_000003) - Depends on: businesses ✅
7. vendors                  (2024_01_01_000004) - Depends on: businesses ✅
8. chart_of_accounts        (2024_01_01_000005) - Depends on: businesses ✅
9. journal_entries          (2024_01_01_000006) - Depends on: businesses ✅
10. journal_entry_lines     (2024_01_01_000007) - Depends on: journal_entries, chart_of_accounts ✅
11. invoices                (2024_01_01_000008) - Depends on: businesses, customers ✅
12. invoice_lines           (2024_01_01_000009) - Depends on: invoices ✅
13. bills                   (2024_01_01_000010) - Depends on: businesses, vendors ✅
14. bill_lines              (2024_01_01_000011) - Depends on: bills ✅
15. uploads                 (2024_01_01_000012) - Depends on: businesses, users ✅
```

**Status:** ✅ All dependencies resolved in correct order

---

## Running Migrations

### First Time Setup

```bash
# 1. Configure database in .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=accounting_system
DB_USERNAME=root
DB_PASSWORD=your_password

# 2. Run migrations
php artisan migrate

# Expected output:
# Migration table created successfully.
# Migrating: 0001_01_01_000000_create_users_table
# Migrated:  0001_01_01_000000_create_users_table (XX.XXms)
# ...
# Migrated:  2024_01_01_000012_create_uploads_table (XX.XXms)
```

### Reset and Re-run

```bash
# Drop all tables and re-run migrations
php artisan migrate:fresh

# Drop all tables, re-run migrations, and seed
php artisan migrate:fresh --seed
```

### Rollback

```bash
# Rollback the last batch
php artisan migrate:rollback

# Rollback all migrations
php artisan migrate:reset

# Rollback and re-run all migrations
php artisan migrate:refresh
```

---

## Database Seeders

### Available Seeders

1. **UserSeeder** - Creates 5 demo users
2. **BusinessSeeder** - Creates 5 businesses with chart of accounts
3. **CustomerSeeder** - Creates 3-5 customers per business
4. **VendorSeeder** - Creates 3-5 vendors per business
5. **InvoiceSeeder** - Creates 5-8 invoices with line items per business
6. **BillSeeder** - Creates 4-7 bills with line items per business

### Seed Data Summary

| Resource | Quantity | Details |
|----------|----------|---------|
| **Users** | 5 | All with password: `password` |
| **Businesses** | 5 | Each with 23 default accounts |
| **Chart of Accounts** | 115 total | 23 accounts × 5 businesses |
| **Customers** | 15-25 | 3-5 per business |
| **Vendors** | 15-25 | 3-5 per business |
| **Invoices** | 25-40 | 5-8 per business with lines |
| **Invoice Lines** | 50-160 | 1-4 lines per invoice |
| **Bills** | 20-35 | 4-7 per business with lines |
| **Bill Lines** | 40-105 | 1-3 lines per bill |

### Running Seeders

```bash
# Run all seeders
php artisan db:seed

# Run specific seeder
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=BusinessSeeder
php artisan db:seed --class=CustomerSeeder

# Migrate and seed in one command
php artisan migrate:fresh --seed
```

### Demo User Credentials

After seeding, you can login with any of these accounts:

```
Email: john@example.com
Password: password
Business: Tech Solutions Inc. (Owner)

Email: sarah@example.com
Password: password
Business: Creative Design Studio (Owner)

Email: michael@example.com
Password: password
Business: Global Consulting Group (Owner)

Email: emily@example.com
Password: password
Business: Premium Services LLC (Owner)

Email: david@example.com
Password: password
Business: Modern Marketing Agency (Owner)
```

**Note:** Some users are also members of other businesses with different roles.

---

## Seeder Data Details

### Users (5)
- John Smith (john@example.com)
- Sarah Johnson (sarah@example.com)
- Michael Brown (michael@example.com)
- Emily Davis (emily@example.com)
- David Wilson (david@example.com)

### Businesses (5)
1. **Tech Solutions Inc.** (Owner: John)
   - Members: John (admin), Sarah (member), Michael (member)
2. **Creative Design Studio** (Owner: Sarah)
   - Members: Sarah (admin), John (member)
3. **Global Consulting Group** (Owner: Michael)
4. **Premium Services LLC** (Owner: Emily)
5. **Modern Marketing Agency** (Owner: David)

### Customers (Examples)
- Acme Corporation
- Global Enterprises Ltd
- Summit Technologies
- Horizon Marketing Group
- Apex Solutions Inc
- Sterling & Associates
- Quantum Dynamics
- Pacific Ventures

### Vendors (Examples)
- Office Supply Co
- Tech Equipment Partners
- Cloud Services Inc
- Professional Consultants LLC
- Marketing Media Group
- Software Licensing Corp
- Telecom Solutions
- Facilities Management Services

### Invoice Services (Examples)
- Web Development Services ($150/hr)
- Consulting Hours ($200/hr)
- Design Services ($125/hr)
- Project Management ($180/hr)
- Technical Support ($95/hr)
- Marketing Strategy ($175/hr)
- Content Creation ($100/hr)
- SEO Optimization ($135/hr)

### Bill Expenses (Examples)
- Office Supplies ($45.99)
- Cloud Hosting Services ($299.00)
- Software License ($499.00)
- Professional Services ($850.00)
- Marketing Services ($1,200.00)
- Office Equipment ($350.00)

### Invoice Status Distribution
- **60%** Paid
- **20%** Sent
- **15%** Draft
- **5%** Void

### Bill Status Distribution
- **50%** Paid
- **25%** Approved
- **15%** Awaiting Approval
- **10%** Draft

---

## Factory Classes for Testing

All models have factories for easy test data generation:

```php
use App\Models\User;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Invoice;

// Create a user
$user = User::factory()->create();

// Create a business with owner
$business = Business::factory()->create([
    'owner_id' => $user->id
]);

// Create a customer
$customer = Customer::factory()->create([
    'business_id' => $business->id
]);

// Create an invoice with status
$invoice = Invoice::factory()
    ->paid()
    ->create([
        'business_id' => $business->id,
        'customer_id' => $customer->id
    ]);

// Create 10 draft bills
Bill::factory()
    ->draft()
    ->count(10)
    ->create();
```

### Available Factory States

**InvoiceFactory:**
- `->paid()` - Set status to Paid
- `->draft()` - Set status to Draft

**BillFactory:**
- `->paid()` - Set status to Paid
- `->approved()` - Set status to Approved
- `->draft()` - Set status to Draft

**UserFactory:**
- `->unverified()` - Set email_verified_at to null

---

## Testing the Seeded Data

### API Login Test
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password"
  }'
```

Expected response:
```json
{
  "user": {
    "id": 1,
    "name": "John Smith",
    "email": "john@example.com"
  },
  "token": "1|xxxxx...",
  "businesses": [
    {
      "id": 1,
      "name": "Tech Solutions Inc.",
      "role": "admin",
      "is_owner": true
    },
    {
      "id": 2,
      "name": "Creative Design Studio",
      "role": "member",
      "is_owner": false
    }
  ]
}
```

### Select Active Business
```bash
curl -X POST http://localhost:8000/api/businesses/1/select \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### Get Invoices
```bash
curl -X GET http://localhost:8000/api/invoices \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "X-Business-Id: 1"
```

---

## Chart of Accounts Default Structure

Each business automatically gets 23 default accounts:

### Assets (5 accounts)
- 1000: Cash
- 1010: Bank Account
- 1200: Accounts Receivable
- 1500: Inventory
- 1700: Equipment

### Liabilities (3 accounts)
- 2000: Accounts Payable
- 2100: Credit Card
- 2500: Loans Payable

### Equity (2 accounts)
- 3000: Owner's Equity
- 3200: Retained Earnings

### Revenue (3 accounts)
- 4000: Sales Revenue
- 4100: Service Revenue
- 4900: Other Income

### Expenses (10 accounts)
- 5000: Cost of Goods Sold
- 6000: Salaries and Wages
- 6010: Office Expenses
- 6020: Rent Expense
- 6030: Utilities Expense
- 6040: Insurance Expense
- 6050: Marketing and Advertising
- 6060: Travel Expense
- 6070: Depreciation Expense
- 6900: Miscellaneous Expense

All default accounts are marked with `is_system_account = true` to protect them from deletion.

---

## Troubleshooting

### Foreign Key Constraint Errors

If you get foreign key errors:

```bash
# Make sure to run migrations in order (they are numbered correctly)
php artisan migrate:fresh

# If issues persist, check database engine
# Ensure you're using InnoDB (not MyISAM) for foreign keys
```

### Seeder Errors

If seeding fails:

```bash
# Run seeders one by one to identify the issue
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=BusinessSeeder
# ... etc

# Check for:
# - Missing foreign key records
# - Unique constraint violations
# - Data validation failures
```

### Reset Everything

```bash
# Nuclear option - completely reset and reseed
php artisan migrate:fresh --seed

# This will:
# 1. Drop all tables
# 2. Run all migrations
# 3. Run all seeders
```

---

## Production Considerations

### Before Production Deployment

1. **Remove Demo Seeders**
   - Comment out seeders in `DatabaseSeeder.php`
   - Or create a separate `ProductionSeeder.php`

2. **Keep Chart of Accounts Seeder**
   - The `ChartOfAccountSeeder` is required
   - It runs automatically when a business is created
   - Do NOT remove this functionality

3. **Secure Default Passwords**
   - Demo users all have password: `password`
   - Never use these in production!

4. **Database Backups**
   - Set up automated backups before running migrations
   - Test rollback procedures

5. **Migration Testing**
   - Test migrations in staging environment first
   - Verify all foreign keys work correctly
   - Check data integrity

---

## Summary

✅ **Migrations:** 15 files in correct dependency order
✅ **Seeders:** 6 seeders with realistic data
✅ **Factories:** 6 factories for testing
✅ **Demo Data:** 5 users, 5 businesses, ~100+ records total
✅ **Chart of Accounts:** Auto-seeded (23 accounts per business)

**Ready to use:**
```bash
php artisan migrate:fresh --seed
php artisan serve
```

Then login with `john@example.com` / `password` and start testing!
