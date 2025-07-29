<?php

namespace App\Helpers\Services;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

class ErrorTranslator
{
    public function __construct(
        private TranslatorInterface $translator,
        private RequestStack $requestStack,
    ) {}

    public function translate(string $message, array $parameters = [], ?string $domain = 'errors'): string
    {
        $lang = $this->requestStack->getCurrentRequest()->headers->get('Accept-Language');
        // The translator will automatically use the current locale from the request
        $message = $this->translator->trans($message, $parameters,$domain,$lang);
        return $message;
    }

    public function getCurrentLocale(): string
    {
        return $this->requestStack->getCurrentRequest()->getLocale();
    }
}
