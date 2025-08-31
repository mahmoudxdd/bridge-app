-- Exemples d'opérations conformes aux nouvelles règles BCT 2025
-- Bureau de change ID: 1234
-- Période: Juillet 2024 (072024)
-- Format ENTÊTE: E + 4 chiffres bureau + 6 chiffres période + 18 chiffres solde + 5 chiffres nb opérations
-- Format DÉTAILS: D + tous les champs obligatoires selon le type d'opération

-- Supprimer les opérations existantes pour ce bureau et cette période
DELETE FROM operations WHERE bureau_id = 1234 AND DATE_FORMAT(operation_date, '%m%Y') = '072024';

-- OPÉRATION 1: A0 - Achat USD auprès voyageur non-résident français
-- Format ENTÊTE: E123407202400000000047856.34000008
-- Format DÉTAILS: D|1234|CAISSIER01|15072024143052|000000000001000.000|840|100*10+|3.150000|000000000003150.000|A0|1|0510|E|AB1234567|MARTIN|JEAN|250|250|BCH240715001
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate, 
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, purchase_voucher_number, created_at
) VALUES (
    1234, 'A0', '840', '000000000001000.000', '3.150000', '000000000003150.000',
    '2024-07-15 14:30:52', 'CAISSIER01', 'E',
    'AB1234567', 'MARTIN', 'JEAN', '250',
    '250', '1', '0510',
    '100*10+', 'BCH240715001', NOW()
);

-- OPÉRATION 2: V0 - Vente EUR allocation touristique à résident tunisien
-- CVD = 1725 TND < 5000 TND donc pas d'infos client obligatoires
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, sale_voucher_ia, created_at
) VALUES (
    1234, 'V0', '978', '000000000000500.000', '3.450000', '000000000001725.000',
    '2024-07-15 16:15:30', 'CAISSIER01', 'C',
    '12345678', 'BEN AHMED', 'MOHAMED', '788',
    '788', '9', '0510',
    '100*5+', 'BVT240715001', NOW()
);

-- OPÉRATION 3: A0 - Achat EUR reliquat allocation (code nature 3)
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, purchase_voucher_number, created_at
) VALUES (
    1234, 'A0', '978', '000000000000800.000', '3.420000', '000000000002736.000',
    '2024-07-16 10:22:15', 'CAISSIER02', 'C',
    '87654321', 'JEMLI', 'FATMA', '788',
    '788', '3', '0510',
    '200*4+', 'BCH240716001', NOW()
);

-- OPÉRATION 4: V1 - Versement USD dans compte bancaire
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, authorized_intermediary_for_domiciliation,
    deposit_voucher_ia, currency_denominations, created_at
) VALUES (
    1234, 'V1', '840', '000000000000500.000', NULL, NULL,
    '2024-07-16 15:45:00', 'CAISSIER01', 'S',
    'BUREAU1234', 'COMPTE BUREAU', '', '788',
    '788', 'I0012',
    'BVR240716001', '100*5+', NOW()
);

-- OPÉRATION 5: V0 - Vente EUR frais mission (code nature 10)
-- CVD = 3460 TND < 5000 TND donc pas d'infos client obligatoires
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, sale_voucher_ia, mission_order_number, mission_order_date, created_at
) VALUES (
    1234, 'V0', '978', '000000000001000.000', '3.460000', '000000000003460.000',
    '2024-07-17 09:30:45', 'CAISSIER02', 'C',
    '11223344', 'TRABELSI', 'AHMED', '788',
    '788', '10', '0610',
    '500*2+', 'BVT240717001', 'MISSION001', '16072024', NOW()
);

-- OPÉRATION 6: A0 - Achat USD important avec déclaration douane (CVD >= 20000 TND)
-- Code nature 1 + CVD >= 20000 TND = déclaration douane obligatoire
-- CVD > 5000 TND = infos client obligatoires
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, operation_nature_code_av, operation_nature_code_bp,
    currency_denominations, purchase_voucher_number, customs_declaration_number,
    customs_declaration_date, created_at
) VALUES (
    1234, 'A0', '840', '000000000007000.000', '3.165000', '000000000022155.000',
    '2024-07-18 11:15:30', 'CAISSIER01', 'E',
    'P9876543', 'SCHMIDT', 'HANS', '276',
    '276', '1', '0510',
    '500*14+', 'BCH240718001', 'D123456789', '18072024', NOW()
);

-- OPÉRATION 7: A1 - Encaissement EUR depuis compte bancaire
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, authorized_intermediary_for_domiciliation,
    account_withdrawal_voucher, currency_denominations, created_at
) VALUES (
    1234, 'A1', '978', '000000000000300.000', NULL, NULL,
    '2024-07-19 14:20:00', 'CAISSIER02', 'S',
    'BUREAU1234', 'COMPTE BUREAU', '', '788',
    '788', 'I0012',
    'BCR240719001', '100*3+', NOW()
);

-- OPÉRATION 8: V3 - Émission vers autre bureau (même propriétaire)
INSERT INTO operations (
    bureau_id, operation_type, currency_code, currency_amount, exchange_rate,
    dinar_counter_value, operation_date, cashier_id, client_identifier_type,
    client_identifier_code, client_last_name, client_first_name, client_nationality,
    country_of_origin_code, currency_denominations, created_at
) VALUES (
    1234, 'V3', '978', '000000000000200.000', NULL, NULL,
    '2024-07-20 16:00:00', 'CAISSIER01', 'S',
    'BUREAU1235', 'BUREAU 1235', '', '788',
    '788', '100*2+', NOW()
);
