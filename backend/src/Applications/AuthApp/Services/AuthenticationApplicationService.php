<?php

namespace App\Applications\AuthApp\Services;

use App\Entity\User;
use App\Entity\Bureau;
use App\Repository\UserRepository;
use App\Repository\BureauRepository;
use App\Service\AuthenticationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Psr\Log\LoggerInterface;

class AuthenticationApplicationService
{
    public function __construct(
        private readonly AuthenticationService $authService,
        private readonly UserRepository $userRepository,
        private readonly BureauRepository $bureauRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Authentifie un utilisateur
     */
    public function authenticate(string $username, string $password, bool $rememberMe = false): array
    {
        return $this->authService->authenticate($username, $password, $rememberMe);
    }

    /**
     * Enregistre un nouvel utilisateur
     */
    public function registerUser(array $userData, User $currentUser): array
    {
        // Vérifier les permissions
        if (!$currentUser->isCentralBankAdmin()) {
            throw new \Exception('Accès refusé. Seuls les administrateurs de la banque centrale peuvent créer des comptes utilisateur.');
        }

        // Valider les données requises
        $requiredFields = ['username', 'email', 'password', 'roles'];
        foreach ($requiredFields as $field) {
            if (!isset($userData[$field]) || empty($userData[$field])) {
                throw new \Exception("Le champ '{$field}' est requis.");
            }
        }

        // Vérifier si l'utilisateur existe déjà
        if ($this->userRepository->findOneBy(['username' => $userData['username']])) {
            throw new \Exception('Ce nom d\'utilisateur existe déjà.');
        }

        if ($this->userRepository->findOneBy(['email' => $userData['email']])) {
            throw new \Exception('Cette adresse email est déjà utilisée.');
        }

        // Créer le nouvel utilisateur
        $user = new User();
        $user->setUsername($userData['username'])
             ->setEmail($userData['email'])
             ->setRoles($userData['roles']);

        // Hasher le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, $userData['password']);
        $user->setPassword($hashedPassword);

        // Associer au bureau si spécifié
        if (isset($userData['bureau_id']) && !empty($userData['bureau_id'])) {
            $bureau = $this->bureauRepository->find($userData['bureau_id']);
            if (!$bureau) {
                throw new \Exception('Bureau non trouvé.');
            }
            $user->setBureau($bureau);
        }

        // Valider l'entité
        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            throw new \Exception('Erreurs de validation: ' . implode(', ', $errorMessages));
        }

        // Sauvegarder
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->logger->info('Nouvel utilisateur créé', [
            'user_id' => $user->getId(),
            'username' => $user->getUsername(),
            'created_by' => $currentUser->getId()
        ]);

        return [
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
            'bureau' => $user->getBureau() ? [
                'id' => $user->getBureau()->getId(),
                'name' => $user->getBureau()->getName(),
                'code' => $user->getBureau()->getCode()
            ] : null,
            'created_at' => $user->getCreatedAt()->format('Y-m-d H:i:s')
        ];
    }

    /**
     * Met à jour le profil d'un utilisateur
     */
    public function updateProfile(User $user, array $profileData): array
    {
        $allowedFields = ['email', 'first_name', 'last_name'];
        
        foreach ($allowedFields as $field) {
            if (isset($profileData[$field])) {
                $setter = 'set' . ucfirst(str_replace('_', '', ucwords($field, '_')));
                if (method_exists($user, $setter)) {
                    $user->$setter($profileData[$field]);
                }
            }
        }

        // Valider les changements
        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            throw new \Exception('Erreurs de validation: ' . implode(', ', $errorMessages));
        }

        $this->entityManager->flush();

        return [
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
            'first_name' => $user->getFirstName(),
            'last_name' => $user->getLastName(),
            'updated_at' => (new \DateTime())->format('Y-m-d H:i:s')
        ];
    }

    /**
     * Change le mot de passe d'un utilisateur
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        // Vérifier le mot de passe actuel
        if (!$this->passwordHasher->isPasswordValid($user, $currentPassword)) {
            throw new \Exception('Mot de passe actuel incorrect.');
        }

        // Valider le nouveau mot de passe
        if (strlen($newPassword) < 8) {
            throw new \Exception('Le nouveau mot de passe doit contenir au moins 8 caractères.');
        }

        // Hasher et sauvegarder le nouveau mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, $newPassword);
        $user->setPassword($hashedPassword);

        $this->entityManager->flush();

        $this->logger->info('Mot de passe changé', [
            'user_id' => $user->getId(),
            'username' => $user->getUsername()
        ]);
    }

    /**
     * Vérifie si un utilisateur peut accéder à un bureau
     */
    public function canUserAccessBureau(User $user, Bureau $bureau): bool
    {
        // Admin central peut accéder à tous les bureaux
        if (in_array('ROLE_CENTRAL_BANK_ADMIN', $user->getRoles())) {
            return true;
        }

        // Admin de bureau peut accéder à son bureau
        if (in_array('ROLE_BUREAU_ADMIN', $user->getRoles())) {
            return $user->getBureau() && $user->getBureau()->getId() === $bureau->getId();
        }

        // Utilisateur normal peut accéder à son bureau
        return $user->getBureau() && $user->getBureau()->getId() === $bureau->getId();
    }

    /**
     * Récupère les informations du profil utilisateur
     */
    public function getUserProfile(User $user): array
    {
        return [
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
            'first_name' => $user->getFirstName(),
            'last_name' => $user->getLastName(),
            'roles' => $user->getRoles(),
            'bureau' => $user->getBureau() ? [
                'id' => $user->getBureau()->getId(),
                'name' => $user->getBureau()->getName(),
                'code' => $user->getBureau()->getCode()
            ] : null,
            'created_at' => $user->getCreatedAt()->format('Y-m-d H:i:s'),
            'last_login' => $user->getLastLogin()?->format('Y-m-d H:i:s')
        ];
    }
}
