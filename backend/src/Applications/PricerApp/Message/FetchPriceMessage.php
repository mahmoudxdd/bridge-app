<?php

namespace App\Applications\PricerApp\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('pricer')]
class FetchPriceMessage
{

}
