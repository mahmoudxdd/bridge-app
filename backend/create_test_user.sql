INSERT INTO users (username, email, roles, password, first_name, last_name, is_active, created_at, bureau_id)
VALUES (
    'admin',
    'admin@test.com',
    JSON_ARRAY('ROLE_ADMIN'),
    '$2y$13$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Admin',
    'Test',
    1,
    NOW(),
    15
);
