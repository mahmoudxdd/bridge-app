-- Exemples d'opérations suivant les règles BCT
-- Bureau de change ID: 1234
-- Période: Juillet 2024 (072024)

-- Supprimer les opérations existantes pour ce bureau et cette période
DELETE FROM operations WHERE bureau_id = 1234 AND DATE_FORMAT(operation_date, '%m%Y') = '072024';

-- Opération A0 - Achat de devises auprès d'un voyageur non-résident
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate, 
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, purchase_voucher_number, created_at
) VALUES (
    1234, 'A0', '840', 1000.000, 3.100000, 3100.000,
    '2024-07-15 14:30:52', 'CAISSIER001', 'E',
    'P1234567', 'MARTIN', 'JEAN', 'FR',
    '250', '1', '0510',
    '100*5+50*10', 'A001051', NOW()
);

-- Opération V0 - Vente de devises à un client (allocation touristique)
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, sale_voucher_ia, created_at
) VALUES (
    1234, 'V0', '978', 500.000, 3.450000, 1725.000,
    '2024-07-15 14:45:30', 'CAISSIER001', 'C',
    '12345678901', 'AHMED', 'MOHAMED', 'TN',
    '788', '9', '5110',
    '50*10', 'V009051', NOW()
);

-- Opération A1 - Encaissement depuis compte bancaire
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, authorized_intermediary_for_domiciliation,
    account_withdrawal_voucher, currency_denominations, created_at
) VALUES (
    1234, 'A1', '978', 2000.000, 3.250000, 6500.000,
    '2024-07-16 09:15:20', 'CAISSIER002', 'S',
    '1234567890123', 'SOCIETE EXEMPLE', '', 'TN',
    '788', 'BANQUE001', 'RET123456', '200*10', NOW()
);

-- Opération V1 - Versement dans compte bancaire
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, authorized_intermediary_for_domiciliation,
    deposit_voucher_ia, currency_denominations, created_at
) VALUES (
    1234, 'V1', '840', 800.000, 3.150000, 2520.000,
    '2024-07-16 11:30:45', 'CAISSIER002', 'E',
    'P9876543', 'SMITH', 'JOHN', 'US',
    '840', 'BANQUE002', 'DEP789012', '100*8', NOW()
);

-- Opération A0 avec montant >= 20000 TND (nécessite déclaration douane)
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, purchase_voucher_number, customs_declaration_number,
    customs_declaration_date, created_at
) VALUES (
    1234, 'A0', '978', 7000.000, 3.200000, 22400.000,
    '2024-07-17 16:20:15', 'CAISSIER003', 'E',
    'P5555555', 'JOHNSON', 'ROBERT', 'GB',
    '826', '1', '0510',
    '500*14', 'A002052', 'D123456789', '17072024', NOW()
);

-- Opération V0 avec autorisation BCT (nature code 11)
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, sale_voucher_ia, bct_authorization_number,
    bct_authorization_date, created_at
) VALUES (
    1234, 'V0', '840', 3000.000, 3.100000, 9300.000,
    '2024-07-18 10:45:30', 'CAISSIER001', 'C',
    '98765432109', 'TRABELSI', 'FATMA', 'TN',
    '788', '11', '5210',
    '100*30', 'V011053', 'BCT2024001', '15072024', NOW()
);

-- Opération A0 avec mission/stage (nature code 6)
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, purchase_voucher_number, mission_order_number,
    mission_order_date, created_at
) VALUES (
    1234, 'A0', '978', 1500.000, 3.250000, 4875.000,
    '2024-07-19 14:15:00', 'CAISSIER002', 'C',
    '11122233344', 'GHARBI', 'MOHAMED', 'TN',
    '788', '6', '0610',
    '100*15', 'A003054', 'MISSION001', '18072024', NOW()
);
