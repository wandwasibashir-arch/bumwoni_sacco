# Bumwoni SACCO Management System

**BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD**

A web-based Savings and Credit Cooperative (SACCO) Management System designed to support the administration of members, savings, loans, repayments, cash operations, and financial reporting.

---

## About the Project

Bumwoni SACCO Management System is a PHP and MySQL-based application developed to help Bumwoni Co-operative Saving and Credit Society Ltd manage its daily operations through a centralized digital platform.

The system provides tools for managing member records, savings accounts, deposits, withdrawals, loan applications, guarantors, loan securities, repayments, interest accruals, cash management, users, roles, and permissions.

It is designed with an emphasis on operational accountability, data integrity, security, and reliable financial record management.

## Key Features

### 1. Member Management
- Register and maintain SACCO member records.
- Manage member information and next of kin.
- Support member approval workflows.
- View active, pending, and exited members.
- Manage member exit requests.

### 2. Savings Management
- Create savings account applications.
- Approve and activate savings accounts.
- Record deposits and withdrawals.
- View savings account balances and transaction histories.
- Generate savings transaction receipts.
- Maintain account approval controls.

### 3. Loan Management
- Create and manage loan products.
- Register borrowers and manage loan applications.
- Support guarantor management.
- Record and manage loan securities.
- Process loan approval workflows.
- Support partial loan disbursements.
- Track outstanding loan balances.

### 4. Loan Repayments and Interest
- Record loan repayments.
- Calculate interest using the reducing-balance method.
- Accrue interest on outstanding principal.
- Track unpaid interest separately.
- Allocate repayments to accrued interest before principal.
- Generate repayment receipts and loan statements.
- Maintain loan repayment histories.

### 5. Cash Management
- Manage shared cash drawer operations.
- Record individual cashier transactions.
- Track teller transaction histories.
- Support cash session opening and closing.
- Reconcile combined cash drawer balances.

### 6. User and Access Management
- Manage system users.
- Create and manage roles.
- Assign permissions to users through roles.
- Restrict access to authorized system operations.
- Support authentication and password management.

### 7. Reports and System Settings
- Access operational and financial reports.
- Manage system configuration.
- Maintain organizational information.
- Support auditability of important system operations.

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP | Backend application development |
| MySQL | Relational database management |
| HTML5 | Page structure |
| CSS3 | User interface styling |
| JavaScript | Client-side interactions |
| Composer | PHP dependency management |
| Apache / PHP Development Server | Application hosting |

## Project Structure

```text
BUMWONI-SACCO/
│
├── app/
│   ├── Controllers/
│   ├── Core/
│   ├── Helpers/
│   ├── Middleware/
│   ├── Services/
│   └── Views/
│
├── bootstrap/
│
├── config/
│
├── database/
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   └── images/
│   ├── .htaccess
│   └── index.php
│
├── routes/
│
├── scripts/
│
├── storage/
│
├── bumwoni_sacco_schema.sql
├── composer.json
├── composer.lock
└── README.md
```

## Installation and Setup

### Requirements

- PHP with the extensions required by the project.
- MySQL or a compatible database server.
- Composer.
- Apache or PHP's built-in development server.
- Git.

### 1. Clone the Repository

```bash
git clone https://github.com/wandwasibashir-arch/bumwoni_sacco.git
```

### 2. Navigate into the Project

```bash
cd bumwoni_sacco
```

### 3. Install Dependencies

```bash
composer install
```

### 4. Create the Database

Create a MySQL database for the application.

Import the main database schema:

```text
bumwoni_sacco_schema.sql
```

Apply any additional database setup scripts required by the installed application version.

### 5. Configure the Database

Update the database connection settings in the project's configuration.

Use your own database name, username, password, and host.

Never publish production database credentials or application secrets.

### 6. Start the Application

Run the PHP development server:

```bash
php -S localhost:8000 -t public public/index.php
```

### 7. Open the Application

Visit:

```text
http://localhost:8000
```

Follow the application's initial setup process to configure the system.

## Security Considerations

The system should be deployed with appropriate security controls, including:

- Secure authentication and password handling.
- Role-based access control.
- CSRF protection.
- Input validation and output escaping.
- Restricted access to sensitive documents.
- Secure database credentials.
- Regular database and application backups.
- HTTPS in production environments.
- Audit trails for important financial operations.

Never commit `.env` files, production credentials, private member documents, or other sensitive information to the repository.

## Development

The project follows a modular PHP application structure, separating controllers, services, middleware, helpers, views, routes, and database configuration.

For local development, use the PHP development server command provided above.

## Repository

GitHub:

https://github.com/wandwasibashir-arch/bumwoni_sacco

## Organization

**BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD**

P.O. Box 335, Mbale, Uganda.

---

*Bumwoni SACCO Management System — Supporting efficient, accountable, and organized SACCO operations.*