<?php

namespace App\Command;

use App\Applications\PricerApp\PriceAction;
use App\Helpers\Services\Redis;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:import-currency-rates',
    description: 'Importe les taux de change depuis CurrencyAPI',
)]
class FetchPriceCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private PriceAction $priceAction,
        private Redis $redis,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->priceAction->handlePriceUpdate();
        $this->em->flush();
        $this->redis->commitQueue();
        $output->writeln('<info>Données enregistrées avec succès.</info>');

        return Command::SUCCESS;
    }
}
