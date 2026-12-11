<?php

declare(strict_types=1);

namespace Plateformweb\ItTools\Api;

use Plateformweb\ItTools\Model\ProcessedFile;

/**
 * Formulaires CERFA remplissables (`/api/v1/cerfa`).
 */
final class CerfaApi extends AbstractApi
{
    /**
     * Catalogue des CERFA disponibles, sous la cle `available` (`cerfaId`, `intitule`, `categories`, `status`).
     * `status` vaut `ready` (libelles et positions etablis) ou `degraded` (utilisable, libelles incomplets).
     *
     * @return array<array-key, mixed>
     */
    public function catalog(): array
    {
        return $this->client->requestJson('GET', '/api/v1/cerfa');
    }

    /**
     * Champs dans l'ordre de lecture : `name` (cle a utiliser), `altName` (libelle a afficher), `type`, `options`,
     * `labelConfidence` (`verified`, `suggested` ou `unknown`), `hint`, `section` et `page`.
     *
     * @return array<array-key, mixed>
     */
    public function fields(string $cerfaId): array
    {
        return $this->client->requestJson('GET', sprintf('/api/v1/cerfa/%s/fields', self::segment($cerfaId)));
    }

    /**
     * Description complete du formulaire pour construire une interface de saisie : pour chaque champ `key` (a
     * utiliser dans `data`), `type` (`text`, `checkbox`, `radio`, `choice`), `label` et `displayLabel`,
     * `labelConfidence`, `hint`, `section`, `required`, `readOnly`, `multiline`, `maxLength`, `adminReserved`
     * (a laisser vide), `options` (`value` a envoyer, `label`, `position`) et `position` (`page`, `x`, `y`,
     * `width`, `height` en points PDF, origine en haut a gauche). Contient aussi `pages`, `coverage` et `hasMap`.
     *
     * @return array<array-key, mixed>
     */
    public function form(string $cerfaId): array
    {
        return $this->client->requestJson('GET', sprintf('/api/v1/cerfa/%s/form', self::segment($cerfaId)));
    }

    /**
     * Plan de reperage : le PDF officiel sur lequel chaque champ est encadre et etiquete avec sa cle (`f12`).
     * Leve une exception si le plan n'est pas disponible (`hasMap` vaut `false` dans `form()`).
     *
     * @return string PDF (binaire)
     */
    public function map(string $cerfaId): string
    {
        return $this->client->send('GET', sprintf('/api/v1/cerfa/%s/map', self::segment($cerfaId)))->body;
    }

    /**
     * Gabarit pret a remplir : le corps `data` indexe par nom de champ (`f1`, `f2`...).
     *
     * @return array<array-key, mixed>
     */
    public function template(string $cerfaId): array
    {
        return $this->client->requestJson('GET', sprintf('/api/v1/cerfa/%s/template', self::segment($cerfaId)));
    }

    /**
     * @param array<string, scalar|null> $data valeurs indexees par nom de champ ; les cles inconnues sont ignorees par l'API
     */
    public function generate(string $cerfaId, array $data): ProcessedFile
    {
        $response = $this->client->requestJson(
            'POST',
            sprintf('/api/v1/cerfa/%s/generate', self::segment($cerfaId)),
            ['data' => [] === $data ? new \stdClass() : $data],
        );

        return new ProcessedFile($this->client, $response);
    }
}
