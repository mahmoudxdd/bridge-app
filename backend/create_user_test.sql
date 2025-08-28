INSERT INTO users (username, email, roles, password, first_name, last_name, is_active, created_at, bureau_id) 
VALUES (
    'testuser', 
    'test@bureauchange.tn', 
    JSON_ARRAY('ROLE_USER'), 
    '$2y$13$uxJp6gIcaBy1LAPNUmNnKuQFKd6TqgxjY2vGicpKGq9Bl60L38dHm', 
    'Utilisateur', 
    'Test', 
    1, 
    NOW(), 
    15
);
