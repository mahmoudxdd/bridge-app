<?php

namespace App\Controller;

use App\Entity\User;
use App\Applications\AuthApp\Services\AuthenticationApplicationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Psr\Log\LoggerInterface;

#[Route('/api/auth')]
class AuthController extends AbstractController
{
    public function __construct(
        private readonly AuthenticationApplicationService $authApplicationService,
        private readonly LoggerInterface $logger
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

            // Déléguer à l'application service
            $authResult = $this->authApplicationService->authenticate($username, $password, $rememberMe);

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
            $this->logger->error('Erreur lors de la connexion', [
                'error' => $e->getMessage(),
                'username' => $data['username'] ?? 'unknown'
            ]);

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
        return new JsonResponse([
            'success' => true,
            'message' => 'Déconnexion réussie'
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

            // Pour JWT, le refresh se fait automatiquement côté client
            // Retourner les informations utilisateur actuelles
            $userProfile = $this->authApplicationService->getUserProfile($user);

            return new JsonResponse([
                'success' => true,
                'message' => 'Token rafraîchi avec succès.',
                'data' => $userProfile
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du rafraîchissement du token', [
                'error' => $e->getMessage(),
                'user_id' => $this->getUser()?->getId()
            ]);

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

            // Déléguer à l'application service
            $userProfile = $this->authApplicationService->getUserProfile($user);

            return new JsonResponse([
                'success' => true,
                'data' => [
                    'user' => $userProfile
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

            // TODO: Implémenter la création de bureau dans AuthenticationApplicationService
            return new JsonResponse([
                'success' => false,
                'message' => 'Fonctionnalité non encore implémentée dans l\'application service.',
            ], Response::HTTP_NOT_IMPLEMENTED);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la création du bureau', [
                'error' => $e->getMessage(),
                'user_id' => $this->getUser()?->getId()
            ]);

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
            /** @var User $currentUser */
            $currentUser = $this->getUser();

            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données invalides.',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Déléguer à l'application service
            $userData = $this->authApplicationService->registerUser($data, $currentUser);

            return new JsonResponse([
                'success' => true,
                'message' => 'Utilisateur créé avec succès.',
                'data' => [
                    'user' => $userData
                ]
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la création de l\'utilisateur', [
                'error' => $e->getMessage(),
                'user_id' => $this->getUser()?->getId()
            ]);

            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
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

            // TODO: Implémenter la liste des bureaux dans AuthenticationApplicationService
            return new JsonResponse([
                'success' => false,
                'message' => 'Fonctionnalité non encore implémentée dans l\'application service.',
            ], Response::HTTP_NOT_IMPLEMENTED);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des bureaux', [
                'error' => $e->getMessage(),
                'user_id' => $this->getUser()?->getId()
            ]);

            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la récupération des bureaux.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
