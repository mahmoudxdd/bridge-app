<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Bureau;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

class AuthenticationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private JWTTokenManagerInterface $jwtManager
    ) {
    }

    public function authenticate(string $username, string $password, bool $rememberMe = false): array
    {
        $user = $this->entityManager->getRepository(User::class)
            ->findOneBy(['username' => $username]);

        if (!$user) {
            throw new UserNotFoundException('Nom d\'utilisateur ou mot de passe incorrect.');
        }

        if (!$user->isActive()) {
            throw new \Exception('Compte utilisateur désactivé.');
        }

        if (!$this->passwordHasher->isPasswordValid($user, $password)) {
            throw new UserNotFoundException('Nom d\'utilisateur ou mot de passe incorrect.');
        }

        // Update last login (optionnel - peut être retiré pour plus de confidentialité)
        $user->setLastLoginAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        // Generate JWT token avec durée variable selon "Remember Me"
        // Le token n'est PAS sauvegardé côté serveur - session persistante côté client
        $expiresIn = $rememberMe ? (30 * 24 * 60 * 60) : 7200; // 30 jours si "Remember Me", sinon 2 heures

        // Créer le token standard (la durée sera gérée côté client)
        $token = $this->jwtManager->create($user);

        return [
            'token' => $token,
            'expiresIn' => $expiresIn,
            'tokenType' => 'Bearer',
            'rememberMe' => $rememberMe,
            'user' => [
                'id' => $user->getId(),
                'username' => $user->getUsername(),
                'email' => $user->getEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'fullName' => $user->getFullName(),
                'roles' => $user->getRoles(),
                'bureau' => $user->getBureau() ? [
                    'id' => $user->getBureau()->getId(),
                    'code' => $user->getBureau()->getCode(),
                    'name' => $user->getBureau()->getName(),
                ] : null,
                'lastLoginAt' => $user->getLastLoginAt()?->format('Y-m-d H:i:s'),
            ]
        ];
    }

    public function createUser(array $userData, Bureau $bureau): User
    {
        $user = new User();
        $user->setUsername($userData['username']);
        $user->setEmail($userData['email']);
        $user->setFirstName($userData['firstName']);
        $user->setLastName($userData['lastName']);
        $user->setBureau($bureau);

        if (isset($userData['phone'])) {
            $user->setPhone($userData['phone']);
        }

        // Set roles based on user type
        $roles = ['ROLE_USER'];
        if (isset($userData['roles']) && is_array($userData['roles'])) {
            $roles = array_merge($roles, $userData['roles']);
        }
        $user->setRoles($roles);

        // Hash password
        $hashedPassword = $this->passwordHasher->hashPassword($user, $userData['password']);
        $user->setPassword($hashedPassword);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    public function createBureau(array $bureauData): Bureau
    {
        $bureau = new Bureau();
        $bureau->setCode($bureauData['code']);
        $bureau->setName($bureauData['name']);
        $bureau->setLicenseNumber($bureauData['licenseNumber']);
        $bureau->setAddress($bureauData['address']);
        $bureau->setCity($bureauData['city']);

        if (isset($bureauData['postalCode'])) {
            $bureau->setPostalCode($bureauData['postalCode']);
        }

        if (isset($bureauData['phone'])) {
            $bureau->setPhone($bureauData['phone']);
        }

        if (isset($bureauData['fax'])) {
            $bureau->setFax($bureauData['fax']);
        }

        if (isset($bureauData['email'])) {
            $bureau->setEmail($bureauData['email']);
        }

        if (isset($bureauData['managerName'])) {
            $bureau->setManagerName($bureauData['managerName']);
        }

        if (isset($bureauData['managerPhone'])) {
            $bureau->setManagerPhone($bureauData['managerPhone']);
        }

        if (isset($bureauData['licenseExpiryDate'])) {
            $bureau->setLicenseExpiryDate(new \DateTimeImmutable($bureauData['licenseExpiryDate']));
        }

        $this->entityManager->persist($bureau);
        $this->entityManager->flush();

        return $bureau;
    }

    public function changePassword(User $user, string $newPassword): void
    {
        $hashedPassword = $this->passwordHasher->hashPassword($user, $newPassword);
        $user->setPassword($hashedPassword);
        
        $this->entityManager->flush();
    }

    public function validateToken(string $token): ?User
    {
        try {
            // Validation du token JWT sans stockage côté serveur
            $payload = $this->jwtManager->parse($token);
            $username = $payload['username'] ?? null;

            if (!$username) {
                return null;
            }

            // Vérifier que l'utilisateur existe toujours et est actif
            $user = $this->entityManager->getRepository(User::class)
                ->findOneBy(['username' => $username]);

            if (!$user || !$user->isActive()) {
                return null;
            }

            // Pas de mise à jour de session côté serveur - session temporaire uniquement
            return $user;
        } catch (\Exception $e) {
            // Token expiré ou invalide - pas de stockage d'erreur côté serveur
            return null;
        }
    }

    public function refreshToken(User $user): array
    {
        // Générer un nouveau token persistant sans stockage côté serveur
        $token = $this->jwtManager->create($user);

        return [
            'token' => $token,
            'expiresIn' => 7200, // 2 heures
            'tokenType' => 'Bearer'
        ];
    }

    public function logout(): array
    {
        // Pour une session temporaire, le logout se fait uniquement côté client
        // Pas de blacklist ou stockage côté serveur
        return [
            'message' => 'Déconnexion réussie. Supprimez le token côté client.',
            'success' => true
        ];
    }
}
