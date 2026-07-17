<?php

namespace App\Helpers\Utilities;

use App\Repository\BureauRepository;

class BureauCodeGenerator
{
    public function __construct(
        private readonly BureauRepository $bureauRepository
    ) {}

    /**
     * Génère un code de bureau unique à partir du nom (ex: "Bureau Tunis Centre" -> "BTC-002")
     */
    public function generateUniqueCode(string $bureauName): string
    {
        $initials = strtoupper(implode('', array_map(
            static fn (string $word) => $word[0] ?? '',
            explode(' ', trim($bureauName))
        )));

        $suffix = 1;
        do {
            $candidate = sprintf('%s-%03d', $initials, $suffix);
            $exists = $this->bureauRepository->findByCode($candidate) !== null;
            $suffix++;
        } while ($exists);

        return $candidate;
    }
}
