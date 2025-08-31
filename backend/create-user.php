<?php

require_once 'vendor/autoload.php';

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

// Bootstrap Symfony kernel
$kernel = new \App\Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();

/** @var EntityManagerInterface $entityManager */
$entityManager = $container->get('doctrine.orm.entity_manager');

/** @var UserPasswordHasherInterface $passwordHasher */
$passwordHasher = $container->get('security.user_password_hasher');

// Create new user
$user = new User();
$user->setUsername('admin');
$user->setEmail('admin@bureau.tn');
$user->setRoles(['ROLE_BUREAU_USER']);
$user->setIsActive(true);

// Hash the password
$hashedPassword = $passwordHasher->hashPassword($user, 'password123');
$user->setPassword($hashedPassword);

// Persist the user
$entityManager->persist($user);
$entityManager->flush();

echo "User 'admin' created successfully!\n";
echo "Username: admin\n";
echo "Password: password123\n";
echo "Email: admin@bureau.tn\n";
echo "Role: ROLE_BUREAU_USER\n";
