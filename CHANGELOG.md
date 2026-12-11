# Changelog

Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) ; les versions suivent [SemVer](https://semver.org/lang/fr/).

## [1.3.0] - 2026-12-11

### Ajoute

- Evenements : `event()` (PHP, Laravel, Symfony) et `event` (Node) : creation, mise a jour, lecture, couverture, logo, photos de la galerie et QR code (`/api/v1/tools/event/*`, cle API de compte requise).
- Specification `openapi/external.json` regeneree avec les routes evenement.

## [1.2.0] - 2026-12-11

### Ajoute

- QR codes : `geocode()` (recherche d'adresse francaise pour un QR code de type lieu, compte requis).

### Modifie

- `barcode()` : la generation de codes-barres exige un compte (cle API) cote serveur ; la documentation d'`openapi/external.json` en tient compte apres regeneration.

## [1.1.0] - 2026-12-10

### Ajoute

- QR codes : champs de contenu des types vCard (prenom, nom, mobile, fax, fonction, adresse...), WhatsApp, SMS et telephone (`fields` en PHP, options typees en Node) ; types `event` et `whatsapp`.
- Codes-barres 2D et lineaires : `barcode()` et `barcodeTypes()` (PHP et Node).
- Specification `openapi/external.json` regeneree (62 routes, erreurs communes documentees).

### Modifie

- `baseUri` / `baseUrl` : une URL de base portant un chemin (ex. `/v1`) est refusee par une exception au lieu d'etre ignoree.
- Bundle Symfony : le depot `path` `../php` est retire de `composer.json` (sans effet chez l'utilisateur final).

## [1.0.0]

Premiere version, alignee sur l'API IT-Tools 5.2.0.

### Ajoute

- Couverture complete de l'API externe `/api/v1/*` : PDF (14 operations), CERFA, Office vers PDF, PDF vers Word, conversion d'images, montants en lettres, QR codes, booklets, kits d'images et les 24 routes d'outils developpeur.
- PHP : cœur sans dependance (`ext-curl`), API objet et API procedurale (`it_tools_*`), transport interchangeable.
- Bundle Symfony : configuration YAML, client autowirable, transport Symfony HttpClient, commande `it-tools:ping`.
- Paquet Laravel : ServiceProvider, Facade `ItTools`, transport sur le client HTTP de Laravel.
- Node.js / navigateur : SDK TypeScript sur `fetch`, sans dependance.
- Protection des cles : redirections jamais suivies, telechargement restreint a l'hote configure.
