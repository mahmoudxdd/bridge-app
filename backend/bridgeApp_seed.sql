-- Demo seed data for an existing Bridge schema.
-- Select bridgeApp in phpMyAdmin before importing this file.
-- Demo login: demo_user / password123. Change this password before real use.
-- The sample client and exchange records are fictitious.

START TRANSACTION;

INSERT INTO bureaux (
    code,
    name,
    license_number,
    address,
    city,
    postal_code,
    phone,
    email,
    manager_name,
    is_active,
    created_at
)
SELECT
    '1234',
    'Bureau de Change Demo',
    'DEMO-LIC-001',
    '123 Avenue Habib Bourguiba',
    'Tunis',
    '1000',
    '+216 71 000 000',
    'demo-bureau@example.test',
    'Demo Manager',
    1,
    NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM bureaux WHERE code = '1234'
);

SET @demo_bureau_id = (
    SELECT id FROM bureaux WHERE code = '1234' LIMIT 1
);

INSERT INTO users (
    bureau_id,
    username,
    email,
    roles,
    password,
    first_name,
    last_name,
    is_active,
    created_at
)
SELECT
    @demo_bureau_id,
    'demo_user',
    'demo-user@example.test',
    '["ROLE_BUREAU_USER"]',
    '$2y$13$qlzKpgZnMKWQ9sEAbVdNcuT6971D0gPKp5oboDVF.Fbn0J7lyXKB.',
    'Demo',
    'User',
    1,
    NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE username = 'demo_user'
);

SET @demo_user_id = (
    SELECT id FROM users WHERE username = 'demo_user' LIMIT 1
);

INSERT INTO monthly_declarations (
    bureau_id,
    declaration_period,
    bureau_code,
    month,
    year,
    status,
    total_operations,
    total_achats,
    total_ventes,
    total_amount_achats,
    total_amount_ventes,
    date_creation,
    created_at
)
SELECT
    @demo_bureau_id,
    '11/2026',
    '1234',
    11,
    2026,
    'BROUILLON',
    2,
    1,
    1,
    3450.000,
    1550.000,
    NOW(),
    NOW()
WHERE NOT EXISTS (
    SELECT 1
    FROM monthly_declarations
    WHERE bureau_id = @demo_bureau_id
      AND month = 11
      AND year = 2026
);

SET @demo_declaration_id = (
    SELECT id
    FROM monthly_declarations
    WHERE bureau_id = @demo_bureau_id
      AND month = 11
      AND year = 2026
    LIMIT 1
);

INSERT INTO operations (
    bureau_id,
    monthly_declaration_id,
    operation_type,
    currency_code,
    currency_amount,
    exchange_rate,
    dinar_counter_value,
    operation_date,
    cashier_id,
    client_identifier_type,
    client_identifier_code,
    client_last_name,
    client_first_name,
    client_nationality,
    country_of_origin_code,
    operation_nature_code_av,
    currency_denominations,
    purchase_voucher_number,
    transaction_reference,
    header_record_type,
    header_office_id,
    header_declaration_period,
    header_counter_value_dinars,
    header_number_of_entries,
    detail_record_type,
    created_at
)
SELECT
    @demo_bureau_id,
    @demo_declaration_id,
    'A0',
    '978',
    1000.000,
    3.450000,
    3450.000,
    '2026-11-06 10:30:00',
    'CASH001',
    '1',
    '00000001',
    'Demo',
    'Client One',
    'TN',
    'TN',
    '1',
    '100*10',
    'DEMO-ACH-001',
    'DEMO-202611-001',
    'E',
    '1234',
    '112026',
    5000.00,
    2,
    'D',
    NOW()
WHERE NOT EXISTS (
    SELECT 1
    FROM operations
    WHERE transaction_reference = 'DEMO-202611-001'
);

INSERT INTO operations (
    bureau_id,
    monthly_declaration_id,
    operation_type,
    currency_code,
    currency_amount,
    exchange_rate,
    dinar_counter_value,
    operation_date,
    cashier_id,
    client_identifier_type,
    client_identifier_code,
    client_last_name,
    client_first_name,
    client_nationality,
    country_of_origin_code,
    operation_nature_code_av,
    currency_denominations,
    sale_voucher_ia,
    transaction_reference,
    header_record_type,
    header_office_id,
    header_declaration_period,
    header_counter_value_dinars,
    header_number_of_entries,
    detail_record_type,
    created_at
)
SELECT
    @demo_bureau_id,
    @demo_declaration_id,
    'V0',
    '840',
    500.000,
    3.100000,
    1550.000,
    '2026-11-07 11:15:00',
    'CASH001',
    '1',
    '00000002',
    'Demo',
    'Client Two',
    'TN',
    'TN',
    '8',
    '100*5',
    'DEMO-VEN-001',
    'DEMO-202611-002',
    'E',
    '1234',
    '112026',
    5000.00,
    2,
    'D',
    NOW()
WHERE NOT EXISTS (
    SELECT 1
    FROM operations
    WHERE transaction_reference = 'DEMO-202611-002'
);

COMMIT;
