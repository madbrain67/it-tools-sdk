import type { FileInput } from '../files.js';
import { clean, type HttpClient } from '../http.js';

/** QR codes (`/api/v1/tools/qrcode/*`). */
export class QrCodeApi {
  constructor(private readonly http: HttpClient) {}

  /** Logos predefinis disponibles. */
  logos(): Promise<unknown> {
    return this.http.json('GET', '/api/v1/tools/qrcode/logos');
  }

  /**
   * Le QR code est renvoye en data URI base64. Pour les types sans contenu libre (vcard, whatsapp, sms, phone),
   * `content` peut rester vide et les valeurs se passent dans les champs propres au type. `honeypot`, `formElapsedMs` et `altchaPayload` ne servent qu'a la creation anonyme. */
  generate(
    content: string,
    options: {
      type?: 'url' | 'text' | 'email' | 'phone' | 'sms' | 'wifi' | 'vcard' | 'geo' | 'event' | 'whatsapp';
      format?: 'svg' | 'png';
      size?: number;
      honeypot?: string;
      formElapsedMs?: number;
      altchaPayload?: string;
      whatsappPhone?: string;
      whatsappMessage?: string;
      phone?: string;
      smsPhone?: string;
      smsMessage?: string;
      vcardFirstName?: string;
      vcardLastName?: string;
      vcardName?: string;
      vcardPhone?: string;
      vcardMobile?: string;
      vcardFax?: string;
      vcardEmail?: string;
      vcardUrl?: string;
      vcardOrg?: string;
      vcardJobTitle?: string;
      vcardStreet?: string;
      vcardCity?: string;
      vcardPostalCode?: string;
      vcardCountry?: string;
    } = {},
  ): Promise<Record<string, unknown>> {
    return this.http.json('POST', '/api/v1/tools/qrcode/generate', { json: clean({ content, ...options }) });
  }

  /** Recherche d'adresse francaise (Base Adresse Nationale, ODbL 1.0) : `results` liste `label`, `latitude`, `longitude`, `city`, `postcode`, `type`. */
  geocode(query: string, options: { limit?: number } = {}): Promise<Record<string, unknown>> {
    return this.http.json('GET', '/api/v1/tools/qrcode/geocode', { query: { q: query, ...options } });
  }

  /** Types de codes-barres disponibles (code, libelle, famille 2d ou linear, contenu attendu). */
  barcodeTypes(): Promise<unknown> {
    return this.http.json('GET', '/api/v1/tools/qrcode/barcode/types');
  }

  /** Code-barres 2D (DATAMATRIX, PDF417, AZTEC) ou lineaire (C128, C39, C93, EAN13, EAN8, UPCA, I25, CODABAR) ; renvoye en data URI base64. */
  barcode(
    symbology: string,
    content: string,
    options: { format?: 'svg' | 'png'; scale?: number; foreground?: string; background?: string } = {},
  ): Promise<Record<string, unknown>> {
    return this.http.json('POST', '/api/v1/tools/qrcode/barcode', { json: clean({ symbology, content, ...options }) });
  }

  /** Convertit une image en logo SVG utilisable dans un QR code. */
  iconToSvg(file: FileInput, options: { bgColor?: string; shape?: 'circle' | 'square'; transparent?: boolean } = {}): Promise<Record<string, unknown>> {
    return this.http.multipart('/api/v1/tools/qrcode/icon-to-svg', options, { file });
  }
}
