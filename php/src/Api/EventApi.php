<?php

declare(strict_types=1);

namespace Plateformweb\ItTools\Api;

use JsonException;
use Plateformweb\ItTools\Exception\ItToolsException;
use Plateformweb\ItTools\File;

/**
 * Pages evenement (`/api/v1/tools/event/*`).
 *
 * Les champs `$fields` acceptent : `description`, `endAt`, `registrationDeadline`, `timezone`, `venue`, `isOnline`,
 * `address`, `city`, `state`, `country`, `pricingType` (free, paid ou donation), `paymentLinkUrl`, `eventType`,
 * `eventTopic`, `isPublic`, `showRemainingSeats`, `headerColor`, `footerColor`, `fontFamily` (inter, poppins, roboto,
 * montserrat, playfair-display ou lora), `qrForeground`, `qrBackground`, `qrMotifStyle` (square, dot ou round),
 * `qrEyeStyle` (square ou circle) et `qrLogoKey` (cle d'un logo predefini, exclusive avec `$qrLogo`).
 * Les champs `pricingOptions`, `schedule`, `customFields`, `organizers`, `sponsors` et `tags` prennent une liste
 * (ou sa forme JSON).
 */
final class EventApi extends AbstractApi
{
    private const BASE = '/api/v1/tools/event';

    private const JSON_FIELDS = ['pricingOptions', 'schedule', 'customFields', 'organizers', 'sponsors', 'tags'];

    /**
     * @param array<string, mixed>   $fields    champs optionnels, voir la description de la classe
     * @param list<File|string>      $photos    galerie (16 photos au plus)
     *
     * @return array<array-key, mixed>
     */
    public function create(
        string $title,
        string $startAt,
        array $fields = [],
        File|string|null $coverImage = null,
        File|string|null $logoImage = null,
        array $photos = [],
        File|string|null $qrLogo = null,
    ): array {
        return $this->postMultipart(
            self::BASE . '/create',
            self::multipartFields(['title' => $title, 'startAt' => $startAt] + $this->encodeJsonFields($fields)),
            $this->files($coverImage, $logoImage, $photos, $qrLogo),
        );
    }

    /**
     * Met a jour un evenement du compte : seuls les champs fournis changent. Les photos envoyees s'ajoutent a la galerie.
     *
     * @param array<string, mixed> $fields champs a modifier, voir la description de la classe (et `title`, `startAt`)
     * @param list<File|string>    $photos
     *
     * @return array<array-key, mixed>
     */
    public function update(
        string $slug,
        array $fields = [],
        File|string|null $coverImage = null,
        File|string|null $logoImage = null,
        array $photos = [],
        File|string|null $qrLogo = null,
    ): array {
        return $this->postMultipart(
            sprintf('%s/%s', self::BASE, self::segment($slug)),
            self::multipartFields($this->encodeJsonFields($fields)),
            $this->files($coverImage, $logoImage, $photos, $qrLogo),
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    public function get(string $slug): array
    {
        return $this->client->requestJson('GET', sprintf('%s/%s', self::BASE, self::segment($slug)));
    }

    /**
     * @return string image de couverture (binaire)
     */
    public function cover(string $slug): string
    {
        return $this->client->send('GET', sprintf('%s/%s/cover', self::BASE, self::segment($slug)))->body;
    }

    /**
     * @return string logo (binaire)
     */
    public function logo(string $slug): string
    {
        return $this->client->send('GET', sprintf('%s/%s/logo', self::BASE, self::segment($slug)))->body;
    }

    /**
     * @param int $index rang de la photo dans la galerie, a partir de 0
     *
     * @return string photo (binaire)
     */
    public function photo(string $slug, int $index): string
    {
        return $this->client->send('GET', sprintf('%s/%s/photos/%d', self::BASE, self::segment($slug), $index))->body;
    }

    /**
     * @param string|null $format svg (defaut) ou png
     *
     * @return string QR code (binaire ou SVG)
     */
    public function qrCode(string $slug, ?string $format = null): string
    {
        return $this->client->send(
            'GET',
            sprintf('%s/%s/qrcode', self::BASE, self::segment($slug)),
            query: ['format' => $format],
        )->body;
    }

    /**
     * @param list<File|string> $photos
     *
     * @return array<string, File|list<File>>
     */
    private function files(File|string|null $coverImage, File|string|null $logoImage, array $photos, File|string|null $qrLogo): array
    {
        $files = [];
        foreach (['coverImage' => $coverImage, 'logoImage' => $logoImage, 'qrLogo' => $qrLogo] as $name => $file) {
            if (null !== $file) {
                $files[$name] = File::from($file);
            }
        }
        if ([] !== $photos) {
            $files['photos'] = array_map(File::from(...), array_values($photos));
        }

        return $files;
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function encodeJsonFields(array $fields): array
    {
        foreach (self::JSON_FIELDS as $name) {
            if (isset($fields[$name]) && \is_array($fields[$name])) {
                try {
                    $fields[$name] = json_encode($fields[$name], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
                } catch (JsonException $e) {
                    throw new ItToolsException(sprintf('Le champ "%s" n\'est pas encodable en JSON : %s', $name, $e->getMessage()), 0, $e);
                }
            }
        }

        return $fields;
    }
}
