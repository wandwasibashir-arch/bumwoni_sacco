USE bumwoni_sacco;

-- Minimal control accounts used by the repayment and interest services.
-- Confirm these codes with the SACCO accountant before production use.
INSERT INTO chart_of_accounts
(account_code, account_name, account_type, normal_balance, is_control_account, is_active)
SELECT '1200', 'Loans Receivable - Principal', 'ASSET', 'DEBIT', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM chart_of_accounts WHERE account_code = '1200');

INSERT INTO chart_of_accounts
(account_code, account_name, account_type, normal_balance, is_control_account, is_active)
SELECT '1210', 'Accrued Loan Interest Receivable', 'ASSET', 'DEBIT', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM chart_of_accounts WHERE account_code = '1210');

INSERT INTO chart_of_accounts
(account_code, account_name, account_type, normal_balance, is_control_account, is_active)
SELECT '4100', 'Loan Interest Income', 'INCOME', 'CREDIT', 0, 1
WHERE NOT EXISTS (SELECT 1 FROM chart_of_accounts WHERE account_code = '4100');

-- Add a permission for the cashier role if your permission table is unchanged.
INSERT IGNORE INTO permissions (permission_key, description, module_name)
VALUES ('loans.repay', 'Process loan repayments', 'loans');

-- Cashier and SACCO Manager role mappings. System Administrator already has all permissions.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r CROSS JOIN permissions p
WHERE r.role_name IN ('Cashier', 'SACCO Manager')
  AND p.permission_key = 'loans.repay';

-- IMPORTANT CONFIGURATION BEFORE TESTING:
-- 1. Create at least one OPEN accounting_period covering the test/payment dates.
-- 2. Ensure each active cash_accounts row has chart_account_id linked to the
--    correct cash, bank or mobile-money chart account.
-- 3. Cash payments require an OPEN cash_session for the logged-in cashier and
--    the selected cash account. Bank/mobile-money payments do not require a
--    teller cash session in this implementation.
