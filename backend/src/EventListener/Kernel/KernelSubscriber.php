<?php

namespace App\EventListener\Kernel;

use App\Helpers\Services\ErrorTranslator;
use App\Helpers\Services\ResponsesGenerator;
use App\Helpers\Utilities\ExceptionsAdapter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class KernelSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private ResponsesGenerator $responsesGenerator,
        private ErrorTranslator $errorTranslator,
    ) {
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', -100],
            KernelEvents::TERMINATE => ['onTerminate', -100],
        ];
    }

    public function onKernelException(ExceptionEvent $event)
    {
        $exception = $event->getThrowable();
        $error = ExceptionsAdapter::adapt($exception);
        if ($error) {
            if ($error->messageCode) {
                $translatedMessage = $this->errorTranslator->translate($error->messageCode);
                $error->message = $translatedMessage;
            }
            $response = $this->responsesGenerator->createErrorResponse($error);
            $event->setResponse($response);
        }
    }

    public function onTerminate(TerminateEvent $event)
    {
    }
}
