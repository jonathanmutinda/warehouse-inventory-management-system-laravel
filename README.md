# Warehouse Management and Inventory Management System

A comprehensive web-based Warehouse and Inventory Management System developed using **Laravel 12**, PHP, MySQL and Bootstrap 5. The system provides centralized management of products, suppliers, warehouses, inventory transactions, purchase orders, stock transfers, reports and user permissions.

The project demonstrates a structured Laravel application architecture using database migrations, Eloquent ORM, service classes, form requests, middleware, role-based access control and automated testing.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Project Objectives](#2-project-objectives)
3. [System Features](#3-system-features)
4. [Technology Stack](#4-technology-stack)
5. [System Implementation Process](#5-system-implementation-process)
6. [System Architecture](#6-system-architecture)
7. [Database Design](#7-database-design)
8. [Inventory Management Workflows](#8-inventory-management-workflows)
9. [Security and Authorization](#9-security-and-authorization)
10. [Installation and Configuration](#10-installation-and-configuration)
11. [Testing](#11-testing)
12. [Project Structure](#12-project-structure)
13. [Demonstration Login](#13-demonstration-login)
14. [Future Improvements](#14-future-improvements)
15. [Contact Information](#15-contact-information)

---

# 1. Project Overview

The Warehouse Management and Inventory Management System is designed to simplify and automate warehouse operations.

Traditional inventory management processes can involve manual stock records, fragmented supplier information, inaccurate stock balances and difficulties tracking goods moving between warehouses.

This system addresses these challenges through a centralized application that allows authorized users to manage inventory, monitor warehouse stock levels, process stock transactions, manage purchase orders and generate reports.

The application maintains both current warehouse stock balances and a historical stock movement ledger, providing traceability for inventory changes.

The system was implemented using Laravel's MVC architecture and a service-oriented approach to separate presentation, validation, business logic and data management.

# 2. Project Objectives

The main objectives of the project are:

- To develop a centralized warehouse management application.
- To automate inventory receiving, issuing and transfer operations.
- To maintain accurate stock balances for individual warehouses.
- To manage products, categories, units and suppliers.
- To manage purchase orders and supplier deliveries.
- To implement role-based access control.
- To maintain historical records of stock movements.
- To provide inventory reports and dashboard summaries.
- To implement audit logging for accountability.
- To improve the reliability and efficiency of warehouse operations.

# 3. System Features

| Module | Main functionality |
|---|---|
| Authentication | Secure login and logout |
| User Management | User accounts and role assignments |
| Role Management | Roles and permissions |
| Product Management | Product registration and management |
| Category Management | Product categorization |
| Unit Management | Product measurement units |
| Supplier Management | Supplier records |
| Warehouse Management | Multiple warehouse management |
| Warehouse Stock | Stock balances by product and warehouse |
| Stock Adjustment | Opening balances and stock corrections |
| Stock In | Recording incoming inventory |
| Stock Out | Recording outgoing inventory |
| Stock Transfer | Moving inventory between warehouses |
| Purchase Orders | Creating, approving, cancelling and receiving orders |
| Stock Movement Ledger | Historical inventory movement records |
| Reports | Inventory, low-stock, purchase-order and movement reports |
| CSV Exports | Exporting supported reports |
| Dashboard | Inventory and operational summaries |
| Audit Logs | Recording important system activities |

# 4. Technology Stack

| Component | Technology |
|---|---|
| Backend | PHP 8.2+ |
| Framework | Laravel 12 |
| Database | MySQL |
| Frontend | HTML5, CSS3, JavaScript |
| UI Framework | Bootstrap 5 |
| Asset Management | Vite |
| Database Access | Laravel Eloquent ORM |
| Authentication | Laravel session-based authentication |
| Authorization | Custom RBAC, middleware and Laravel Gates |
| Testing | PHPUnit and Laravel feature tests |
| Version Control | Git and GitHub |
| Development Environment | XAMPP |

# 5. System Implementation Process

The system was developed through a structured implementation process. Each stage builds on the previous stage to produce an integrated warehouse management application.

## 5.1 Step-by-step implementation flowchart

```mermaid
flowchart TD
    A([Project Requirements and Analysis])
    B[Identify System Modules and Business Requirements]
    C[Design Database Structure]
    D[Create Laravel Database Migrations]
    E[Develop Eloquent Models and Relationships]
    F[Implement Authentication and RBAC]
    G[Create Form Requests and Validation Rules]
    H[Develop Business Logic Using Service Classes]
    I[Implement Controllers and Application Routes]
    J[Develop User Interfaces Using Blade and Bootstrap]
    K[Implement Inventory and Purchase Order Workflows]
    L[Develop Dashboard, Reports and CSV Exports]
    M[Implement Audit Logging]
    N[Perform Automated Feature Testing]
    O[Build Assets and Verify Application]
    P([Completed Warehouse Management System])

    A --> B --> C --> D --> E
    E --> F --> G --> H
    H --> I --> J --> K
    K --> L --> M --> N
    N --> O --> P
```

## 5.2 Explanation of the implementation stages

### Stage 1: Requirements analysis

The project requirements were analyzed to identify the main warehouse operations and the users who would interact with the system.

The main functional areas identified included product management, warehouse management, stock control, purchasing, reporting and access control.

### Stage 2: Database design

The database was designed to organize the information into related entities.

The design separates master records, transactional documents, inventory balances and historical stock movements.

Primary keys, foreign keys, indexes, unique constraints and deletion rules were incorporated into the database structure.

### Stage 3: Database migration development

Laravel migrations were used to create and maintain the database schema.

The migrations were arranged according to table dependencies to ensure that referenced tables were available before foreign keys were created.

The main application migration sequence includes:

1. Roles
2. Permissions
3. User-role relationships
4. Role-permission relationships
5. Categories
6. Units
7. Suppliers
8. Products
9. Warehouses
10. Warehouse stocks
11. Stock movements
12. Purchase orders
13. Purchase order items
14. Stock-in documents
15. Stock-in items
16. Stock-out documents
17. Stock-out items
18. Stock transfers
19. Stock-transfer items
20. Audit logs

The Laravel users table is also part of the database and provides authentication functionality.

### Stage 4: Model development

Eloquent models were created to represent the database entities.

Model relationships allow the application to retrieve related information, such as:

- Products belonging to categories.
- Products associated with measurement units.
- Warehouse stock belonging to products and warehouses.
- Purchase orders belonging to suppliers.
- Purchase order items belonging to purchase orders.
- Stock documents containing multiple item records.
- Users associated with roles and permissions.

### Stage 5: Authentication and authorization

Session-based authentication was implemented to protect the application.

A role-based access control mechanism was developed to manage user roles and permissions.

Middleware and Laravel Gates are used to protect routes and restrict actions according to assigned permissions.

### Stage 6: Validation and business logic

Form Request classes were used to validate incoming application data.

Business operations were separated into service classes to avoid placing complex inventory logic directly inside controllers.

The service layer handles important operations such as stock adjustments, purchase order processing, inventory reporting and audit logging.

### Stage 7: Controller and route implementation

Controllers coordinate application requests, validation, business services and responses.

Application routes connect user actions to the appropriate controllers and apply authentication and authorization protection.

### Stage 8: Frontend development

The user interface was developed using Blade templates, Bootstrap 5, HTML, CSS and JavaScript.

The interface provides forms, tables, dashboard summaries, reports and management screens for the different modules.

Vite is used to manage and build frontend assets.

### Stage 9: Inventory workflow implementation

Inventory workflows were implemented to manage stock receiving, stock issuing, adjustments and warehouse transfers.

Stock mutations are processed through services and database transactions to maintain consistency between current balances and movement history.

### Stage 10: Reporting and dashboard development

Reporting functionality was developed to provide information about stock balances, inventory movements, low-stock products and purchase orders.

CSV export functionality allows supported reports to be downloaded for further analysis.

### Stage 11: Audit logging

Audit logging was implemented to record important application activities.

The audit records include information about the event, module, responsible user and relevant record being audited.

Sensitive values are sanitized before being recorded.

### Stage 12: Testing and verification

Automated feature tests were implemented to verify authentication, authorization, CRUD operations, inventory rules, purchase order workflows, reporting and audit logging.

The frontend asset build was also included in the verification process.

# 6. System Architecture

The application follows Laravel's MVC architecture, supported by dedicated service classes and Form Request validation.

## 6.1 Application architecture diagram

```mermaid
flowchart TB
    U[System User]
    UI[Browser / Blade User Interface]
    R[Laravel Routes]
    AUTH[Authentication and RBAC Middleware]
    C[Controllers]
    V[Form Requests and Validation]
    S[Application Service Layer]
    M[Eloquent Models]
    DB[(MySQL Database)]
    LOG[Audit Logging Service]

    U --> UI
    UI --> R
    R --> AUTH
    AUTH --> C
    C --> V
    V --> S
    S --> M
    M --> DB
    S --> LOG
    LOG --> DB
    C --> UI
```

## 6.2 Architecture components

| Component | Responsibility |
|---|---|
| Routes | Receive and direct application requests |
| Middleware | Authenticate users and check permissions |
| Controllers | Coordinate application operations |
| Form Requests | Validate incoming data |
| Services | Implement business rules and workflows |
| Eloquent Models | Represent database entities and relationships |
| MySQL | Persist application data |
| Blade Views | Present information to users |
| Audit Service | Record important application activities |

## 6.3 Inventory transaction architecture

A central design principle is separating current stock balances from historical inventory movements.

```mermaid
flowchart TD
    A[User Initiates Inventory Operation]
    B[Controller Receives Request]
    C[Form Request Validates Data]
    D[Inventory Service Executes Operation]
    E[Begin Database Transaction]
    F[Update Warehouse Stock]
    G[Create Stock Movement Record]
    H{All Operations Successful?}
    I[Commit Transaction]
    J[Rollback Transaction]
    K[Return Result to User]

    A --> B --> C --> D --> E --> F --> G --> H
    H -->|Yes| I --> K
    H -->|No| J --> K
```

This approach helps ensure that stock balances and stock movement records remain consistent.

# 7. Database Design

The database design is based on the implemented Laravel migration structure.

The database uses MySQL for local development and SQLite in-memory for automated testing.

## 7.1 Logical database design

The logical database design describes the entities, their attributes and their relationships independently of the physical database implementation.

### Main logical entities

| Entity | Description |
|---|---|
| User | Stores system user information |
| Role | Defines application user roles |
| Permission | Defines authorized system actions |
| Category | Classifies products |
| Unit | Defines product measurement units |
| Product | Stores product information |
| Supplier | Stores supplier information |
| Warehouse | Stores warehouse information |
| Warehouse Stock | Stores current stock balances |
| Stock Movement | Records historical inventory movements |
| Purchase Order | Stores supplier purchase orders |
| Purchase Order Item | Stores products ordered |
| Stock In | Represents incoming stock documents |
| Stock In Item | Represents received product lines |
| Stock Out | Represents outgoing stock documents |
| Stock Out Item | Represents issued product lines |
| Stock Transfer | Represents warehouse-to-warehouse transfers |
| Stock Transfer Item | Represents transferred product lines |
| Audit Log | Stores system activity records |

The `role_user` and `role_permission` entities implement the many-to-many relationships between users and roles, and roles and permissions.

## 7.2 Logical Entity Relationship Diagram

The following ERD illustrates the logical relationships between the main database entities.

```mermaid
erDiagram
    USERS ||--o{ ROLE_USER : assigned
    ROLES ||--o{ ROLE_USER : contains
    ROLES ||--o{ ROLE_PERMISSION : grants
    PERMISSIONS ||--o{ ROLE_PERMISSION : assigned

    CATEGORIES ||--o{ PRODUCTS : classifies
    UNITS ||--o{ PRODUCTS : measures

    SUPPLIERS ||--o{ PURCHASE_ORDERS : supplies
    WAREHOUSES ||--o{ PURCHASE_ORDERS : receives
    PURCHASE_ORDERS ||--o{ PURCHASE_ORDER_ITEMS : contains
    PRODUCTS ||--o{ PURCHASE_ORDER_ITEMS : ordered

    WAREHOUSES ||--o{ WAREHOUSE_STOCKS : stores
    PRODUCTS ||--o{ WAREHOUSE_STOCKS : stocked

    WAREHOUSES ||--o{ STOCK_MOVEMENTS : records
    PRODUCTS ||--o{ STOCK_MOVEMENTS : moves

    WAREHOUSES ||--o{ STOCK_INS : receives
    STOCK_INS ||--o{ STOCK_IN_ITEMS : contains
    PRODUCTS ||--o{ STOCK_IN_ITEMS : received

    WAREHOUSES ||--o{ STOCK_OUTS : issues
    STOCK_OUTS ||--o{ STOCK_OUT_ITEMS : contains
    PRODUCTS ||--o{ STOCK_OUT_ITEMS : issued

    WAREHOUSES ||--o{ STOCK_TRANSFERS : source
    WAREHOUSES ||--o{ STOCK_TRANSFERS : destination
    STOCK_TRANSFERS ||--o{ STOCK_TRANSFER_ITEMS : contains
    PRODUCTS ||--o{ STOCK_TRANSFER_ITEMS : transferred

    USERS ||--o{ AUDIT_LOGS : performs
```

**Relationship interpretation:**

- One category can contain many products.
- One unit can be associated with many products.
- One supplier can have many purchase orders.
- One purchase order can contain many purchase order items.
- One warehouse can store many products.
- One product can be stocked in multiple warehouses.
- One stock document can contain multiple item records.
- One user can be associated with multiple roles.
- One role can have multiple permissions.
- One user can generate multiple audit records.

The stock movement reference and audit record reference are polymorphic associations. They are application-level relationships rather than ordinary foreign-key relationships.

## 7.3 Physical database design

The physical design describes how the logical entities are implemented using MySQL tables, data types, primary keys, foreign keys and constraints.

### Database implementation characteristics

| Property | Description |
|---|---|
| Database | MySQL |
| Primary key | BIGINT UNSIGNED |
| Primary key generation | AUTO_INCREMENT |
| Foreign key | BIGINT UNSIGNED |
| Text fields | VARCHAR and TEXT |
| Monetary fields | DECIMAL |
| Quantity fields | DECIMAL |
| Date fields | DATE |
| Date and time fields | TIMESTAMP |
| Boolean fields | BOOLEAN |
| Structured fields | JSON |
| Table naming | Plural snake_case |

### Physical database table catalogue

The following catalogue summarizes the core application tables and their important physical columns.

| Table | Primary key | Important foreign keys and columns |
|---|---|---|
| users | id | name, email, password |
| roles | id | name, slug, description, is_active |
| permissions | id | name, slug, module, is_active |
| role_user | id | user_id, role_id |
| role_permission | id | role_id, permission_id |
| categories | id | name, slug, description, is_active |
| units | id | name, short_name, description |
| suppliers | id | name, email, phone, address, opening_balance, current_balance |
| products | id | category_id, unit_id, sku, barcode, purchase_price, selling_price, reorder_level |
| warehouses | id | code, name, contact_person, phone, address |
| warehouse_stocks | id | warehouse_id, product_id, quantity, reserved_quantity |
| stock_movements | id | warehouse_id, product_id, created_by, movement_type, quantity, balance_after |
| purchase_orders | id | supplier_id, warehouse_id, created_by, approved_by, received_by, status, total_amount |
| purchase_order_items | id | purchase_order_id, product_id, quantity, received_quantity, unit_cost, line_total |
| stock_ins | id | warehouse_id, created_by, document_no, stock_date |
| stock_in_items | id | stock_in_id, product_id, quantity |
| stock_outs | id | warehouse_id, created_by, document_no, stock_date |
| stock_out_items | id | stock_out_id, product_id, quantity |
| stock_transfers | id | from_warehouse_id, to_warehouse_id, created_by, document_no |
| stock_transfer_items | id | stock_transfer_id, product_id, quantity |
| audit_logs | id | user_id, event, module, auditable_type, auditable_id, metadata |

### Important physical data types

| Column | MySQL data type | Purpose |
|---|---|---|
| id | BIGINT UNSIGNED | Primary key |
| user_id | BIGINT UNSIGNED | User reference |
| product_id | BIGINT UNSIGNED | Product reference |
| warehouse_id | BIGINT UNSIGNED | Warehouse reference |
| quantity | DECIMAL(15,4) | Inventory quantity |
| purchase_price | DECIMAL(15,2) | Product purchase price |
| selling_price | DECIMAL(15,2) | Product selling price |
| email | VARCHAR | User email address |
| description | TEXT | Long-form description |
| stock_date | DATE | Inventory transaction date |
| created_at | TIMESTAMP | Record creation time |
| updated_at | TIMESTAMP | Record modification time |
| deleted_at | TIMESTAMP | Soft-delete timestamp |
| old_values | JSON | Previous audited values |
| new_values | JSON | Updated audited values |
| metadata | JSON | Additional audit information |

The exact length and nullability of individual columns are defined by the corresponding Laravel migrations.

### Physical primary key and foreign key relationships

| Parent table | Child table | Foreign key |
|---|---|---|
| users | role_user | user_id |
| roles | role_user | role_id |
| roles | role_permission | role_id |
| permissions | role_permission | permission_id |
| categories | products | category_id |
| units | products | unit_id |
| suppliers | purchase_orders | supplier_id |
| warehouses | purchase_orders | warehouse_id |
| warehouses | warehouse_stocks | warehouse_id |
| products | warehouse_stocks | product_id |
| warehouses | stock_movements | warehouse_id |
| products | stock_movements | product_id |
| purchase_orders | purchase_order_items | purchase_order_id |
| products | purchase_order_items | product_id |
| warehouses | stock_ins | warehouse_id |
| stock_ins | stock_in_items | stock_in_id |
| products | stock_in_items | product_id |
| warehouses | stock_outs | warehouse_id |
| stock_outs | stock_out_items | stock_out_id |
| products | stock_out_items | product_id |
| warehouses | stock_transfers | from_warehouse_id, to_warehouse_id |
| stock_transfers | stock_transfer_items | stock_transfer_id |
| products | stock_transfer_items | product_id |
| users | audit_logs | user_id |

Additional user foreign keys exist on stock movements, purchase orders and stock documents.

### Physical ER diagram

```mermaid
erDiagram
    USERS {
        BIGINT id PK
        VARCHAR name
        VARCHAR email UK
        VARCHAR password
    }

    ROLES {
        BIGINT id PK
        VARCHAR name
        VARCHAR slug UK
    }

    PERMISSIONS {
        BIGINT id PK
        VARCHAR name
        VARCHAR slug UK
        VARCHAR module
    }

    ROLE_USER {
        BIGINT id PK
        BIGINT user_id FK
        BIGINT role_id FK
    }

    ROLE_PERMISSION {
        BIGINT id PK
        BIGINT role_id FK
        BIGINT permission_id FK
    }

    CATEGORIES {
        BIGINT id PK
        VARCHAR name
        VARCHAR slug
    }

    UNITS {
        BIGINT id PK
        VARCHAR name
        VARCHAR short_name
    }

    PRODUCTS {
        BIGINT id PK
        BIGINT category_id FK
        BIGINT unit_id FK
        VARCHAR sku UK
        DECIMAL purchase_price
        DECIMAL selling_price
        DECIMAL reorder_level
    }

    SUPPLIERS {
        BIGINT id PK
        VARCHAR name
        VARCHAR email
        VARCHAR phone
    }

    WAREHOUSES {
        BIGINT id PK
        VARCHAR code UK
        VARCHAR name
    }

    WAREHOUSE_STOCKS {
        BIGINT id PK
        BIGINT warehouse_id FK
        BIGINT product_id FK
        DECIMAL quantity
        DECIMAL reserved_quantity
    }

    STOCK_MOVEMENTS {
        BIGINT id PK
        BIGINT warehouse_id FK
        BIGINT product_id FK
        BIGINT created_by FK
        VARCHAR movement_type
        DECIMAL quantity
        DECIMAL balance_after
    }

    PURCHASE_ORDERS {
        BIGINT id PK
        BIGINT supplier_id FK
        BIGINT warehouse_id FK
        BIGINT created_by FK
        VARCHAR status
        DECIMAL total_amount
    }

    PURCHASE_ORDER_ITEMS {
        BIGINT id PK
        BIGINT purchase_order_id FK
        BIGINT product_id FK
        DECIMAL quantity
        DECIMAL unit_cost
    }

    STOCK_INS {
        BIGINT id PK
        BIGINT warehouse_id FK
        VARCHAR document_no UK
        DATE stock_date
    }

    STOCK_IN_ITEMS {
        BIGINT id PK
        BIGINT stock_in_id FK
        BIGINT product_id FK
        DECIMAL quantity
    }

    STOCK_OUTS {
        BIGINT id PK
        BIGINT warehouse_id FK
        VARCHAR document_no UK
        DATE stock_date
    }

    STOCK_OUT_ITEMS {
        BIGINT id PK
        BIGINT stock_out_id FK
        BIGINT product_id FK
        DECIMAL quantity
    }

    STOCK_TRANSFERS {
        BIGINT id PK
        BIGINT from_warehouse_id FK
        BIGINT to_warehouse_id FK
        VARCHAR document_no UK
        DATE transfer_date
    }

    STOCK_TRANSFER_ITEMS {
        BIGINT id PK
        BIGINT stock_transfer_id FK
        BIGINT product_id FK
        DECIMAL quantity
    }

    AUDIT_LOGS {
        BIGINT id PK
        BIGINT user_id FK
        VARCHAR event
        VARCHAR module
        VARCHAR auditable_type
        BIGINT auditable_id
    }

    USERS ||--o{ ROLE_USER : user_id
    ROLES ||--o{ ROLE_USER : role_id
    ROLES ||--o{ ROLE_PERMISSION : role_id
    PERMISSIONS ||--o{ ROLE_PERMISSION : permission_id

    CATEGORIES ||--o{ PRODUCTS : category_id
    UNITS ||--o{ PRODUCTS : unit_id

    SUPPLIERS ||--o{ PURCHASE_ORDERS : supplier_id
    WAREHOUSES ||--o{ PURCHASE_ORDERS : warehouse_id
    PURCHASE_ORDERS ||--o{ PURCHASE_ORDER_ITEMS : purchase_order_id
    PRODUCTS ||--o{ PURCHASE_ORDER_ITEMS : product_id

    WAREHOUSES ||--o{ WAREHOUSE_STOCKS : warehouse_id
    PRODUCTS ||--o{ WAREHOUSE_STOCKS : product_id

    WAREHOUSES ||--o{ STOCK_MOVEMENTS : warehouse_id
    PRODUCTS ||--o{ STOCK_MOVEMENTS : product_id

    WAREHOUSES ||--o{ STOCK_INS : warehouse_id
    STOCK_INS ||--o{ STOCK_IN_ITEMS : stock_in_id
    PRODUCTS ||--o{ STOCK_IN_ITEMS : product_id

    WAREHOUSES ||--o{ STOCK_OUTS : warehouse_id
    STOCK_OUTS ||--o{ STOCK_OUT_ITEMS : stock_out_id
    PRODUCTS ||--o{ STOCK_OUT_ITEMS : product_id

    WAREHOUSES ||--o{ STOCK_TRANSFERS : from_warehouse_id
    WAREHOUSES ||--o{ STOCK_TRANSFERS : to_warehouse_id
    STOCK_TRANSFERS ||--o{ STOCK_TRANSFER_ITEMS : stock_transfer_id
    PRODUCTS ||--o{ STOCK_TRANSFER_ITEMS : product_id

    USERS o|--o{ AUDIT_LOGS : user_id
```

### Database design principles

The database follows several important design principles:

**1. Separation of current stock and movement history**

The `products` table does not store current stock quantities.

The `warehouse_stocks` table stores the current balance for each product in each warehouse, while `stock_movements` stores the inventory history.

**2. Referential integrity**

Foreign keys protect relationships between related tables.

Restrictive deletion rules protect important historical references, while dependent item and pivot records can use cascade deletion.

**3. Many-to-many relationships**

The `role_user` and `role_permission` pivot tables implement many-to-many relationships.

**4. Soft deletion**

Soft deletes are used for selected master records and purchase order headers where historical references need to be preserved.

**5. Transaction integrity**

Stock changes are processed through database transactions to prevent incomplete inventory updates.

**6. Auditability**

The audit log records important events and supports tracking changes made by application users.

For the complete column-by-column migration specification, see the [Database Design Documentation](docs/database/database-design.md).

# 8. Inventory Management Workflows

## 8.1 Purchase order workflow

The purchase order module manages the process of ordering products from suppliers and receiving goods into a warehouse.

```mermaid
flowchart TD
    A([Create Purchase Order])
    B[Select Supplier and Warehouse]
    C[Add Products and Quantities]
    D[Save as Draft]
    E{Approve Order?}
    F[Approve Purchase Order]
    G[Receive Ordered Products]
    H[Update Warehouse Stock]
    I[Record Purchase Movement]
    J[Update Received Quantities and Status]
    K([Purchase Order Completed])
    X[Cancel Order]

    A --> B --> C --> D --> E
    E -->|No| X
    E -->|Yes| F --> G --> H --> I --> J --> K
```

Purchase orders support the following statuses:

- `draft`
- `approved`
- `partially_received`
- `received`
- `cancelled`

## 8.2 Stock-in workflow

Stock In records inventory entering a warehouse.

```mermaid
flowchart TD
    A([Start Stock In])
    B[Select Warehouse]
    C[Select Products]
    D[Enter Received Quantities]
    E[Validate Transaction]
    F[Update Warehouse Stock]
    G[Create Stock Movement]
    H([Stock In Completed])

    A --> B --> C --> D --> E --> F --> G --> H
```

## 8.3 Stock-out workflow

Stock Out records inventory leaving a warehouse.

```mermaid
flowchart TD
    A([Start Stock Out])
    B[Select Warehouse]
    C[Select Products]
    D[Enter Issue Quantities]
    E{Sufficient Available Stock?}
    F[Reject Transaction]
    G[Reduce Warehouse Stock]
    H[Create Stock Movement]
    I([Stock Out Completed])

    A --> B --> C --> D --> E
    E -->|No| F
    E -->|Yes| G --> H --> I
```

## 8.4 Stock transfer workflow

Stock transfers move inventory from one warehouse to another.

```mermaid
flowchart TD
    A([Start Transfer])
    B[Select Source Warehouse]
    C[Select Destination Warehouse]
    D[Select Products and Quantities]
    E{Sufficient Source Stock?}
    F[Reject Transfer]
    G[Reduce Source Warehouse Stock]
    H[Increase Destination Warehouse Stock]
    I[Record Transfer Out Movement]
    J[Record Transfer In Movement]
    K([Transfer Completed])

    A --> B --> C --> D --> E
    E -->|No| F
    E -->|Yes| G --> H --> I --> J --> K
```

## 8.5 Inventory calculation

The system calculates available stock using the current quantity and reserved quantity.

```text
Available Stock = Quantity - Reserved Quantity
```

Low-stock reporting compares available stock with the product's reorder level.

# 9. Security and Authorization

Security is implemented through authentication, role-based authorization and protected application routes.

The main security mechanisms include:

- Session-based authentication.
- Password hashing.
- Role-based access control.
- Permission-based route protection.
- Laravel Gates.
- Custom authorization middleware.
- Server-side validation using Form Requests.
- Database transactions for inventory operations.
- Audit logging.
- Sensitive-value sanitization.

The application separates authentication from authorization: authentication identifies the user, while authorization determines which operations the user can perform.

# 10. Installation and Configuration

## 10.1 System requirements

Before installing the application, ensure that the following are available:

- PHP 8.2 or higher.
- Composer.
- Node.js and npm.
- MySQL.
- XAMPP or another compatible PHP development environment.
- Git.

## 10.2 Clone the repository

```bash
git clone https://github.com/farhanrahmananik/warehouse-management-laravel.git
```

Navigate into the project:

```bash
cd warehouse-management-laravel
```

## 10.3 Install PHP dependencies

```bash
composer install
```

## 10.4 Install frontend dependencies

```bash
npm install
```

## 10.5 Configure environment variables

Create the environment configuration file:

```bash
cp .env.example .env
```

On Windows PowerShell, use:

```powershell
Copy-Item .env.example .env
```

Generate the Laravel application key:

```bash
php artisan key:generate
```

## 10.6 Configure the database

Create a MySQL database, for example:

```sql
CREATE DATABASE warehouse_management;
```

Update the `.env` file with your database credentials:

```env
APP_NAME="Warehouse Management System"
APP_ENV=local
APP_DEBUG=true

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=warehouse_management
DB_USERNAME=root
DB_PASSWORD=
```

Use the actual username and password configured in your MySQL installation.

## 10.7 Configure the initial administrator

The Super Admin seeder uses environment variables.

Add the appropriate values to your local `.env` file:

```env
SEED_SUPER_ADMIN_NAME="Your Administrator Name"
SEED_SUPER_ADMIN_EMAIL="your-admin-email@example.com"
SEED_SUPER_ADMIN_PASSWORD="Use-A-Strong-Password"
```

Keep these values private and do not commit your `.env` file.

## 10.8 Run database migrations and seeders

```bash
php artisan migrate --seed
```

This creates the database tables and runs the available seeders.

## 10.9 Build frontend assets

```bash
npm run build
```

## 10.10 Start the development server

```bash
php artisan serve
```

Open the application in your browser:

```text
http://127.0.0.1:8000
```

For local XAMPP installation, configure the web server to point to the Laravel project's `public` directory.

# 11. Testing

Automated tests are used to verify the application's core functionality and business rules.

Run the test suite:

```bash
php artisan test
```

Build the frontend assets:

```bash
npm run build
```

The original repository documents a baseline of **249 passing tests and 1,455 assertions**.

The automated test database uses SQLite in-memory, as configured in `phpunit.xml`, to avoid modifying the local MySQL development database during testing.

Testing areas include:

- Authentication.
- Authorization and permissions.
- Product and category management.
- Warehouse operations.
- Stock adjustments.
- Stock-in and stock-out operations.
- Stock transfers.
- Purchase order processing.
- Reports and CSV exports.
- Dashboard data.
- Audit logging.

# 12. Project Structure

The application follows a modular Laravel structure.

```text
warehouse-management-laravel/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   │
│   ├── Models/
│   │
│   ├── Services/
│   │
│   └── Providers/
│
├── bootstrap/
│
├── config/
│
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
│
├── docs/
│   └── database/
│       ├── database-design.md
│       └── erd.md
│
├── public/
│
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│
├── routes/
│
├── storage/
│
├── tests/
│
├── .env.example
├── artisan
├── composer.json
├── package.json
├── phpunit.xml
└── vite.config.js
```

### Main directories

| Directory | Purpose |
|---|---|
| app/Models | Eloquent database models |
| app/Http/Controllers | Application controllers |
| app/Http/Requests | Form validation classes |
| app/Http/Middleware | Authentication and permission middleware |
| app/Services | Business logic and application workflows |
| database/migrations | Database schema definitions |
| database/seeders | Initial database records |
| resources/views | Blade user interfaces |
| resources/css | Application stylesheets |
| resources/js | Frontend JavaScript |
| routes | Application route definitions |
| tests | Automated application tests |
| docs/database | Database design and ERD documentation |

# 13. Demonstration Login

The following account details are provided for demonstration purposes.

| Field | Value |
|---|---|
| Account type | Super Administrator |
| Email |  |
| Password |  |

**Important:** These credentials must correspond to an account that has actually been created in the local database. The initial Super Admin seeder uses the `SEED_SUPER_ADMIN_*` environment variables. If the account is not already seeded with these values, configure the seeder and create the account before attempting to log in.

**Security warning:** Do not publish a real personal or production password in a public GitHub repository. Replace these credentials with a dedicated demo account or remove this section before making the repository public.

# 14. Future Improvements

Potential future enhancements include:

- Barcode and QR-code scanning.
- Automated email notifications for low stock.
- Supplier payment and invoice management.
- Advanced inventory forecasting.
- Mobile-friendly stock management interfaces.
- More advanced analytics and graphical reports.
- Integration with external accounting systems.
- Multi-branch inventory management.

# 15. Contact Information

For inquiries, project discussions, collaboration or technical information, please contact:

**Project Developer:** Jonathan Mutinda

**Phone:** 0703643877

**Project Repository:**  
https://github.com/farhanrahmananik/warehouse-management-laravel

---

## Project Summary

The Warehouse Management and Inventory Management System demonstrates the application of modern web development practices in solving practical inventory and warehouse management challenges.

It combines Laravel's MVC architecture, database migrations, Eloquent relationships, role-based authorization, service-oriented business logic, transactional inventory processing, reporting and automated testing.

The project provides a foundation for reliable warehouse operations by maintaining accurate stock balances, preserving transaction history and providing controlled access to important inventory functions.

**Developed using Laravel 12, PHP, MySQL and Bootstrap 5.**