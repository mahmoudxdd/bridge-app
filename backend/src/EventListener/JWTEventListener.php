<?php

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class JWTEventListener
{
    public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
    {
        $data = $event->getData();
        $user = $event->getUser();

        // Ajouter des informations supplémentaires à la réponse de succès
        $data['success'] = true;
        $data['message'] = 'Connexion réussie.';
        $data['expiresIn'] = 7200; // 2 heures
        $data['tokenType'] = 'Bearer';
        
        if ($user) {
            $data['user'] = [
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
            ];
        }

        $event->setData($data);
    }

    public function onAuthenticationFailure(AuthenticationFailureEvent $event): void
    {
        $response = new JsonResponse([
            'success' => false,
            'message' => 'Nom d\'utilisateur ou mot de passe incorrect.',
            'error' => 'authentication_failed'
        ], Response::HTTP_UNAUTHORIZED);

        $event->setResponse($response);
    }

    public function onJWTInvalid(JWTInvalidEvent $event): void
    {
        $response = new JsonResponse([
            'success' => false,
            'message' => 'Token JWT invalide.',
            'error' => 'invalid_token'
        ], Response::HTTP_UNAUTHORIZED);

        $event->setResponse($response);
    }

    public function onJWTNotFound(JWTNotFoundEvent $event): void
    {
        $response = new JsonResponse([
            'success' => false,
            'message' => 'Token JWT manquant. Veuillez vous connecter.',
            'error' => 'missing_token'
        ], Response::HTTP_UNAUTHORIZED);

        $event->setResponse($response);
    }

    public function onJWTExpired(JWTExpiredEvent $event): void
    {
        $response = new JsonResponse([
            'success' => false,
            'message' => 'Token JWT expiré. Veuillez vous reconnecter.',
            'error' => 'expired_token'
        ], Response::HTTP_UNAUTHORIZED);

        $event->setResponse($response);
    }
}
