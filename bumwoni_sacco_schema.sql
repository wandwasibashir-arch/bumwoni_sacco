-- ============================================================
-- Bumwoni Co-operative Savings and Credit Society Ltd
-- Database: bumwoni_sacco
-- Engine: MySQL 8.0+ / InnoDB
-- Character set: utf8mb4

CREATE DATABASE IF NOT EXISTS bumwoni_sacco
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bumwoni_sacco;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ============================================================
-- 1. SYSTEM CONFIGURATION
-- ============================================================

CREATE TABLE IF NOT EXISTS system_settings (
    setting_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT NULL,
    value_type ENUM('STRING','INTEGER','DECIMAL','BOOLEAN','JSON') NOT NULL DEFAULT 'STRING',
    description VARCHAR(255) NULL,
    is_sensitive TINYINT(1) NOT NULL DEFAULT 0,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_system_settings_key (setting_key)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_products (
    loan_product_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(30) NOT NULL,
    product_name VARCHAR(120) NOT NULL,
    borrower_type ENUM('MEMBER','NON_MEMBER','BOTH') NOT NULL DEFAULT 'BOTH',
    member_monthly_rate DECIMAL(7,4) NOT NULL DEFAULT 10.0000,
    non_member_monthly_rate DECIMAL(7,4) NOT NULL DEFAULT 20.0000,
    interest_method ENUM('REDUCING_BALANCE') NOT NULL DEFAULT 'REDUCING_BALANCE',
    repayment_frequency ENUM('MONTHLY') NOT NULL DEFAULT 'MONTHLY',
    min_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    max_amount DECIMAL(18,2) NULL,
    min_term_months SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    max_term_months SMALLINT UNSIGNED NOT NULL DEFAULT 24,
    member_savings_multiplier DECIMAL(8,4) NOT NULL DEFAULT 3.0000,
    requires_guarantors TINYINT(1) NOT NULL DEFAULT 1,
    min_guarantors TINYINT UNSIGNED NOT NULL DEFAULT 1,
    max_guarantors TINYINT UNSIGNED NOT NULL DEFAULT 2,
    requires_security TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loan_products_code (product_code),
    CONSTRAINT chk_loan_product_rates CHECK (
      member_monthly_rate >= 0 AND non_member_monthly_rate >= 0
    ),
    CONSTRAINT chk_loan_product_amounts CHECK (
      min_amount >= 0 AND (max_amount IS NULL OR max_amount >= min_amount)
    ),
    CONSTRAINT chk_loan_product_terms CHECK (
      min_term_months >= 1 AND max_term_months >= min_term_months
    ),
    CONSTRAINT chk_loan_product_guarantors CHECK (
      min_guarantors <= max_guarantors AND max_guarantors <= 2
    )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_settings (
    loan_setting_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL,
    setting_value VARCHAR(255) NOT NULL,
    description VARCHAR(255) NULL,
    effective_from DATE NOT NULL,
    effective_to DATE NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loan_settings_effective (setting_key, effective_from),
    KEY idx_loan_settings_dates (setting_key, effective_from, effective_to)
) ENGINE=InnoDB;

-- ============================================================
-- 2. USERS, ROLES AND PERMISSIONS
-- ============================================================

CREATE TABLE IF NOT EXISTS users (
    user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(160) NOT NULL,
    username VARCHAR(60) NOT NULL,
    email VARCHAR(190) NULL,
    phone VARCHAR(30) NULL,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('ACTIVE','INACTIVE','LOCKED') NOT NULL DEFAULT 'ACTIVE',
    must_change_password TINYINT(1) NOT NULL DEFAULT 1,
    failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    last_login_at DATETIME NULL,
    password_changed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS roles (
    role_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(80) NOT NULL,
    description VARCHAR(255) NULL,
    is_system_role TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_roles_name (role_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
    permission_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_key VARCHAR(120) NOT NULL,
    description VARCHAR(255) NULL,
    module_name VARCHAR(80) NOT NULL,
    UNIQUE KEY uq_permissions_key (permission_key),
    KEY idx_permissions_module (module_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles(role_id),
    CONSTRAINT fk_user_roles_assigner FOREIGN KEY (assigned_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id BIGINT UNSIGNED NOT NULL,
    permission_id BIGINT UNSIGNED NOT NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles(role_id),
    CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions(permission_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
    login_attempt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    username_attempted VARCHAR(60) NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    was_successful TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_login_attempts_username_date (username_attempted, attempted_at),
    KEY idx_login_attempts_user_date (user_id, attempted_at),
    CONSTRAINT fk_login_attempts_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_history (
    login_history_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    login_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    logout_at DATETIME NULL,
    session_identifier_hash CHAR(64) NULL,
    KEY idx_login_history_user_date (user_id, login_at),
    CONSTRAINT fk_login_history_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 3. MEMBERSHIP
-- ============================================================

CREATE TABLE IF NOT EXISTS members (
    member_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    membership_number VARCHAR(40) NOT NULL,
    first_name VARCHAR(80) NOT NULL,
    middle_name VARCHAR(80) NULL,
    last_name VARCHAR(80) NOT NULL,
    nin VARCHAR(30) NULL,
    phone VARCHAR(30) NOT NULL,
    alternative_phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    gender ENUM('MALE','FEMALE','OTHER','NOT_STATED') NOT NULL DEFAULT 'NOT_STATED',
    date_of_birth DATE NULL,
    business_sector VARCHAR(120) NULL,
    occupation VARCHAR(120) NULL,
    physical_address VARCHAR(255) NULL,
    village VARCHAR(120) NULL,
    parish VARCHAR(120) NULL,
    sub_county VARCHAR(120) NULL,
    district VARCHAR(120) NULL,
    registration_date DATE NOT NULL,
    status ENUM('PENDING','ACTIVE','DORMANT','SUSPENDED','EXITED','DECEASED') NOT NULL DEFAULT 'PENDING',
    profile_photo_path VARCHAR(500) NULL,
    registered_by BIGINT UNSIGNED NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    exit_date DATE NULL,
    exit_reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_members_membership_number (membership_number),
    UNIQUE KEY uq_members_nin (nin),
    KEY idx_members_name (last_name, first_name),
    KEY idx_members_phone (phone),
    KEY idx_members_status (status),
    KEY idx_members_sector (business_sector),
    CONSTRAINT fk_members_registered_by FOREIGN KEY (registered_by) REFERENCES users(user_id),
    CONSTRAINT fk_members_approved_by FOREIGN KEY (approved_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS member_next_of_kin (
    next_of_kin_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id BIGINT UNSIGNED NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    relationship VARCHAR(80) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    alternative_phone VARCHAR(30) NULL,
    address VARCHAR(255) NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_next_of_kin_member (member_id),
    CONSTRAINT fk_next_of_kin_member FOREIGN KEY (member_id) REFERENCES members(member_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS member_documents (
    member_document_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(80) NOT NULL,
    original_file_name VARCHAR(255) NOT NULL,
    stored_file_name VARCHAR(255) NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size_bytes BIGINT UNSIGNED NOT NULL,
    file_sha256 CHAR(64) NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_member_documents_member (member_id),
    CONSTRAINT fk_member_documents_member FOREIGN KEY (member_id) REFERENCES members(member_id),
    CONSTRAINT fk_member_documents_user FOREIGN KEY (uploaded_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 4. SAVINGS ACCOUNTS AND SAVINGS LEDGER
-- ============================================================

CREATE TABLE IF NOT EXISTS savings_accounts (
    savings_account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id BIGINT UNSIGNED NOT NULL,
    account_number VARCHAR(40) NOT NULL,
    opened_date DATE NOT NULL,
    minimum_balance DECIMAL(18,2) NOT NULL DEFAULT 20000.00,
    ledger_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    reserved_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    available_balance DECIMAL(18,2) GENERATED ALWAYS AS (ledger_balance - reserved_balance) STORED,
    status ENUM('PENDING','ACTIVE','DORMANT','FROZEN','CLOSED') NOT NULL DEFAULT 'PENDING',
    closed_at DATETIME NULL,
    closed_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_savings_account_number (account_number),
    UNIQUE KEY uq_savings_account_member (member_id),
    KEY idx_savings_status (status),
    CONSTRAINT chk_savings_balances CHECK (
      ledger_balance >= 0 AND reserved_balance >= 0 AND reserved_balance <= ledger_balance
    ),
    CONSTRAINT fk_savings_member FOREIGN KEY (member_id) REFERENCES members(member_id),
    CONSTRAINT fk_savings_closed_by FOREIGN KEY (closed_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS savings_transactions (
    savings_transaction_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    savings_account_id BIGINT UNSIGNED NOT NULL,
    financial_transaction_id BIGINT UNSIGNED NULL,
    transaction_reference VARCHAR(50) NOT NULL,
    transaction_type ENUM('DEPOSIT','WITHDRAWAL','INTEREST_CREDIT','FEE','REVERSAL','ADJUSTMENT') NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    balance_before DECIMAL(18,2) NOT NULL,
    balance_after DECIMAL(18,2) NOT NULL,
    description VARCHAR(255) NULL,
    transaction_status ENUM('PENDING','POSTED','REVERSED','FAILED') NOT NULL DEFAULT 'PENDING',
    processed_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    transaction_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_savings_tx_reference (transaction_reference),
    KEY idx_savings_tx_account_date (savings_account_id, transaction_at),
    KEY idx_savings_tx_financial (financial_transaction_id),
    CONSTRAINT chk_savings_tx_amount CHECK (amount > 0),
    CONSTRAINT fk_savings_tx_account FOREIGN KEY (savings_account_id) REFERENCES savings_accounts(savings_account_id),
    CONSTRAINT fk_savings_tx_processor FOREIGN KEY (processed_by) REFERENCES users(user_id),
    CONSTRAINT fk_savings_tx_approver FOREIGN KEY (approved_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 5. BORROWERS (MEMBERS AND NON-MEMBERS)
-- ============================================================

CREATE TABLE IF NOT EXISTS borrowers (
    borrower_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    borrower_type ENUM('MEMBER','NON_MEMBER') NOT NULL,
    member_id BIGINT UNSIGNED NULL,
    first_name VARCHAR(80) NOT NULL,
    middle_name VARCHAR(80) NULL,
    last_name VARCHAR(80) NOT NULL,
    nin VARCHAR(30) NULL,
    phone VARCHAR(30) NOT NULL,
    alternative_phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    gender ENUM('MALE','FEMALE','OTHER','NOT_STATED') NOT NULL DEFAULT 'NOT_STATED',
    business_sector VARCHAR(120) NULL,
    occupation VARCHAR(120) NULL,
    physical_address VARCHAR(255) NULL,
    registered_by BIGINT UNSIGNED NOT NULL,
    status ENUM('ACTIVE','BLOCKED','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_borrowers_member (member_id),
    UNIQUE KEY uq_borrowers_nin (nin),
    KEY idx_borrowers_name (last_name, first_name),
    KEY idx_borrowers_phone (phone),
    KEY idx_borrowers_type_status (borrower_type, status),
    CONSTRAINT chk_borrower_member_link CHECK (
      (borrower_type = 'MEMBER' AND member_id IS NOT NULL) OR
      (borrower_type = 'NON_MEMBER' AND member_id IS NULL)
    ),
    CONSTRAINT fk_borrowers_member FOREIGN KEY (member_id) REFERENCES members(member_id),
    CONSTRAINT fk_borrowers_registered_by FOREIGN KEY (registered_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS borrower_documents (
    borrower_document_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    borrower_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(80) NOT NULL,
    original_file_name VARCHAR(255) NOT NULL,
    stored_file_name VARCHAR(255) NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size_bytes BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_borrower_documents_borrower (borrower_id),
    CONSTRAINT fk_borrower_documents_borrower FOREIGN KEY (borrower_id) REFERENCES borrowers(borrower_id),
    CONSTRAINT fk_borrower_documents_user FOREIGN KEY (uploaded_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 6. LOAN APPLICATIONS, LOANS, DISBURSEMENTS AND SCHEDULES
-- ============================================================

CREATE TABLE IF NOT EXISTS loan_applications (
    loan_application_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_number VARCHAR(50) NOT NULL,
    borrower_id BIGINT UNSIGNED NOT NULL,
    loan_product_id BIGINT UNSIGNED NOT NULL,
    requested_amount DECIMAL(18,2) NOT NULL,
    requested_term_months SMALLINT UNSIGNED NOT NULL,
    proposed_repayment_method ENUM('SCHEDULED_EQUAL_INSTALLMENTS','FLEXIBLE') NOT NULL,
    purpose VARCHAR(1000) NOT NULL,
    application_date DATE NOT NULL,
    application_channel ENUM('SELF','LOAN_OFFICER_ASSISTED') NOT NULL DEFAULT 'SELF',
    application_status ENUM('DRAFT','SUBMITTED','UNDER_REVIEW','APPROVED','REJECTED','CANCELLED','CONVERTED') NOT NULL DEFAULT 'DRAFT',
    assessed_by BIGINT UNSIGNED NULL,
    assessed_at DATETIME NULL,
    assessment_notes TEXT NULL,
    submitted_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loan_application_number (application_number),
    KEY idx_loan_app_borrower_date (borrower_id, application_date),
    KEY idx_loan_app_status (application_status),
    CONSTRAINT chk_loan_application_amount CHECK (requested_amount > 0),
    CONSTRAINT chk_loan_application_term CHECK (requested_term_months > 0),
    CONSTRAINT fk_loan_app_borrower FOREIGN KEY (borrower_id) REFERENCES borrowers(borrower_id),
    CONSTRAINT fk_loan_app_product FOREIGN KEY (loan_product_id) REFERENCES loan_products(loan_product_id),
    CONSTRAINT fk_loan_app_assessor FOREIGN KEY (assessed_by) REFERENCES users(user_id),
    CONSTRAINT fk_loan_app_submitter FOREIGN KEY (submitted_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loans (
    loan_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_number VARCHAR(50) NOT NULL,
    loan_application_id BIGINT UNSIGNED NOT NULL,
    borrower_id BIGINT UNSIGNED NOT NULL,
    loan_product_id BIGINT UNSIGNED NOT NULL,
    approved_principal DECIMAL(18,2) NOT NULL,
    total_disbursed DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    outstanding_principal DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    accrued_interest DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    interest_rate_monthly DECIMAL(7,4) NOT NULL,
    interest_method ENUM('REDUCING_BALANCE') NOT NULL DEFAULT 'REDUCING_BALANCE',
    repayment_method ENUM('SCHEDULED_EQUAL_INSTALLMENTS','FLEXIBLE') NOT NULL,
    repayment_frequency ENUM('MONTHLY') NOT NULL DEFAULT 'MONTHLY',
    term_months SMALLINT UNSIGNED NOT NULL,
    approval_date DATE NOT NULL,
    first_disbursement_date DATE NULL,
    next_interest_date DATE NULL,
    maturity_date DATE NULL,
    loan_status ENUM('APPROVED','PARTIALLY_DISBURSED','ACTIVE','OVERDUE','SETTLED','CANCELLED','WRITTEN_OFF') NOT NULL DEFAULT 'APPROVED',
    approved_by BIGINT UNSIGNED NOT NULL,
    approved_at DATETIME NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loans_number (loan_number),
    UNIQUE KEY uq_loans_application (loan_application_id),
    KEY idx_loans_borrower_status (borrower_id, loan_status),
    KEY idx_loans_status_due (loan_status, maturity_date),
    CONSTRAINT chk_loan_amounts CHECK (
      approved_principal > 0 AND total_disbursed >= 0 AND
      outstanding_principal >= 0 AND accrued_interest >= 0 AND
      total_disbursed <= approved_principal
    ),
    CONSTRAINT chk_loan_interest_rate CHECK (interest_rate_monthly >= 0),
    CONSTRAINT chk_loan_term CHECK (term_months > 0),
    CONSTRAINT fk_loans_application FOREIGN KEY (loan_application_id) REFERENCES loan_applications(loan_application_id),
    CONSTRAINT fk_loans_borrower FOREIGN KEY (borrower_id) REFERENCES borrowers(borrower_id),
    CONSTRAINT fk_loans_product FOREIGN KEY (loan_product_id) REFERENCES loan_products(loan_product_id),
    CONSTRAINT fk_loans_approver FOREIGN KEY (approved_by) REFERENCES users(user_id),
    CONSTRAINT fk_loans_creator FOREIGN KEY (created_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_approvals (
    loan_approval_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_application_id BIGINT UNSIGNED NOT NULL,
    decision ENUM('APPROVED','REJECTED','RETURNED_FOR_CORRECTION') NOT NULL,
    approved_amount DECIMAL(18,2) NULL,
    approved_term_months SMALLINT UNSIGNED NULL,
    interest_rate_monthly DECIMAL(7,4) NULL,
    decision_notes TEXT NULL,
    decided_by BIGINT UNSIGNED NOT NULL,
    decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_loan_approvals_application (loan_application_id, decided_at),
    CONSTRAINT fk_loan_approvals_application FOREIGN KEY (loan_application_id) REFERENCES loan_applications(loan_application_id),
    CONSTRAINT fk_loan_approvals_user FOREIGN KEY (decided_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_disbursements (
    loan_disbursement_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    disbursement_reference VARCHAR(50) NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    disbursement_date DATE NOT NULL,
    payment_method ENUM('CASH','BANK_TRANSFER','MOBILE_MONEY','CHEQUE','OTHER') NOT NULL,
    destination_reference VARCHAR(120) NULL,
    disbursed_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    status ENUM('PENDING','POSTED','REVERSED','FAILED') NOT NULL DEFAULT 'PENDING',
    notes VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_disbursement_reference (disbursement_reference),
    KEY idx_disbursement_loan_date (loan_id, disbursement_date),
    CONSTRAINT chk_disbursement_amount CHECK (amount > 0),
    CONSTRAINT fk_disbursement_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id),
    CONSTRAINT fk_disbursement_user FOREIGN KEY (disbursed_by) REFERENCES users(user_id),
    CONSTRAINT fk_disbursement_approver FOREIGN KEY (approved_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- Each disbursement is a separate principal tranche. This supports
-- monthly anniversary accruals when a loan is released in parts.
CREATE TABLE IF NOT EXISTS loan_disbursement_balances (
    loan_disbursement_balance_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_disbursement_id BIGINT UNSIGNED NOT NULL,
    loan_id BIGINT UNSIGNED NOT NULL,
    original_principal DECIMAL(18,2) NOT NULL,
    outstanding_principal DECIMAL(18,2) NOT NULL,
    first_interest_date DATE NOT NULL,
    next_interest_date DATE NOT NULL,
    status ENUM('ACTIVE','SETTLED','REVERSED') NOT NULL DEFAULT 'ACTIVE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_disbursement_balance_tranche (loan_disbursement_id),
    KEY idx_disbursement_balance_loan_status (loan_id, status),
    CONSTRAINT chk_disbursement_balance_amounts CHECK (
      original_principal > 0 AND outstanding_principal >= 0 AND
      outstanding_principal <= original_principal
    ),
    CONSTRAINT fk_disbursement_balance_disbursement FOREIGN KEY (loan_disbursement_id)
      REFERENCES loan_disbursements(loan_disbursement_id),
    CONSTRAINT fk_disbursement_balance_loan FOREIGN KEY (loan_id)
      REFERENCES loans(loan_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_schedules (
    loan_schedule_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    installment_number SMALLINT UNSIGNED NOT NULL,
    due_date DATE NOT NULL,
    opening_principal DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    principal_due DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    interest_due DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    total_due DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    principal_paid DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    interest_paid DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    installment_status ENUM('PENDING','PARTIALLY_PAID','PAID','OVERDUE','RESCHEDULED','CANCELLED') NOT NULL DEFAULT 'PENDING',
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loan_schedule_installment (loan_id, installment_number),
    KEY idx_loan_schedule_due_status (due_date, installment_status),
    CONSTRAINT chk_schedule_amounts CHECK (
      opening_principal >= 0 AND principal_due >= 0 AND interest_due >= 0 AND
      total_due >= 0 AND principal_paid >= 0 AND interest_paid >= 0
    ),
    CONSTRAINT fk_loan_schedule_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_interest_accruals (
    loan_interest_accrual_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    loan_disbursement_id BIGINT UNSIGNED NOT NULL,
    period_start DATE NOT NULL,
    accrual_date DATE NOT NULL,
    principal_basis DECIMAL(18,2) NOT NULL,
    monthly_rate DECIMAL(7,4) NOT NULL,
    interest_amount DECIMAL(18,2) NOT NULL,
    status ENUM('POSTED','REVERSED') NOT NULL DEFAULT 'POSTED',
    calculated_by BIGINT UNSIGNED NULL,
    posted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loan_interest_tranche_period (loan_disbursement_id, period_start),
    KEY idx_interest_accrual_date (accrual_date, status),
    KEY idx_interest_accrual_loan (loan_id, period_start),
    CONSTRAINT chk_interest_accrual_values CHECK (
      principal_basis >= 0 AND monthly_rate >= 0 AND interest_amount >= 0
    ),
    CONSTRAINT fk_interest_accrual_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id),
    CONSTRAINT fk_interest_accrual_tranche FOREIGN KEY (loan_disbursement_id)
      REFERENCES loan_disbursements(loan_disbursement_id),
    CONSTRAINT fk_interest_accrual_user FOREIGN KEY (calculated_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_restructures (
    loan_restructure_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    old_maturity_date DATE NULL,
    new_maturity_date DATE NOT NULL,
    reason TEXT NOT NULL,
    approved_by BIGINT UNSIGNED NOT NULL,
    approved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('APPROVED','CANCELLED') NOT NULL DEFAULT 'APPROVED',
    KEY idx_loan_restructures_loan (loan_id),
    CONSTRAINT fk_loan_restructure_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id),
    CONSTRAINT fk_loan_restructure_user FOREIGN KEY (approved_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 7. GUARANTORS AND SECURITIES
-- ============================================================

CREATE TABLE IF NOT EXISTS loan_guarantors (
    loan_guarantor_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    guarantor_member_id BIGINT UNSIGNED NOT NULL,
    guaranteed_amount DECIMAL(18,2) NOT NULL,
    consent_status ENUM('PENDING','CONSENTED','DECLINED','WITHDRAWN') NOT NULL DEFAULT 'PENDING',
    verification_status ENUM('PENDING','VERIFIED','REJECTED') NOT NULL DEFAULT 'PENDING',
    reserved_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    guarantee_status ENUM('ACTIVE','RELEASED','CALLED','CANCELLED') NOT NULL DEFAULT 'ACTIVE',
    verified_by BIGINT UNSIGNED NULL,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loan_guarantor_pair (loan_id, guarantor_member_id),
    KEY idx_guarantor_member_status (guarantor_member_id, guarantee_status),
    CONSTRAINT chk_guarantee_amounts CHECK (
      guaranteed_amount > 0 AND reserved_amount >= 0 AND reserved_amount <= guaranteed_amount
    ),
    CONSTRAINT fk_loan_guarantor_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id),
    CONSTRAINT fk_loan_guarantor_member FOREIGN KEY (guarantor_member_id) REFERENCES members(member_id),
    CONSTRAINT fk_loan_guarantor_verifier FOREIGN KEY (verified_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- Immutable history of guarantor savings reservations and releases.
-- Application services must update savings_accounts.reserved_balance and
-- insert this event in the same database transaction.
CREATE TABLE IF NOT EXISTS guarantee_reservation_events (
    guarantee_reservation_event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_guarantor_id BIGINT UNSIGNED NOT NULL,
    savings_account_id BIGINT UNSIGNED NOT NULL,
    event_type ENUM('RESERVE','INCREASE','PARTIAL_RELEASE','FULL_RELEASE','CLAIM') NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    balance_before DECIMAL(18,2) NOT NULL,
    balance_after DECIMAL(18,2) NOT NULL,
    reason VARCHAR(500) NULL,
    performed_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_guarantee_reserve_guarantor (loan_guarantor_id, created_at),
    KEY idx_guarantee_reserve_savings (savings_account_id, created_at),
    CONSTRAINT chk_guarantee_reserve_event_amount CHECK (amount > 0),
    CONSTRAINT fk_guarantee_reserve_event_guarantor FOREIGN KEY (loan_guarantor_id)
      REFERENCES loan_guarantors(loan_guarantor_id),
    CONSTRAINT fk_guarantee_reserve_event_savings FOREIGN KEY (savings_account_id)
      REFERENCES savings_accounts(savings_account_id),
    CONSTRAINT fk_guarantee_reserve_event_user FOREIGN KEY (performed_by)
      REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loan_securities (
    loan_security_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    security_type ENUM('LAND_TITLE','HOUSEHOLD_PROPERTY','BUSINESS_ASSET') NOT NULL,
    description TEXT NOT NULL,
    owner_name VARCHAR(160) NOT NULL,
    estimated_value DECIMAL(18,2) NOT NULL,
    valuation_date DATE NULL,
    location_description VARCHAR(500) NULL,
    identification_reference VARCHAR(150) NULL,
    ownership_verified TINYINT(1) NOT NULL DEFAULT 0,
    verification_notes TEXT NULL,
    security_status ENUM('PLEDGED','VERIFIED','RELEASED','REALIZED','REJECTED') NOT NULL DEFAULT 'PLEDGED',
    verified_by BIGINT UNSIGNED NULL,
    verified_at DATETIME NULL,
    released_by BIGINT UNSIGNED NULL,
    released_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_loan_securities_loan_status (loan_id, security_status),
    CONSTRAINT chk_security_value CHECK (estimated_value >= 0),
    CONSTRAINT fk_loan_security_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id),
    CONSTRAINT fk_loan_security_verifier FOREIGN KEY (verified_by) REFERENCES users(user_id),
    CONSTRAINT fk_loan_security_releaser FOREIGN KEY (released_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS security_documents (
    security_document_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_security_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(80) NOT NULL,
    original_file_name VARCHAR(255) NOT NULL,
    stored_file_name VARCHAR(255) NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size_bytes BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_security_documents_security (loan_security_id),
    CONSTRAINT fk_security_documents_security FOREIGN KEY (loan_security_id) REFERENCES loan_securities(loan_security_id),
    CONSTRAINT fk_security_documents_user FOREIGN KEY (uploaded_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 8. FINANCIAL TRANSACTIONS, ALLOCATIONS, REVERSALS AND RECEIPTS
-- ============================================================

CREATE TABLE IF NOT EXISTS financial_transactions (
    financial_transaction_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_reference VARCHAR(50) NOT NULL,
    transaction_type ENUM(
      'SAVINGS_DEPOSIT','SAVINGS_WITHDRAWAL','LOAN_DISBURSEMENT',
      'LOAN_REPAYMENT','FEE_COLLECTION','EXPENSE','MANUAL_JOURNAL',
      'REVERSAL','OTHER'
    ) NOT NULL,
    borrower_id BIGINT UNSIGNED NULL,
    member_id BIGINT UNSIGNED NULL,
    amount DECIMAL(18,2) NOT NULL,
    payment_method ENUM('CASH','BANK_TRANSFER','MOBILE_MONEY','CHEQUE','OTHER') NOT NULL,
    external_reference VARCHAR(120) NULL,
    transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    description VARCHAR(500) NULL,
    status ENUM('PENDING','POSTED','REVERSED','FAILED') NOT NULL DEFAULT 'PENDING',
    processed_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    posted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_financial_transaction_reference (transaction_reference),
    KEY idx_financial_tx_date_type (transaction_date, transaction_type, status),
    KEY idx_financial_tx_member_date (member_id, transaction_date),
    KEY idx_financial_tx_borrower_date (borrower_id, transaction_date),
    KEY idx_financial_tx_external_ref (external_reference),
    CONSTRAINT chk_financial_tx_amount CHECK (amount > 0),
    CONSTRAINT fk_financial_tx_borrower FOREIGN KEY (borrower_id) REFERENCES borrowers(borrower_id),
    CONSTRAINT fk_financial_tx_member FOREIGN KEY (member_id) REFERENCES members(member_id),
    CONSTRAINT fk_financial_tx_processor FOREIGN KEY (processed_by) REFERENCES users(user_id),
    CONSTRAINT fk_financial_tx_approver FOREIGN KEY (approved_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

ALTER TABLE savings_transactions
  ADD CONSTRAINT fk_savings_tx_financial_transaction
  FOREIGN KEY (financial_transaction_id)
  REFERENCES financial_transactions(financial_transaction_id);

ALTER TABLE loan_disbursements
  ADD COLUMN financial_transaction_id BIGINT UNSIGNED NULL AFTER loan_id,
  ADD UNIQUE KEY uq_disbursement_financial_transaction (financial_transaction_id),
  ADD CONSTRAINT fk_disbursement_financial_transaction
    FOREIGN KEY (financial_transaction_id)
    REFERENCES financial_transactions(financial_transaction_id);

CREATE TABLE IF NOT EXISTS transaction_allocations (
    transaction_allocation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    financial_transaction_id BIGINT UNSIGNED NOT NULL,
    loan_id BIGINT UNSIGNED NULL,
    loan_disbursement_id BIGINT UNSIGNED NULL,
    allocation_type ENUM('LOAN_INTEREST','LOAN_PRINCIPAL','SAVINGS','FEE','PENALTY','OTHER') NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    allocation_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_transaction_allocations_loan (loan_id),
    CONSTRAINT chk_transaction_allocation_amount CHECK (amount > 0),
    CONSTRAINT fk_transaction_allocation_tx FOREIGN KEY (financial_transaction_id) REFERENCES financial_transactions(financial_transaction_id),
    CONSTRAINT fk_transaction_allocation_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id),
    CONSTRAINT fk_transaction_allocation_tranche FOREIGN KEY (loan_disbursement_id)
      REFERENCES loan_disbursements(loan_disbursement_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaction_reversals (
    transaction_reversal_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    original_transaction_id BIGINT UNSIGNED NOT NULL,
    reversal_transaction_id BIGINT UNSIGNED NOT NULL,
    reversal_reason VARCHAR(500) NOT NULL,
    reversed_by BIGINT UNSIGNED NOT NULL,
    reversed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reversal_original (original_transaction_id),
    UNIQUE KEY uq_reversal_transaction (reversal_transaction_id),
    CONSTRAINT fk_reversal_original FOREIGN KEY (original_transaction_id) REFERENCES financial_transactions(financial_transaction_id),
    CONSTRAINT fk_reversal_new FOREIGN KEY (reversal_transaction_id) REFERENCES financial_transactions(financial_transaction_id),
    CONSTRAINT fk_reversal_user FOREIGN KEY (reversed_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS receipts (
    receipt_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receipt_number VARCHAR(50) NOT NULL,
    financial_transaction_id BIGINT UNSIGNED NOT NULL,
    issued_to_name VARCHAR(160) NOT NULL,
    issued_to_phone VARCHAR(30) NULL,
    receipt_type ENUM('DEPOSIT','WITHDRAWAL','LOAN_REPAYMENT','LOAN_DISBURSEMENT','OTHER') NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    amount_in_words VARCHAR(500) NULL,
    issued_by BIGINT UNSIGNED NOT NULL,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_receipt_number (receipt_number),
    UNIQUE KEY uq_receipt_transaction (financial_transaction_id),
    CONSTRAINT chk_receipt_amount CHECK (amount > 0),
    CONSTRAINT fk_receipt_transaction FOREIGN KEY (financial_transaction_id) REFERENCES financial_transactions(financial_transaction_id),
    CONSTRAINT fk_receipt_user FOREIGN KEY (issued_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 9. ACCOUNTING
-- ============================================================

CREATE TABLE IF NOT EXISTS accounting_periods (
    accounting_period_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    period_name VARCHAR(40) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
    closed_by BIGINT UNSIGNED NULL,
    closed_at DATETIME NULL,
    UNIQUE KEY uq_accounting_period_name (period_name),
    CONSTRAINT chk_accounting_period_dates CHECK (end_date >= start_date),
    CONSTRAINT fk_accounting_period_closer FOREIGN KEY (closed_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS chart_of_accounts (
    chart_account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_code VARCHAR(30) NOT NULL,
    account_name VARCHAR(150) NOT NULL,
    account_type ENUM('ASSET','LIABILITY','EQUITY','INCOME','EXPENSE') NOT NULL,
    parent_account_id BIGINT UNSIGNED NULL,
    normal_balance ENUM('DEBIT','CREDIT') NOT NULL,
    is_control_account TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_chart_account_code (account_code),
    KEY idx_chart_account_parent (parent_account_id),
    CONSTRAINT fk_chart_account_parent FOREIGN KEY (parent_account_id) REFERENCES chart_of_accounts(chart_account_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_entries (
    journal_entry_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_number VARCHAR(50) NOT NULL,
    accounting_period_id BIGINT UNSIGNED NOT NULL,
    financial_transaction_id BIGINT UNSIGNED NULL,
    entry_date DATE NOT NULL,
    description VARCHAR(500) NOT NULL,
    source_type VARCHAR(60) NULL,
    source_id BIGINT UNSIGNED NULL,
    status ENUM('DRAFT','POSTED','REVERSED') NOT NULL DEFAULT 'DRAFT',
    created_by BIGINT UNSIGNED NOT NULL,
    posted_by BIGINT UNSIGNED NULL,
    posted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_journal_number (journal_number),
    UNIQUE KEY uq_journal_financial_tx (financial_transaction_id),
    KEY idx_journal_date_status (entry_date, status),
    CONSTRAINT fk_journal_period FOREIGN KEY (accounting_period_id) REFERENCES accounting_periods(accounting_period_id),
    CONSTRAINT fk_journal_financial_tx FOREIGN KEY (financial_transaction_id) REFERENCES financial_transactions(financial_transaction_id),
    CONSTRAINT fk_journal_creator FOREIGN KEY (created_by) REFERENCES users(user_id),
    CONSTRAINT fk_journal_poster FOREIGN KEY (posted_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_entry_lines (
    journal_entry_line_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_entry_id BIGINT UNSIGNED NOT NULL,
    chart_account_id BIGINT UNSIGNED NOT NULL,
    line_description VARCHAR(255) NULL,
    debit_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    credit_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    member_id BIGINT UNSIGNED NULL,
    borrower_id BIGINT UNSIGNED NULL,
    loan_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_journal_lines_entry (journal_entry_id),
    KEY idx_journal_lines_account (chart_account_id),
    KEY idx_journal_lines_member (member_id),
    CONSTRAINT chk_journal_line_debit_credit CHECK (
      debit_amount >= 0 AND credit_amount >= 0 AND
      ((debit_amount > 0 AND credit_amount = 0) OR
       (credit_amount > 0 AND debit_amount = 0))
    ),
    CONSTRAINT fk_journal_line_entry FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(journal_entry_id),
    CONSTRAINT fk_journal_line_account FOREIGN KEY (chart_account_id) REFERENCES chart_of_accounts(chart_account_id),
    CONSTRAINT fk_journal_line_member FOREIGN KEY (member_id) REFERENCES members(member_id),
    CONSTRAINT fk_journal_line_borrower FOREIGN KEY (borrower_id) REFERENCES borrowers(borrower_id),
    CONSTRAINT fk_journal_line_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id)
) ENGINE=InnoDB;

-- ============================================================
-- 10. CASH MANAGEMENT AND RECONCILIATION
-- ============================================================

CREATE TABLE IF NOT EXISTS cash_accounts (
    cash_account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_name VARCHAR(120) NOT NULL,
    account_type ENUM('CASH','BANK','MOBILE_MONEY') NOT NULL,
    account_reference VARCHAR(120) NULL,
    chart_account_id BIGINT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cash_account_name (account_name),
    CONSTRAINT fk_cash_account_chart FOREIGN KEY (chart_account_id) REFERENCES chart_of_accounts(chart_account_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cash_sessions (
    cash_session_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cash_account_id BIGINT UNSIGNED NOT NULL,
    teller_user_id BIGINT UNSIGNED NOT NULL,
    opening_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    expected_closing_balance DECIMAL(18,2) NULL,
    actual_closing_balance DECIMAL(18,2) NULL,
    variance_amount DECIMAL(18,2) NULL,
    opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    closed_at DATETIME NULL,
    status ENUM('OPEN','CLOSED','RECONCILED') NOT NULL DEFAULT 'OPEN',
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    KEY idx_cash_sessions_teller_status (teller_user_id, status),
    CONSTRAINT chk_cash_session_opening CHECK (opening_balance >= 0),
    CONSTRAINT fk_cash_session_account FOREIGN KEY (cash_account_id) REFERENCES cash_accounts(cash_account_id),
    CONSTRAINT fk_cash_session_teller FOREIGN KEY (teller_user_id) REFERENCES users(user_id),
    CONSTRAINT fk_cash_session_approver FOREIGN KEY (approved_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cash_movements (
    cash_movement_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cash_session_id BIGINT UNSIGNED NOT NULL,
    financial_transaction_id BIGINT UNSIGNED NULL,
    movement_type ENUM('CASH_IN','CASH_OUT','OPENING_FLOAT','CLOSING_ADJUSTMENT') NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    description VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_cash_movements_session_date (cash_session_id, created_at),
    CONSTRAINT chk_cash_movement_amount CHECK (amount > 0),
    CONSTRAINT fk_cash_movement_session FOREIGN KEY (cash_session_id) REFERENCES cash_sessions(cash_session_id),
    CONSTRAINT fk_cash_movement_transaction FOREIGN KEY (financial_transaction_id) REFERENCES financial_transactions(financial_transaction_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cash_reconciliations (
    cash_reconciliation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cash_session_id BIGINT UNSIGNED NOT NULL,
    total_cash_received DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    total_cash_paid DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    expected_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    counted_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    variance_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    reconciliation_notes TEXT NULL,
    reconciled_by BIGINT UNSIGNED NOT NULL,
    reconciled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cash_reconciliation_session (cash_session_id),
    CONSTRAINT fk_cash_reconciliation_session FOREIGN KEY (cash_session_id) REFERENCES cash_sessions(cash_session_id),
    CONSTRAINT fk_cash_reconciliation_user FOREIGN KEY (reconciled_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 11. AUDIT, ERRORS AND NOTIFICATIONS
-- ============================================================

CREATE TABLE IF NOT EXISTS audit_logs (
    audit_log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    action_type VARCHAR(80) NOT NULL,
    table_name VARCHAR(100) NOT NULL,
    record_id VARCHAR(100) NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    reason VARCHAR(500) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    request_id CHAR(36) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_table_record (table_name, record_id),
    KEY idx_audit_user_date (user_id, created_at),
    KEY idx_audit_action_date (action_type, created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_errors (
    system_error_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    error_code VARCHAR(80) NULL,
    error_message TEXT NOT NULL,
    file_name VARCHAR(500) NULL,
    line_number INT UNSIGNED NULL,
    request_uri VARCHAR(1000) NULL,
    user_id BIGINT UNSIGNED NULL,
    occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_system_errors_date (occurred_at),
    CONSTRAINT fk_system_errors_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    notification_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    member_id BIGINT UNSIGNED NULL,
    borrower_id BIGINT UNSIGNED NULL,
    notification_type ENUM('SYSTEM','LOAN_DUE','PAYMENT','SECURITY','GENERAL') NOT NULL DEFAULT 'SYSTEM',
    title VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    channel ENUM('IN_APP','SMS','EMAIL') NOT NULL DEFAULT 'IN_APP',
    status ENUM('PENDING','SENT','FAILED','READ') NOT NULL DEFAULT 'PENDING',
    scheduled_at DATETIME NULL,
    sent_at DATETIME NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notifications_user_status (user_id, status),
    KEY idx_notifications_member (member_id),
    KEY idx_notifications_borrower (borrower_id),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT fk_notifications_member FOREIGN KEY (member_id) REFERENCES members(member_id),
    CONSTRAINT fk_notifications_borrower FOREIGN KEY (borrower_id) REFERENCES borrowers(borrower_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notification_logs (
    notification_log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notification_id BIGINT UNSIGNED NOT NULL,
    provider_name VARCHAR(100) NULL,
    provider_reference VARCHAR(150) NULL,
    response_status VARCHAR(80) NULL,
    response_message TEXT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notification_logs_notification (notification_id),
    CONSTRAINT fk_notification_logs_notification FOREIGN KEY (notification_id) REFERENCES notifications(notification_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stored_documents (
    stored_document_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_type VARCHAR(60) NOT NULL,
    owner_id BIGINT UNSIGNED NOT NULL,
    document_category VARCHAR(80) NOT NULL,
    original_file_name VARCHAR(255) NOT NULL,
    stored_file_name VARCHAR(255) NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size_bytes BIGINT UNSIGNED NOT NULL,
    sha256_hash CHAR(64) NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_stored_documents_owner (owner_type, owner_id),
    CONSTRAINT fk_stored_documents_user FOREIGN KEY (uploaded_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- 12. INITIAL ROLES, PERMISSIONS AND SETTINGS
-- No default login user is created here. Create the first
-- administrator with PHP password_hash(), not a hard-coded password.
-- ============================================================

INSERT IGNORE INTO roles (role_name, description, is_system_role) VALUES
('System Administrator', 'Full system configuration and administration', 1),
('SACCO Manager', 'Oversees SACCO operations and management', 1),
('Loan Officer', 'Assesses, approves and manages loan applications', 1),
('Accountant', 'Manages accounting and financial reports', 1),
('Cashier', 'Processes approved cash and member transactions', 1),
('Records Officer', 'Manages member and borrower records', 1),
('Auditor', 'Read-only access to authorized audit and financial records', 1);

INSERT IGNORE INTO permissions (permission_key, description, module_name) VALUES
('dashboard.view','View dashboard','dashboard'),
('users.view','View users','users'),
('users.create','Create users','users'),
('users.edit','Edit users','users'),
('users.deactivate','Deactivate users','users'),
('roles.manage','Manage roles and permissions','users'),
('members.view','View members','members'),
('members.create','Register members','members'),
('members.edit','Edit member records','members'),
('members.approve','Approve memberships','members'),
('members.exit','Process member exits','members'),
('savings.view','View savings accounts','savings'),
('savings.deposit','Process savings deposits','savings'),
('savings.withdraw','Process savings withdrawals','savings'),
('savings.reverse','Reverse savings transactions','savings'),
('borrowers.view','View borrowers','borrowers'),
('borrowers.create','Register borrowers','borrowers'),
('loans.view','View loans','loans'),
('loans.apply','Create loan applications','loans'),
('loans.assess','Assess loan applications','loans'),
('loans.approve','Approve or reject loan applications','loans'),
('loans.disburse','Disburse approved loans','loans'),
('loans.repay','Process loan repayments','loans'),
('loans.restructure','Restructure loans','loans'),
('guarantors.verify','Verify guarantors and guarantees','loans'),
('securities.manage','Manage loan securities','loans'),
('transactions.view','View financial transactions','transactions'),
('transactions.reverse','Reverse posted transactions','transactions'),
('receipts.view','View and print receipts','transactions'),
('accounting.view','View accounting records','accounting'),
('accounting.manage','Manage accounting entries','accounting'),
('accounting.close_period','Close accounting periods','accounting'),
('cash_sessions.open','Open teller cash sessions','cash'),
('cash_sessions.close','Close teller cash sessions','cash'),
('cash_sessions.reconcile','Reconcile teller sessions','cash'),
('reports.view','View reports','reports'),
('audit.view','View audit logs','audit'),
('settings.view','View system settings','settings'),
('settings.manage','Manage system settings','settings'),
('backups.manage','Manage backup operations','system');

-- Initial least-privilege role permission mappings.
use bumwoni_sacco;
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'System Administrator';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
  'dashboard.view','members.view','members.approve','members.exit',
  'savings.view','borrowers.view','loans.view','loans.assess','loans.approve',
  'loans.disburse','loans.repay','loans.restructure','guarantors.verify',
  'securities.manage','transactions.view','receipts.view','accounting.view',
  'reports.view','audit.view'
)
WHERE r.role_name = 'SACCO Manager';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
  'dashboard.view','members.view','borrowers.view','borrowers.create',
  'loans.view','loans.apply','loans.assess','loans.approve',
  'loans.disburse','loans.restructure','guarantors.verify','securities.manage',
  'reports.view'
)
WHERE r.role_name = 'Loan Officer';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
  'dashboard.view','transactions.view','receipts.view','accounting.view',
  'accounting.manage','accounting.close_period','reports.view',
  'cash_sessions.reconcile'
)
WHERE r.role_name = 'Accountant';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
  'dashboard.view','members.view','savings.view','savings.deposit',
  'savings.withdraw','borrowers.view','loans.view','loans.repay',
  'transactions.view','receipts.view','cash_sessions.open',
  'cash_sessions.close'
)
WHERE r.role_name = 'Cashier';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
  'dashboard.view','members.view','members.create','members.edit',
  'borrowers.view','borrowers.create'
)
WHERE r.role_name = 'Records Officer';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
  'dashboard.view','members.view','savings.view','borrowers.view',
  'loans.view','transactions.view','accounting.view','reports.view',
  'audit.view'
)
WHERE r.role_name = 'Auditor';

INSERT IGNORE INTO system_settings
(setting_key, setting_value, value_type, description)
VALUES
('sacco_name','Bumwoni Co-operative Savings and Credit Society Ltd','STRING','Registered SACCO display name'),
('currency_code','UGX','STRING','System currency'),
('currency_symbol','UGX','STRING','Currency display symbol'),
('timezone','Africa/Kampala','STRING','Application display timezone'),
('minimum_savings_balance','20000.00','DECIMAL','Minimum required member savings balance'),
('member_loan_savings_multiplier','3.0000','DECIMAL','Maximum member loan as a multiple of savings'),
('max_active_guarantees_per_member','2','INTEGER','Maximum active loans a member may guarantee'),
('max_guarantors_per_loan','2','INTEGER','Maximum guarantors allowed for a loan'),
('default_member_monthly_interest_rate','10.0000','DECIMAL','Default monthly member loan interest rate'),
('default_non_member_monthly_interest_rate','20.0000','DECIMAL','Default monthly non-member loan interest rate'),
('loan_interest_method','REDUCING_BALANCE','STRING','Loan interest calculation method'),
('repayment_allocation_order','INTEREST_THEN_PRINCIPAL','STRING','Loan repayment allocation priority'),
('interest_due_rule','DISBURSEMENT_ANNIVERSARY','STRING','Monthly interest due on same calendar day as disbursement');

INSERT IGNORE INTO loan_settings
(setting_key, setting_value, description, effective_from)
VALUES
('MEMBER_MONTHLY_RATE','10.0000','Default member monthly reducing-balance rate','2026-01-01'),
('NON_MEMBER_MONTHLY_RATE','20.0000','Default non-member monthly reducing-balance rate','2026-01-01'),
('MEMBER_SAVINGS_MULTIPLIER','3.0000','Member borrowing limit multiplier','2026-01-01'),
('MINIMUM_SAVINGS_BALANCE','20000.00','Minimum savings account balance','2026-01-01'),
('MAX_ACTIVE_GUARANTEES','2','Maximum active guarantees per member','2026-01-01');




USE bumwoni_sacco;
--Audit logging procedure
DELIMITER $$

CREATE PROCEDURE sp_write_audit_log(
    IN p_action VARCHAR(80),
    IN p_table VARCHAR(100),
    IN p_record_id VARCHAR(100),
    IN p_old JSON,
    IN p_new JSON
)
BEGIN
    INSERT INTO audit_logs (
        user_id,
        action_type,
        table_name,
        record_id,
        old_values,
        new_values,
        ip_address,
        user_agent,
        request_id,
        created_at
    )
    VALUES (
        NULLIF(@app_user_id, 0),
        p_action,
        p_table,
        p_record_id,
        p_old,
        p_new,
        @app_ip_address,
        @app_user_agent,
        @app_request_id,
        UTC_TIMESTAMP()
    );
END$$

DELIMITER ;

--Audit logging procedure
DELIMITER $$

CREATE TRIGGER trg_members_after_insert
AFTER INSERT ON members
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'INSERT',
        'members',
        NEW.member_id,
        NULL,
        JSON_OBJECT(
            'membership_number', NEW.membership_number,
            'first_name', NEW.first_name,
            'last_name', NEW.last_name,
            'phone', NEW.phone,
            'status', NEW.status
        )
    );
END$$

CREATE TRIGGER trg_members_after_update
AFTER UPDATE ON members
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'UPDATE',
        'members',
        NEW.member_id,
        JSON_OBJECT(
            'membership_number', OLD.membership_number,
            'first_name', OLD.first_name,
            'last_name', OLD.last_name,
            'phone', OLD.phone,
            'status', OLD.status
        ),
        JSON_OBJECT(
            'membership_number', NEW.membership_number,
            'first_name', NEW.first_name,
            'last_name', NEW.last_name,
            'phone', NEW.phone,
            'status', NEW.status
        )
    );
END$$

CREATE TRIGGER trg_members_after_delete
AFTER DELETE ON members
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'DELETE',
        'members',
        OLD.member_id,
        JSON_OBJECT(
            'membership_number', OLD.membership_number,
            'first_name', OLD.first_name,
            'last_name', OLD.last_name,
            'phone', OLD.phone,
            'status', OLD.status
        ),
        NULL
    );
END$$

DELIMITER ;


--Savings accounts audit triggers

DELIMITER $$

CREATE TRIGGER trg_savings_accounts_after_insert
AFTER INSERT ON savings_accounts
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'INSERT',
        'savings_accounts',
        NEW.savings_account_id,
        NULL,
        JSON_OBJECT(
            'member_id', NEW.member_id,
            'account_number', NEW.account_number,
            'ledger_balance', NEW.ledger_balance,
            'reserved_balance', NEW.reserved_balance,
            'status', NEW.status
        )
    );
END$$

CREATE TRIGGER trg_savings_accounts_after_update
AFTER UPDATE ON savings_accounts
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'UPDATE',
        'savings_accounts',
        NEW.savings_account_id,
        JSON_OBJECT(
            'ledger_balance', OLD.ledger_balance,
            'reserved_balance', OLD.reserved_balance,
            'status', OLD.status
        ),
        JSON_OBJECT(
            'ledger_balance', NEW.ledger_balance,
            'reserved_balance', NEW.reserved_balance,
            'status', NEW.status
        )
    );
END$$

CREATE TRIGGER trg_savings_accounts_after_delete
AFTER DELETE ON savings_accounts
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'DELETE',
        'savings_accounts',
        OLD.savings_account_id,
        JSON_OBJECT(
            'member_id', OLD.member_id,
            'account_number', OLD.account_number,
            'ledger_balance', OLD.ledger_balance,
            'status', OLD.status
        ),
        NULL
    );
END$$

DELIMITER ;

--Loan applications audit triggers

DELIMITER $$

CREATE TRIGGER trg_loan_applications_after_insert
AFTER INSERT ON loan_applications
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'INSERT',
        'loan_applications',
        NEW.loan_application_id,
        NULL,
        JSON_OBJECT(
            'application_number', NEW.application_number,
            'borrower_id', NEW.borrower_id,
            'requested_amount', NEW.requested_amount,
            'application_status', NEW.application_status
        )
    );
END$$

CREATE TRIGGER trg_loan_applications_after_update
AFTER UPDATE ON loan_applications
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'UPDATE',
        'loan_applications',
        NEW.loan_application_id,
        JSON_OBJECT(
            'application_status', OLD.application_status,
            'requested_amount', OLD.requested_amount,
            'assessed_by', OLD.assessed_by
        ),
        JSON_OBJECT(
            'application_status', NEW.application_status,
            'requested_amount', NEW.requested_amount,
            'assessed_by', NEW.assessed_by
        )
    );
END$$

CREATE TRIGGER trg_loan_applications_after_delete
AFTER DELETE ON loan_applications
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'DELETE',
        'loan_applications',
        OLD.loan_application_id,
        JSON_OBJECT(
            'application_number', OLD.application_number,
            'borrower_id', OLD.borrower_id,
            'requested_amount', OLD.requested_amount,
            'application_status', OLD.application_status
        ),
        NULL
    );
END$$

DELIMITER ;

--Loans audit triggers

DELIMITER $$

CREATE TRIGGER trg_loans_after_insert
AFTER INSERT ON loans
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'INSERT',
        'loans',
        NEW.loan_id,
        NULL,
        JSON_OBJECT(
            'loan_number', NEW.loan_number,
            'borrower_id', NEW.borrower_id,
            'approved_principal', NEW.approved_principal,
            'interest_rate_monthly', NEW.interest_rate_monthly,
            'loan_status', NEW.loan_status
        )
    );
END$$

CREATE TRIGGER trg_loans_after_update
AFTER UPDATE ON loans
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'UPDATE',
        'loans',
        NEW.loan_id,
        JSON_OBJECT(
            'approved_principal', OLD.approved_principal,
            'total_disbursed', OLD.total_disbursed,
            'outstanding_principal', OLD.outstanding_principal,
            'accrued_interest', OLD.accrued_interest,
            'loan_status', OLD.loan_status
        ),
        JSON_OBJECT(
            'approved_principal', NEW.approved_principal,
            'total_disbursed', NEW.total_disbursed,
            'outstanding_principal', NEW.outstanding_principal,
            'accrued_interest', NEW.accrued_interest,
            'loan_status', NEW.loan_status
        )
    );
END$$

CREATE TRIGGER trg_loans_after_delete
AFTER DELETE ON loans
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'DELETE',
        'loans',
        OLD.loan_id,
        JSON_OBJECT(
            'loan_number', OLD.loan_number,
            'borrower_id', OLD.borrower_id,
            'approved_principal', OLD.approved_principal,
            'loan_status', OLD.loan_status
        ),
        NULL
    );
END$$

DELIMITER ;

--Financial transactions audit triggers

DELIMITER $$

CREATE TRIGGER trg_financial_transactions_after_insert
AFTER INSERT ON financial_transactions
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'INSERT',
        'financial_transactions',
        NEW.financial_transaction_id,
        NULL,
        JSON_OBJECT(
            'transaction_reference', NEW.transaction_reference,
            'transaction_type', NEW.transaction_type,
            'amount', NEW.amount,
            'payment_method', NEW.payment_method,
            'status', NEW.status,
            'processed_by', NEW.processed_by
        )
    );
END$$

CREATE TRIGGER trg_financial_transactions_after_update
AFTER UPDATE ON financial_transactions
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'UPDATE',
        'financial_transactions',
        NEW.financial_transaction_id,
        JSON_OBJECT(
            'amount', OLD.amount,
            'status', OLD.status,
            'approved_by', OLD.approved_by
        ),
        JSON_OBJECT(
            'amount', NEW.amount,
            'status', NEW.status,
            'approved_by', NEW.approved_by
        )
    );
END$$

DELIMITER ;

--Prevent deletion of financial transactions

DELIMITER $$

CREATE TRIGGER trg_journal_entries_after_insert
AFTER INSERT ON journal_entries
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'INSERT',
        'journal_entries',
        NEW.journal_entry_id,
        NULL,
        JSON_OBJECT(
            'journal_number', NEW.journal_number,
            'entry_date', NEW.entry_date,
            'financial_transaction_id', NEW.financial_transaction_id,
            'status', NEW.status
        )
    );
END$$

CREATE TRIGGER trg_journal_entries_after_update
AFTER UPDATE ON journal_entries
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'UPDATE',
        'journal_entries',
        NEW.journal_entry_id,
        JSON_OBJECT(
            'journal_number', OLD.journal_number,
            'status', OLD.status,
            'posted_by', OLD.posted_by
        ),
        JSON_OBJECT(
            'journal_number', NEW.journal_number,
            'status', NEW.status,
            'posted_by', NEW.posted_by
        )
    );
END$$

CREATE TRIGGER trg_journal_entries_after_delete
AFTER DELETE ON journal_entries
FOR EACH ROW
BEGIN
    CALL sp_write_audit_log(
        'DELETE',
        'journal_entries',
        OLD.journal_entry_id,
        JSON_OBJECT(
            'journal_number', OLD.journal_number,
            'status', OLD.status
        ),
        NULL
    );
END$$

DELIMITER ;


SET @app_user_id = 1;
SET @app_ip_address = '127.0.0.1';
SET @app_user_agent = 'Bumwoni SACCO Web Application';
SET @app_request_id = UUID();


use bumwoni_sacco;
INSERT IGNORE INTO permissions
    (permission_key, description, module_name)
VALUES
    ('savings.view', 'View savings accounts and transactions', 'Savings'),
    ('savings.accounts.manage', 'Open and manage savings accounts', 'Savings'),
    ('savings.transactions.manage', 'Process savings deposits and withdrawals', 'Savings');

-- Give the System Administrator all savings permissions.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'System Administrator'
AND p.permission_key IN (
    'savings.view',
    'savings.accounts.manage',
    'savings.transactions.manage'
);


USE bumwoni_sacco;

INSERT IGNORE INTO permissions
(permission_key, description, module_name)
VALUES
('loans.products.manage', 'Manage loan products', 'loans'),
('borrowers.create', 'Register borrowers', 'borrowers'),
('borrowers.view', 'View borrowers', 'borrowers'),
('loans.apply', 'Create loan applications', 'loans'),
('loans.view', 'View loan applications and loans', 'loans');

USE bumwoni_sacco;

INSERT IGNORE INTO permissions
(permission_key, description, module_name)
VALUES
(
    'loans.products.manage',
    'Create, edit and activate loan products',
    'loans'
);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name IN ('System Administrator', 'SACCO Manager')
  AND p.permission_key = 'loans.products.manage';


INSERT INTO chart_of_accounts
    (account_code, account_name, account_type, normal_balance, is_control_account, is_active)
VALUES
    ('1000', 'Cash on Hand', 'ASSET', 'DEBIT', 0, 1),
    ('1100', 'Bank Account', 'ASSET', 'DEBIT', 0, 1),
    ('1150', 'Mobile Money Account', 'ASSET', 'DEBIT', 0, 1),
    ('1200', 'Loans Receivable - Principal', 'ASSET', 'DEBIT', 1, 1),
    ('1210', 'Accrued Loan Interest Receivable', 'ASSET', 'DEBIT', 1, 1),
    ('4100', 'Loan Interest Income', 'INCOME', 'CREDIT', 0, 1);



INSERT INTO cash_accounts
    (account_name, account_type, account_reference, chart_account_id, is_active)
SELECT
    'Main Cash Office',
    'CASH',
    'CASH-001',
    chart_account_id,
    1
FROM chart_of_accounts
WHERE account_code = '1000'
AND NOT EXISTS (
    SELECT 1 FROM cash_accounts
    WHERE account_name = 'Main Cash Office'
);

INSERT INTO cash_accounts
    (account_name, account_type, account_reference, chart_account_id, is_active)
SELECT
    'Main Bank Account',
    'BANK',
    'BANK-001',
    chart_account_id,
    1
FROM chart_of_accounts
WHERE account_code = '1100'
AND NOT EXISTS (
    SELECT 1 FROM cash_accounts
    WHERE account_name = 'Main Bank Account'
);

INSERT INTO cash_accounts
    (account_name, account_type, account_reference, chart_account_id, is_active)
SELECT
    'Mobile Money Account',
    'MOBILE_MONEY',
    'MOBILE-001',
    chart_account_id,
    1
FROM chart_of_accounts
WHERE account_code = '1150'
AND NOT EXISTS (
    SELECT 1 FROM cash_accounts
    WHERE account_name = 'Mobile Money Account'
);

INSERT INTO accounting_periods
    (period_name, start_date, end_date, status)
SELECT
    'December 2026',
    '2026-12-01',
    '2026-12-31',
    'OPEN'
WHERE NOT EXISTS (
    SELECT 1
    FROM accounting_periods
    WHERE start_date = '2026-12-01'
      AND end_date = '2026-12-31'
);


INSERT IGNORE INTO permissions
(permission_key, description, module_name)
VALUES
('cash_sessions.view', 'View cash sessions and cash movements', 'cash');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE p.permission_key = 'cash_sessions.view'
AND r.role_name IN (
    'System Administrator',
    'SACCO Manager',
    'Accountant',
    'Cashier',
    'Auditor'
);

-- Ensure the Transactions permission exists
INSERT IGNORE INTO permissions
    (permission_key, description, module_name)
VALUES
    ('transactions.view', 'View financial transactions', 'transactions');

-- Grant transaction viewing access to the appropriate roles
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT
    r.role_id,
    p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE p.permission_key = 'transactions.view'
AND r.role_name IN (
    'System Administrator',
    'SACCO Manager',
    'Accountant',
    'Cashier',
    'Auditor'
);


INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT
    r.role_id,
    p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE p.permission_key = 'reports.view'
AND r.role_name IN (
    'System Administrator',
    'SACCO Manager',
    'Accountant',
    'Loan Officer',
    'Auditor'
);


-- ============================================================
-- BUMWONI SACCO
-- SHARED CASH DRAWER AND TELLER COLLECTION BATCHES
-- ============================================================

CREATE TABLE IF NOT EXISTS cashier_collection_batches (
    collection_batch_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    cash_session_id INT NOT NULL,
    cashier_user_id INT NOT NULL,

    period_number INT NOT NULL DEFAULT 1,

    status VARCHAR(20) NOT NULL DEFAULT 'OPEN',

    opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME NULL,
    confirmed_by INT NULL,

    total_cash_received DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_cash_paid DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    net_cash DECIMAL(15,2) NOT NULL DEFAULT 0.00,

    confirmation_notes TEXT NULL,

    open_cashier_user_id INT
        GENERATED ALWAYS AS (
            CASE
                WHEN status = 'OPEN' THEN cashier_user_id
                ELSE NULL
            END
        ) STORED,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_cashier_batch_period (
        cash_session_id,
        cashier_user_id,
        period_number
    ),

    UNIQUE KEY uq_one_open_batch_per_cashier (
        cash_session_id,
        open_cashier_user_id
    ),

    INDEX idx_collection_batch_status (status),
    INDEX idx_collection_batch_cashier (cashier_user_id),
    INDEX idx_collection_batch_session (cash_session_id)
);

-- Preserve historical movements. Existing rows remain NULL
-- because their actual cashier cannot safely be inferred.

ALTER TABLE cash_movements
    ADD COLUMN processed_by INT NULL AFTER financial_transaction_id,
    ADD COLUMN collection_batch_id BIGINT UNSIGNED NULL
        AFTER processed_by;

CREATE INDEX idx_cash_movements_processed_by
    ON cash_movements (processed_by);

CREATE INDEX idx_cash_movements_collection_batch
    ON cash_movements (collection_batch_id);




USE bumwoni_sacco;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assigned_by BIGINT UNSIGNED NULL,
    PRIMARY KEY (user_id, role_id),
    KEY idx_user_roles_role_id (role_id),
    KEY idx_user_roles_assigned_by (assigned_by),
    CONSTRAINT fk_user_roles_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role
        FOREIGN KEY (role_id) REFERENCES roles(role_id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_user_roles_assigned_by
        FOREIGN KEY (assigned_by) REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (permission_key, description, module_name)
VALUES
('users.view', 'View and search system users', 'User Management'),
('users.create', 'Create system users', 'User Management'),
('users.update', 'Edit system user details', 'User Management'),
('users.roles.assign', 'Assign system roles to users', 'User Management'),
('users.status.manage', 'Activate and deactivate user accounts', 'User Management'),
('users.password.reset', 'Reset user passwords', 'User Management')
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    module_name = VALUES(module_name);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'System Administrator'
  AND p.permission_key IN (
      'users.view',
      'users.create',
      'users.update',
      'users.roles.assign',
      'users.status.manage',
      'users.password.reset'
  )
ON DUPLICATE KEY UPDATE granted_at = CURRENT_TIMESTAMP;



/*
|--------------------------------------------------------------------------
| GUARANTOR MANAGEMENT PERMISSIONS
|--------------------------------------------------------------------------
*/

INSERT IGNORE INTO permissions
    (permission_key, description, module_name)
VALUES
    ('guarantors.view', 'View loan guarantors', 'Guarantors'),
    ('guarantors.create', 'Register loan guarantors', 'Guarantors'),
    ('guarantors.consent', 'Record guarantor consent decisions', 'Guarantors'),
    ('guarantors.verify', 'Verify guarantor eligibility', 'Guarantors'),
    ('guarantors.reservations.manage', 'Manage guarantor savings reservations', 'Guarantors');


/*
|--------------------------------------------------------------------------
| LOAN SECURITY PERMISSIONS
|--------------------------------------------------------------------------
*/

INSERT IGNORE INTO permissions
    (permission_key, description, module_name)
VALUES
    ('loan_securities.view', 'View pledged loan securities', 'Loan Securities'),
    ('loan_securities.create', 'Register loan securities', 'Loan Securities'),
    ('loan_securities.update', 'Update loan security information', 'Loan Securities'),
    ('loan_securities.verify', 'Verify ownership of loan securities', 'Loan Securities'),
    ('loan_securities.release', 'Release pledged loan securities', 'Loan Securities'),
    ('loan_securities.documents.manage', 'Upload supporting loan security documents', 'Loan Securities');


/*
|--------------------------------------------------------------------------
| ASSIGN PERMISSIONS TO ROLES
|--------------------------------------------------------------------------
| System Administrator: all permissions.
| SACCO Manager: full operational control.
| Loan Officer: registration, consent and document handling.
| Accountant: view guarantors and manage reservations.
| Auditor: read-only access.
*/

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE
    (
        r.role_name = 'System Administrator'
        AND p.permission_key IN (
            'guarantors.view',
            'guarantors.create',
            'guarantors.consent',
            'guarantors.verify',
            'guarantors.reservations.manage',
            'loan_securities.view',
            'loan_securities.create',
            'loan_securities.update',
            'loan_securities.verify',
            'loan_securities.release',
            'loan_securities.documents.manage'
        )
    )
    OR
    (
        r.role_name = 'SACCO Manager'
        AND p.permission_key IN (
            'guarantors.view',
            'guarantors.create',
            'guarantors.consent',
            'guarantors.verify',
            'guarantors.reservations.manage',
            'loan_securities.view',
            'loan_securities.create',
            'loan_securities.update',
            'loan_securities.verify',
            'loan_securities.release',
            'loan_securities.documents.manage'
        )
    )
    OR
    (
        r.role_name = 'Loan Officer'
        AND p.permission_key IN (
            'guarantors.view',
            'guarantors.create',
            'guarantors.consent',
            'loan_securities.view',
            'loan_securities.create',
            'loan_securities.documents.manage'
        )
    )
    OR
    (
        r.role_name = 'Accountant'
        AND p.permission_key IN (
            'guarantors.view',
            'guarantors.reservations.manage',
            'loan_securities.view'
        )
    )
    OR
    (
        r.role_name = 'Auditor'
        AND p.permission_key IN (
            'guarantors.view',
            'loan_securities.view'
        )
    );

CREATE TABLE IF NOT EXISTS system_settings (
    setting_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(120) NOT NULL,
    setting_value TEXT NULL,
    setting_group VARCHAR(60) NOT NULL,
    setting_type ENUM('TEXT', 'NUMBER', 'BOOLEAN', 'EMAIL', 'PHONE', 'PATH', 'SELECT')
        NOT NULL DEFAULT 'TEXT',
    description VARCHAR(255) NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (setting_id),
    UNIQUE KEY uq_system_settings_key (setting_key),
    KEY idx_system_settings_group (setting_group),
    KEY idx_system_settings_updated_by (updated_by),

    CONSTRAINT fk_system_settings_updated_by
        FOREIGN KEY (updated_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


INSERT INTO system_settings
    (setting_key, setting_value, setting_group, setting_type, description)
VALUES
    ('app_name', 'Bumwoni SACCO', 'general', 'TEXT',
        'Application display name'),

    ('currency_code', 'UGX', 'general', 'SELECT',
        'System currency code'),

    ('currency_symbol', 'UGX', 'general', 'TEXT',
        'Currency symbol displayed in the application'),

    ('date_format', 'd/m/Y', 'general', 'SELECT',
        'Date display format'),

    ('timezone', 'Africa/Kampala', 'general', 'TEXT',
        'System timezone'),

    ('organization_name',
        'BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD',
        'organization', 'TEXT', 'Registered SACCO name'),

    ('organization_address', 'P.O.BOX 335, Mbale, Uganda',
        'organization', 'TEXT', 'Postal address'),

    ('organization_phone', '',
        'organization', 'PHONE', 'Primary telephone number'),

    ('organization_phone_2', '',
        'organization', 'PHONE', 'Alternative telephone number'),

    ('organization_email', '',
        'organization', 'EMAIL', 'Official email address'),

    ('organization_logo', '/assets/images/logo.png',
        'organization', 'PATH', 'SACCO logo path'),

    ('receipt_title', 'OFFICIAL PAYMENT RECEIPT',
        'receipt', 'TEXT', 'Receipt heading'),

    ('receipt_footer', 'Thank you for banking with Bumwoni SACCO.',
        'receipt', 'TEXT', 'Receipt footer message'),

    ('receipt_paper_width', '80',
        'receipt', 'SELECT', 'Thermal receipt paper width in millimetres')

ON DUPLICATE KEY UPDATE
    setting_key = VALUES(setting_key);


INSERT INTO permissions (
    permission_key,
    description,
    module_name
)
VALUES
(
    'settings.view',
    'View system settings',
    'System Settings'
),
(
    'settings.update',
    'Update system settings',
    'System Settings'
)
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    module_name = VALUES(module_name);



INSERT IGNORE INTO role_permissions (
    role_id,
    permission_id
)
SELECT
    r.role_id,
    p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'System Administrator'
AND p.permission_key IN (
    'settings.view',
    'settings.update'
);
  ALTER TABLE system_settings
ADD COLUMN setting_group VARCHAR(60) NOT NULL DEFAULT 'general'
AFTER setting_value,
ADD COLUMN setting_type ENUM(
    'TEXT',
    'NUMBER',
    'BOOLEAN',
    'EMAIL',
    'PHONE',
    'PATH',
    'SELECT'
) NOT NULL DEFAULT 'TEXT'
AFTER setting_group;

INSERT IGNORE INTO system_settings
(
    setting_key,
    setting_value,
    setting_group,
    setting_type,
    value_type,
    description
)
VALUES
('app_name', 'Bumwoni SACCO', 'general', 'TEXT', 'STRING', 'Application display name'),
('currency_code', 'UGX', 'general', 'SELECT', 'STRING', 'System currency code'),
('currency_symbol', 'UGX', 'general', 'TEXT', 'STRING', 'Currency symbol'),
('date_format', 'd/m/Y', 'general', 'SELECT', 'STRING', 'Date display format'),
('timezone', 'Africa/Kampala', 'general', 'TEXT', 'STRING', 'System timezone'),

('organization_name', 'BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD', 'organization', 'TEXT', 'STRING', 'Registered SACCO name'),
('organization_address', 'P.O.BOX 335, Mbale, Uganda', 'organization', 'TEXT', 'STRING', 'Postal address'),
('organization_phone', '', 'organization', 'PHONE', 'STRING', 'Primary telephone number'),
('organization_phone_2', '', 'organization', 'PHONE', 'STRING', 'Alternative telephone number'),
('organization_email', '', 'organization', 'EMAIL', 'STRING', 'Official email address'),
('organization_logo', '/assets/images/logo.png', 'organization', 'PATH', 'STRING', 'SACCO logo path'),

('receipt_title', 'OFFICIAL PAYMENT RECEIPT', 'receipt', 'TEXT', 'STRING', 'Receipt heading'),
('receipt_footer', 'Thank you for banking with Bumwoni SACCO.', 'receipt', 'TEXT', 'STRING', 'Receipt footer message'),
('receipt_paper_width', '80', 'receipt', 'SELECT', 'INTEGER', 'Thermal receipt paper width in millimetres');


CREATE TABLE IF NOT EXISTS password_reset_tokens (
    reset_token_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64)
        CHARACTER SET ascii
        COLLATE ascii_bin NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (reset_token_id),

    UNIQUE KEY uq_password_reset_token_hash (token_hash),

    KEY idx_password_reset_user (user_id),
    KEY idx_password_reset_expiry (expires_at),

    CONSTRAINT fk_password_reset_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Cashier'
  AND p.permission_key = 'savings.accounts.manage'
  AND NOT EXISTS (
      SELECT 1
      FROM role_permissions rp
      WHERE rp.role_id = r.role_id
        AND rp.permission_id = p.permission_id
  );
ALTER TABLE savings_accounts
    MODIFY COLUMN status ENUM(
        'PENDING',
        'ACTIVE',
        'DORMANT',
        'FROZEN',
        'CLOSED',
        'REJECTED'
    ) NOT NULL DEFAULT 'PENDING',
    ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER status,
    ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
    ADD COLUMN review_notes VARCHAR(500) NULL AFTER reviewed_at,
    ADD KEY idx_savings_accounts_reviewed_by (reviewed_by),
    ADD CONSTRAINT fk_savings_accounts_reviewed_by
        FOREIGN KEY (reviewed_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL;


INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Cashier'
  AND p.permission_key = 'members.create';



INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Accountant'
  AND p.permission_key = 'savings.manage';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Accountant'
  AND p.permission_key IN (
      'savings.view',
      'savings.transactions.manage',
      'savings.accounts.manage'
  );


INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Accountant'
  AND p.permission_key IN (
      'members.approve',
      'savings.accounts.approve'
  );

INSERT INTO permissions (permission_key, description, module_name)
SELECT
    'savings.accounts.approve',
    'Approve or reject pending savings account applications',
    'Savings'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions
    WHERE permission_key = 'savings.accounts.approve'
);


INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Accountant'
AND p.permission_key IN (
    'members.view',
    'members.approve',
    'savings.view',
    'savings.accounts.approve'
);


INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p
    ON p.permission_key = 'members.create'
WHERE r.role_name = 'Accountant';


INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT
    r.role_id,
    p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name IN (
    'System Administrator',
    'SACCO Manager'
)
AND p.permission_key = 'savings.accounts.approve';

CREATE TABLE IF NOT EXISTS member_exit_requests (
    exit_request_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id BIGINT UNSIGNED NOT NULL,
    exit_reason VARCHAR(500) NOT NULL,
    request_status ENUM(
        'PENDING',
        'REJECTED',
        'CANCELLED',
        'COMPLETED'
    ) NOT NULL DEFAULT 'PENDING',
    requested_by BIGINT UNSIGNED NOT NULL,
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    review_notes VARCHAR(500) NULL,
    completed_by BIGINT UNSIGNED NULL,
    completed_at DATETIME NULL,

    PRIMARY KEY (exit_request_id),

    KEY idx_member_exit_member (member_id),
    KEY idx_member_exit_status (request_status),
    KEY idx_member_exit_requested_by (requested_by),
    KEY idx_member_exit_reviewed_by (reviewed_by),

    CONSTRAINT fk_member_exit_member
        FOREIGN KEY (member_id)
        REFERENCES members(member_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_member_exit_requested_by
        FOREIGN KEY (requested_by)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_member_exit_reviewed_by
        FOREIGN KEY (reviewed_by)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_member_exit_completed_by
        FOREIGN KEY (completed_by)
        REFERENCES users(user_id)
        ON DELETE RESTRICT

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO permissions (
    permission_key,
    description,
    module_name
) VALUES
(
    'members.exit.request',
    'Request and view member exits',
    'Members'
),
(
    'members.exit.approve',
    'Review and approve or reject member exits',
    'Members'
);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name IN (
    'System Administrator',
    'SACCO Manager'
)
AND p.permission_key = 'members.exit.approve';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'System Administrator'
AND p.permission_key = 'members.exit.request';