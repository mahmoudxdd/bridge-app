<?php

namespace App\Applications\FileValidationApp\Parsers;

interface FileParserInterface
{
    /**
     * Parse un fichier et retourne les données structurées
     * 
     * @param string $filePath Chemin vers le fichier à parser
     * @return array|null Données parsées ou null en cas d'erreur
     */
    public function parse(string $filePath): ?array;

    /**
     * Vérifie si le fichier peut être parsé par ce parser
     * 
     * @param string $filePath Chemin vers le fichier
     * @return bool True si le fichier peut être parsé
     */
    public function canParse(string $filePath): bool;

    /**
     * Retourne les types de fichiers supportés par ce parser
     * 
     * @return array Liste des extensions supportées
     */
    public function getSupportedTypes(): array;
}
