<?php

namespace App\Applications\PricerApp;

use App\Applications\PricerApp\Message\PriceUpdateMessage;
use App\Helpers\Services\HttpClient\ReferenceRateHttpClient;
use App\Helpers\Services\Redis;
use App\Helpers\Utilities\ConversionRateFormulas;
use App\Models\DTOs\Messenger\PriceDTO;
use Symfony\Component\Messenger\MessageBusInterface;

class PriceAction
{
    public function __construct(
        private readonly ReferenceRateHttpClient $httpClient,
        private Redis $redisPriceService,
        private MessageBusInterface $bus,
    ) {
    }

    public function handlePriceUpdate(
        string $quoteCurrency = 'USD',
        bool $reverseCompute = false,
    ) {
        $updatedPrices = [];
        
        // Exemple de devises de base pour les tests
        $baseCurrenciesIso = ['EUR', 'GBP', 'JPY', 'CAD'];
        
        try {
            $data = $this->httpClient->getRates($quoteCurrency, implode(',', $baseCurrenciesIso));
            
            foreach ($data['data'] as $baseCurrencyIso => $rateData) {
                if ($reverseCompute) {
                    $rateData['value'] = ConversionRateFormulas::computeReverseRate(
                        $rateData['value'],
                        1
                    );
                }
                
                // Ajouter le prix aux données mises à jour
                $updatedPrices[] = new PriceDTO(
                    $baseCurrencyIso,
                    $quoteCurrency,
                    $rateData['value'],
                    new \DateTimeImmutable()
                );
            }
            
            if (!empty($updatedPrices)) {
                $this->redisPriceService->publishPricesUpdate($updatedPrices);
                $this->bus->dispatch(new PriceUpdateMessage($updatedPrices));
            }
        } catch (\Exception $e) {
            // Log l'erreur ou la gérer selon vos besoins
            error_log("Erreur lors de la mise à jour des prix: " . $e->getMessage());
        }
    }
}
