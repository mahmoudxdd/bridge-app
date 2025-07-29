<?php

namespace App\Applications\PricerApp\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('prices_channel')]
class PriceUpdateMessage
{
    public function __construct(
        public array $updatedPrices
    ) {
    }

}
