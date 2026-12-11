<?php

declare(strict_types=1);

namespace Plateformweb\ItTools\Api;

use Plateformweb\ItTools\File;

/**
 * QR codes (`/api/v1/tools/qrcode/*`).
 */
final class QrCodeApi extends AbstractApi
{
    private const BASE = '/api/v1/tools/qrcode';

    /** Champs de contenu acceptes par `generate()` selon le type de QR code. */
    private const CONTENT_FIELDS = [
        'whatsappPhone',
        'whatsappMessage',
        'phone',
        'smsPhone',
        'smsMessage',
        'vcardFirstName',
        'vcardLastName',
        'vcardName',
        'vcardPhone',
        'vcardMobile',
        'vcardFax',
        'vcardEmail',
        'vcardUrl',
        'vcardOrg',
        'vcardJobTitle',
        'vcardStreet',
        'vcardCity',
        'vcardPostalCode',
        'vcardCountry',
    ];

    /**
     * @return array<array-key, mixed> logos predefinis disponibles
     */
    public function logos(): array
    {
        return $this->client->requestJson('GET', self::BASE . '/logos');
    }

    /**
     * Les champs `$honeypot`, `$formElapsedMs` et `$altchaPayload` ne concernent que la creation
     * anonyme d'un QR code de type `url` ; ils sont inutiles avec des cles API.
     *
     * Pour les types sans contenu libre (vcard, whatsapp, sms, phone...), `$content` peut rester vide et les
     * valeurs se passent dans `$fields` : `whatsappPhone`, `whatsappMessage`, `phone`, `smsPhone`, `smsMessage`,
     * `vcardFirstName`, `vcardLastName`, `vcardName`, `vcardPhone`, `vcardMobile`, `vcardFax`, `vcardEmail`,
     * `vcardUrl`, `vcardOrg`, `vcardJobTitle`, `vcardStreet`, `vcardCity`, `vcardPostalCode`, `vcardCountry`.
     * Une cle inconnue leve une `\InvalidArgumentException` (evite une faute de frappe silencieuse).
     *
     * @param string|null           $type   url (defaut), text, email, phone, sms, wifi, vcard, geo, event ou whatsapp
     * @param string|null           $format svg (defaut) ou png
     * @param array<string, string> $fields champs de contenu propres au type
     *
     * @return array<array-key, mixed> le QR code est un data URI base64
     */
    public function generate(
        string $content,
        ?string $type = null,
        ?string $format = null,
        ?int $size = null,
        ?string $honeypot = null,
        ?int $formElapsedMs = null,
        ?string $altchaPayload = null,
        array $fields = [],
    ): array {
        $unknown = array_diff(array_keys($fields), self::CONTENT_FIELDS);
        if ([] !== $unknown) {
            throw new \InvalidArgumentException('Champ de QR code inconnu : ' . implode(', ', array_map('strval', $unknown)) . '.');
        }

        return $this->client->requestJson('POST', self::BASE . '/generate', self::clean($fields + [
            'content' => $content,
            'type' => $type,
            'format' => $format,
            'size' => $size,
            'honeypot' => $honeypot,
            'formElapsedMs' => $formElapsedMs,
            'altchaPayload' => $altchaPayload,
        ]));
    }

    /**
     * Recherche d'adresse francaise (Base Adresse Nationale, licence ODbL 1.0) pour un QR code de type lieu.
     *
     * @param string $query adresse libre, 3 a 200 caracteres
     * @param int|null $limit 1 a 10 resultats (5 par defaut)
     *
     * @return array<array-key, mixed> `results` : liste de `label`, `latitude`, `longitude`, `city`, `postcode`, `type`
     */
    public function geocode(string $query, ?int $limit = null): array
    {
        return $this->client->requestJson('GET', self::BASE . '/geocode', null, ['q' => $query, 'limit' => $limit]);
    }

    /**
     * @return array<array-key, mixed> types de codes-barres (code, libelle, famille 2d ou linear, contenu attendu)
     */
    public function barcodeTypes(): array
    {
        return $this->client->requestJson('GET', self::BASE . '/barcode/types');
    }

    /**
     * Code-barres 2D (DATAMATRIX, PDF417, AZTEC) ou lineaire (C128, C39, C93, EAN13, EAN8, UPCA, I25, CODABAR).
     *
     * @param string|null $format svg (defaut) ou png
     * @param int|null    $scale  taille d'un module en pixels (1 a 20)
     *
     * @return array<array-key, mixed> `dataUri` : le code-barres en data URI base64
     */
    public function barcode(string $symbology, string $content, ?string $format = null, ?int $scale = null, ?string $foreground = null, ?string $background = null): array
    {
        return $this->client->requestJson('POST', self::BASE . '/barcode', self::clean([
            'symbology' => $symbology,
            'content' => $content,
            'format' => $format,
            'scale' => $scale,
            'foreground' => $foreground,
            'background' => $background,
        ]));
    }

    /**
     * Convertit une image en logo SVG utilisable dans un QR code.
     *
     * @param string|null $shape circle (defaut) ou square
     *
     * @return array<array-key, mixed>
     */
    public function iconToSvg(File|string $file, ?string $bgColor = null, ?string $shape = null, ?bool $transparent = null): array
    {
        return $this->postMultipart(
            self::BASE . '/icon-to-svg',
            self::multipartFields(['bgColor' => $bgColor, 'shape' => $shape, 'transparent' => $transparent]),
            ['file' => File::from($file)],
        );
    }
}
