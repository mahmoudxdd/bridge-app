<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Bureau;
use App\Service\AuthenticationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

#[Route('/api/auth')]
class AuthController extends AbstractController
{
    public function __construct(
        private AuthenticationService $authService,
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('/login', name: 'auth_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data || !isset($data['username']) || !isset($data['password'])) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Nom d\'utilisateur et mot de passe requis.',
                    'errors' => [
                        'username' => 'Le nom d\'utilisateur est obligatoire.',
                        'password' => 'Le mot de passe est obligatoire.'
                    ]
                ], Response::HTTP_BAD_REQUEST);
            }

            $username = trim($data['username']);
            $password = $data['password'];
            $rememberMe = isset($data['rememberMe']) ? (bool)$data['rememberMe'] : false;

            if (empty($username) || empty($password)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Nom d\'utilisateur et mot de passe ne peuvent pas être vides.',
                ], Response::HTTP_BAD_REQUEST);
            }

            $authResult = $this->authService->authenticate($username, $password, $rememberMe);

            return new JsonResponse([
                'success' => true,
                'message' => 'Connexion réussie.',
                'data' => $authResult
            ], Response::HTTP_OK);

        } catch (UserNotFoundException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Nom d\'utilisateur ou mot de passe incorrect.',
            ], Response::HTTP_UNAUTHORIZED);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/logout', name: 'auth_logout', methods: ['POST'])]
    public function logout(): JsonResponse
    {
        // Pour une session temporaire, le logout se fait uniquement côté client
        $result = $this->authService->logout();
        
        return new JsonResponse([
            'success' => true,
            'message' => $result['message']
        ], Response::HTTP_OK);
    }

    #[Route('/refresh', name: 'auth_refresh', methods: ['POST'])]
    public function refresh(): JsonResponse
    {
        try {
            /** @var User $user */
            $user = $this->getUser();
            
            if (!$user) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Token invalide ou expiré.',
                ], Response::HTTP_UNAUTHORIZED);
            }

            $tokenData = $this->authService->refreshToken($user);

            return new JsonResponse([
                'success' => true,
                'message' => 'Token rafraîchi avec succès.',
                'data' => $tokenData
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du rafraîchissement du token.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/me', name: 'auth_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        try {
            /** @var User $user */
            $user = $this->getUser();
            
            if (!$user) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Token invalide ou expiré.',
                ], Response::HTTP_UNAUTHORIZED);
            }

            return new JsonResponse([
                'success' => true,
                'data' => [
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
                ]
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la récupération des informations utilisateur.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/register/bureau', name: 'auth_register_bureau', methods: ['POST'])]
    public function registerBureau(Request $request): JsonResponse
    {
        try {
            // Seuls les admins de la banque centrale peuvent créer des bureaux
            /** @var User $currentUser */
            $currentUser = $this->getUser();
            
            if (!$currentUser || !$currentUser->isCentralBankAdmin()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès refusé. Seuls les administrateurs de la banque centrale peuvent créer des bureaux.',
                ], Response::HTTP_FORBIDDEN);
            }

            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données invalides.',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Validation des champs requis
            $requiredFields = ['code', 'name', 'licenseNumber', 'address', 'city'];
            $errors = [];

            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || empty(trim($data[$field]))) {
                    $errors[$field] = "Le champ {$field} est obligatoire.";
                }
            }

            if (!empty($errors)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données manquantes ou invalides.',
                    'errors' => $errors
                ], Response::HTTP_BAD_REQUEST);
            }

            $bureau = $this->authService->createBureau($data);

            return new JsonResponse([
                'success' => true,
                'message' => 'Bureau créé avec succès.',
                'data' => [
                    'bureau' => [
                        'id' => $bureau->getId(),
                        'code' => $bureau->getCode(),
                        'name' => $bureau->getName(),
                        'licenseNumber' => $bureau->getLicenseNumber(),
                        'address' => $bureau->getAddress(),
                        'city' => $bureau->getCity(),
                    ]
                ]
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la création du bureau: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/register/user', name: 'auth_register_user', methods: ['POST'])]
    public function registerUser(Request $request): JsonResponse
    {
        try {
            // Seuls les admins de la banque centrale peuvent créer des utilisateurs
            /** @var User $currentUser */
            $currentUser = $this->getUser();

            if (!$currentUser || !$currentUser->isCentralBankAdmin()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès refusé. Seuls les administrateurs de la banque centrale peuvent créer des comptes utilisateur.',
                ], Response::HTTP_FORBIDDEN);
            }

            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données invalides.',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Validation des champs requis
            $requiredFields = ['username', 'email', 'password', 'firstName', 'lastName', 'bureauId'];
            $errors = [];

            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || empty(trim($data[$field]))) {
                    $errors[$field] = "Le champ {$field} est obligatoire.";
                }
            }

            if (!empty($errors)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données manquantes ou invalides.',
                    'errors' => $errors
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier que le bureau existe
            $bureau = $this->entityManager->getRepository(Bureau::class)->find($data['bureauId']);
            if (!$bureau) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Bureau non trouvé.',
                ], Response::HTTP_BAD_REQUEST);
            }

            $user = $this->authService->createUser($data, $bureau);

            return new JsonResponse([
                'success' => true,
                'message' => 'Utilisateur créé avec succès.',
                'data' => [
                    'user' => [
                        'id' => $user->getId(),
                        'username' => $user->getUsername(),
                        'email' => $user->getEmail(),
                        'firstName' => $user->getFirstName(),
                        'lastName' => $user->getLastName(),
                        'fullName' => $user->getFullName(),
                        'roles' => $user->getRoles(),
                        'bureau' => [
                            'id' => $user->getBureau()->getId(),
                            'code' => $user->getBureau()->getCode(),
                            'name' => $user->getBureau()->getName(),
                        ]
                    ]
                ]
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la création de l\'utilisateur: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/bureaux', name: 'auth_bureaux_list', methods: ['GET'])]
    public function listBureaux(): JsonResponse
    {
        try {
            /** @var User $currentUser */
            $currentUser = $this->getUser();

            if (!$currentUser || !$currentUser->isCentralBankAdmin()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès refusé.',
                ], Response::HTTP_FORBIDDEN);
            }

            $bureaux = $this->entityManager->getRepository(Bureau::class)->findActiveBureaux();

            $bureauData = array_map(function(Bureau $bureau) {
                return [
                    'id' => $bureau->getId(),
                    'code' => $bureau->getCode(),
                    'name' => $bureau->getName(),
                    'licenseNumber' => $bureau->getLicenseNumber(),
                    'address' => $bureau->getAddress(),
                    'city' => $bureau->getCity(),
                    'phone' => $bureau->getPhone(),
                    'email' => $bureau->getEmail(),
                    'isActive' => $bureau->isActive(),
                    'createdAt' => $bureau->getCreatedAt()?->format('Y-m-d H:i:s'),
                ];
            }, $bureaux);

            return new JsonResponse([
                'success' => true,
                'data' => [
                    'bureaux' => $bureauData,
                    'total' => count($bureauData)
                ]
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la récupération des bureaux.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
