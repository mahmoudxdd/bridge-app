<?php

namespace App\Helpers\Services;

use App\Models\DTOs\StandardErrorDTO;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\SerializerInterface;

class ResponsesGenerator
{
    public const ERP_ERROR_TEMPLATE = 'ERP_ERROR';
    private ?array $redirect = null;

    public function __construct(
        private SerializerInterface $serializer,
    ) {
    }

    public function createResponse($data, $status = Response::HTTP_OK, array $context = []): Response
    {
        $defaultContext = [];
        if (!key_exists(AbstractObjectNormalizer::ENABLE_MAX_DEPTH, $context)) {
            $defaultContext[AbstractObjectNormalizer::ENABLE_MAX_DEPTH] = true;
        }
        if (!key_exists(AbstractNormalizer::CIRCULAR_REFERENCE_HANDLER, $context)) {
            $defaultContext[AbstractNormalizer::CIRCULAR_REFERENCE_HANDLER] = function ($object) {
                return $object->getId();
            };
        }
        $response = new Response();
        $response->setContent(
            $this->serializer->serialize($data, 'json', $context
            )
        );
        $response->setStatusCode($status);
        $response->headers->set('Content-Type', 'application/json');

        return $response;
    }

    public function createErrorResponse(
        StandardErrorDTO $error,
    ): Response {
        $errorData = [
            'status' => 'error',
            'message' => $error->message,
            'code' => $error->httpCode,
            'data' => $error->data,
            'errorCode' => $error->errorCode,
        ];

        return $this->createResponse($errorData, $error->httpCode);
    }

    public function setRedirect(string $url, int $statusCode = Response::HTTP_FOUND): void
    {
        $this->redirect = ['url' => $url, 'statusCode' => $statusCode];
    }

    public function getRedirect()
    {
        return $this->redirect && key_exists('url', $this->redirect) ? new RedirectResponse($this->redirect['url']) : null;
    }
}
