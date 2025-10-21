# Architecture Documentation - Accounting System

## Overview

This project implements a clean, maintainable architecture using the **Service-Repository Pattern** to separate concerns and improve testability.

## Architecture Layers

```
┌─────────────────────────────────────┐
│          Controllers                │  ← HTTP Layer (Routes/Validation)
├─────────────────────────────────────┤
│           Services                  │  ← Business Logic Layer
├─────────────────────────────────────┤
│         Repositories                │  ← Data Access Layer
├─────────────────────────────────────┤
│            Models                   │  ← Eloquent ORM
├─────────────────────────────────────┤
│           Database                  │  ← MySQL
└─────────────────────────────────────┘
```

## Layer Responsibilities

### 1. Controllers (`app/Http/Controllers/Api/`)

**Responsibility:** Handle HTTP requests and responses

- Validate incoming requests (via Form Requests)
- Call appropriate Service methods
- Return formatted responses (via API Resources)
- Should be **thin** - no business logic

**Example:**
```php
public function store(StoreInvoiceRequest $request, InvoiceService $invoiceService)
{
    $invoice = $invoiceService->createInvoice(
        $request->validated(),
        $request->input('lines'),
        $request->current_business_id
    );

    return new InvoiceResource($invoice);
}
```

### 2. Services (`app/Services/`)

**Responsibility:** Implement business logic

- Coordinate between multiple repositories
- Enforce business rules
- Handle complex operations
- Throw exceptions for business rule violations
- Should **not** directly interact with database (use Repositories)

**Example:**
```php
public function createInvoice(array $data, array $lines, int $businessId): Invoice
{
    $data['business_id'] = $businessId;
    $data['status'] = $data['status'] ?? InvoiceStatus::Draft->value;

    return $this->invoiceRepository->create($data, $lines);
}
```

### 3. Repositories (`app/Repositories/`)

**Responsibility:** Abstract data access

- Perform database queries
- CRUD operations
- Complex query building
- Should **not** contain business logic
- Implements Repository Interface (contract)

**Example:**
```php
public function getAllForBusiness(int $businessId, ?string $status = null): Collection
{
    $query = Invoice::where('business_id', $businessId)
        ->with(['customer', 'lines']);

    if ($status) {
        $query->where('status', $status);
    }

    return $query->get();
}
```

### 4. Repository Interfaces (`app/Repositories/Contracts/`)

**Responsibility:** Define contracts for repositories

- Define method signatures
- Enable dependency injection
- Allow for easy testing (mocking)
- Enforce consistency

**Example:**
```php
interface InvoiceRepositoryInterface
{
    public function getAllForBusiness(int $businessId, ?string $status = null): Collection;
    public function findById(int $id, int $businessId): ?Invoice;
    public function create(array $data, array $lines): Invoice;
    // ...
}
```

## Service-Repository Pattern Benefits

### 1. **Separation of Concerns**
- Business logic (Services) separated from data access (Repositories)
- Each layer has a single responsibility

### 2. **Testability**
- Easy to mock repositories in service tests
- Easy to mock services in controller tests
- Can test business logic without touching database

### 3. **Maintainability**
- Changes to data access don't affect business logic
- Easy to locate and fix bugs
- Clear code organization

### 4. **Flexibility**
- Can swap database implementations
- Can add caching layer in repositories
- Can change ORM without affecting services

### 5. **Reusability**
- Services can be reused across controllers
- Repositories can be reused across services

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php (Base)
│   │   └── Api/
│   │       ├── AuthController.php
│   │       ├── BusinessController.php
│   │       ├── CustomerController.php
│   │       ├── VendorController.php
│   │       ├── InvoiceController.php
│   │       ├── BillController.php
│   │       ├── ChartOfAccountController.php
│   │       ├── ReportController.php
│   │       └── UploadController.php
│   ├── Middleware/
│   │   └── EnsureUserIsMemberOfBusiness.php
│   ├── Requests/ (Form Requests for Validation)
│   └── Resources/ (API Resources for Response Formatting)
├── Services/
│   ├── BusinessService.php
│   ├── CustomerService.php
│   ├── VendorService.php
│   ├── InvoiceService.php
│   ├── BillService.php
│   ├── ChartOfAccountService.php
│   ├── ChartOfAccountSeeder.php
│   ├── JournalService.php
│   └── ReportService.php
├── Repositories/
│   ├── Contracts/ (Interfaces)
│   │   ├── BusinessRepositoryInterface.php
│   │   ├── CustomerRepositoryInterface.php
│   │   ├── VendorRepositoryInterface.php
│   │   ├── InvoiceRepositoryInterface.php
│   │   ├── BillRepositoryInterface.php
│   │   ├── ChartOfAccountRepositoryInterface.php
│   │   └── JournalEntryRepositoryInterface.php
│   └── Implementations/
│       ├── BusinessRepository.php
│       ├── CustomerRepository.php
│       ├── VendorRepository.php
│       ├── InvoiceRepository.php
│       ├── BillRepository.php
│       ├── ChartOfAccountRepository.php
│       └── JournalEntryRepository.php
├── Models/
│   ├── User.php
│   ├── Business.php
│   ├── Customer.php
│   ├── Vendor.php
│   ├── Invoice.php
│   ├── InvoiceLine.php
│   ├── Bill.php
│   ├── BillLine.php
│   ├── ChartOfAccount.php
│   ├── JournalEntry.php
│   ├── JournalEntryLine.php
│   └── Upload.php
├── Enums/
│   ├── AccountType.php
│   ├── EntryType.php
│   ├── InvoiceStatus.php
│   ├── BillStatus.php
│   └── UploadStatus.php
├── Observers/
│   ├── InvoiceObserver.php
│   └── BillObserver.php
├── Jobs/
│   └── ProcessBillUploadJob.php
└── Providers/
    └── RepositoryServiceProvider.php
```

## Dependency Injection

### How it Works

1. **Interface Binding** - Define in `RepositoryServiceProvider`:
```php
$this->app->bind(InvoiceRepositoryInterface::class, InvoiceRepository::class);
```

2. **Constructor Injection** - Services receive repositories:
```php
class InvoiceService
{
    public function __construct(
        private InvoiceRepositoryInterface $invoiceRepository
    ) {}
}
```

3. **Automatic Resolution** - Laravel container automatically injects:
```php
// Laravel automatically injects InvoiceService with InvoiceRepository
public function store(StoreInvoiceRequest $request, InvoiceService $invoiceService)
{
    // $invoiceService already has InvoiceRepository injected
}
```

## Key Design Decisions

### 1. Interface-Based Design
All repositories implement interfaces to allow for:
- Easy testing with mocks
- Potential future implementations (e.g., caching layer)
- Dependency inversion principle

### 2. Service Layer for Business Logic
Services contain:
- Multi-step operations
- Business rule validation
- Coordination between repositories
- Transaction management

### 3. Repository for Data Access
Repositories handle:
- Database queries
- Eloquent relationships
- Query optimization
- Data persistence

### 4. Observers for Side Effects
Observers automatically create journal entries when:
- Invoice status changes (Sent → journal entry)
- Invoice marked as paid (another journal entry)
- Bill approved (journal entry)
- Bill paid (journal entry)

## Data Flow Examples

### Example 1: Creating an Invoice

```
Client Request
    ↓
Controller (InvoiceController@store)
    ↓ validates request
    ↓ calls service
InvoiceService::createInvoice()
    ↓ adds business_id
    ↓ sets default status
    ↓ calls repository
InvoiceRepository::create()
    ↓ starts DB transaction
    ↓ creates invoice record
    ↓ creates invoice line records
    ↓ recalculates totals
    ↓ commits transaction
    ↓ returns Invoice model
    ↓
InvoiceService (returns to controller)
    ↓
Controller (formats with InvoiceResource)
    ↓
JSON Response to Client
```

### Example 2: Updating Invoice Status (with Observer)

```
Client Request (status: "Sent")
    ↓
Controller (InvoiceController@update)
    ↓
InvoiceService::updateInvoice()
    ↓
InvoiceRepository::update()
    ↓ updates status
    ↓ fires "updated" event
    ↓
InvoiceObserver::updated()
    ↓ detects status changed to "Sent"
    ↓ calls JournalService
    ↓
JournalService::createEntry()
    ↓
JournalEntryRepository::create()
    ↓ creates journal entry
    ↓ validates debits = credits
    ↓ creates journal lines
    ↓ returns entry
    ↓
Observer completes
    ↓
Repository returns updated invoice
    ↓
Service returns to controller
    ↓
Controller formats response
    ↓
JSON Response with journal entries included
```

## Testing Strategy

### Unit Tests

**Services:**
```php
// Mock repository
$mockRepo = Mockery::mock(InvoiceRepositoryInterface::class);
$mockRepo->shouldReceive('create')->once()->andReturn($invoice);

// Test service with mocked dependency
$service = new InvoiceService($mockRepo);
$result = $service->createInvoice([...]);
```

**Repositories:**
```php
// Test against real database (in-memory SQLite)
$repo = new InvoiceRepository();
$invoice = $repo->create([...], [...]);
$this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
```

### Integration Tests

**Controllers:**
```php
// Test full request/response cycle
$response = $this->postJson('/api/invoices', [...]);
$response->assertStatus(201);
$response->assertJsonStructure([...]);
```

## Best Practices

### Do's ✅

1. **Always inject dependencies via constructor**
2. **Keep controllers thin** - delegate to services
3. **Keep services focused** - single responsibility
4. **Type-hint everything** - use PHP 8+ types
5. **Return typed values** - Collection, Model, array, etc.
6. **Use transactions for multi-step operations**
7. **Validate in Form Requests**, not in controllers
8. **Format responses with API Resources**

### Don'ts ❌

1. **Don't put business logic in controllers**
2. **Don't access database directly from services**
3. **Don't bypass repositories**
4. **Don't mix data access and business logic**
5. **Don't create dependencies on concrete classes**
6. **Don't return raw database results** - always use models
7. **Don't skip interface contracts**

## Performance Considerations

### Eager Loading
Repositories use eager loading to prevent N+1 queries:
```php
return Invoice::where('business_id', $businessId)
    ->with(['customer', 'lines']) // Eager load
    ->get();
```

### Transactions
Complex operations wrapped in transactions:
```php
return DB::transaction(function () use ($data, $lines) {
    $invoice = Invoice::create($data);
    foreach ($lines as $line) {
        $invoice->lines()->create($line);
    }
    return $invoice;
});
```

### Caching (Future)
Can add caching layer in repositories without changing services:
```php
public function findById(int $id): ?Business
{
    return Cache::remember("business.{$id}", 3600, function () use ($id) {
        return Business::find($id);
    });
}
```

## Extending the System

### Adding a New Entity

1. **Create Migration**
2. **Create Model** with relationships
3. **Create Enum** (if needed for statuses/types)
4. **Create Repository Interface** in `Contracts/`
5. **Create Repository Implementation**
6. **Create Service Class**
7. **Bind Interface in RepositoryServiceProvider**
8. **Create Controller** using service
9. **Create Form Requests** for validation
10. **Create API Resources** for responses
11. **Add Routes**

### Example: Adding "Products" Module

```php
// 1. Repository Interface
interface ProductRepositoryInterface {
    public function getAllForBusiness(int $businessId): Collection;
    public function create(array $data): Product;
}

// 2. Repository Implementation
class ProductRepository implements ProductRepositoryInterface {
    public function getAllForBusiness(int $businessId): Collection {
        return Product::where('business_id', $businessId)->get();
    }
}

// 3. Service
class ProductService {
    public function __construct(
        private ProductRepositoryInterface $productRepository
    ) {}
}

// 4. Bind in Provider
$this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);

// 5. Controller
class ProductController extends Controller {
    public function __construct(
        private ProductService $productService
    ) {}
}
```

## Conclusion

The Service-Repository pattern provides a clean, maintainable architecture that:
- Separates concerns clearly
- Enables easy testing
- Supports future growth
- Follows SOLID principles
- Makes code easier to understand and modify

This architecture ensures the accounting system can scale and evolve while maintaining code quality and developer productivity.

---

**For More Information:**
- [README.md](README.md) - Project overview
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md) - API endpoints
- [POSTMAN_GUIDE.md](POSTMAN_GUIDE.md) - Testing guide
