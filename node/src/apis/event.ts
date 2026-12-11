import type { FileInput } from '../files.js';
import type { HttpClient } from '../http.js';

export interface EventOptions {
  description?: string;
  endAt?: string;
  registrationDeadline?: string;
  /** Fuseau IANA, ex. `Europe/Paris`. */
  timezone?: string;
  venue?: string;
  isOnline?: boolean;
  address?: string;
  city?: string;
  state?: string;
  country?: string;
  pricingType?: 'free' | 'paid' | 'donation';
  /** Lien externe de paiement (Stripe Payment Link, PayPal.me, HelloAsso...). */
  paymentLinkUrl?: string;
  /** Listes, ou leur forme JSON. */
  pricingOptions?: string | Array<Record<string, unknown>>;
  schedule?: string | Array<Record<string, unknown>>;
  customFields?: string | Array<Record<string, unknown>>;
  organizers?: string | string[];
  sponsors?: string | string[];
  tags?: string | string[];
  eventType?: string;
  eventTopic?: string;
  isPublic?: boolean;
  showRemainingSeats?: boolean;
  headerColor?: string;
  footerColor?: string;
  fontFamily?: 'inter' | 'poppins' | 'roboto' | 'montserrat' | 'playfair-display' | 'lora';
  qrForeground?: string;
  qrBackground?: string;
  qrMotifStyle?: 'square' | 'dot' | 'round';
  qrEyeStyle?: 'square' | 'circle';
  /** Cle d'un logo predefini, exclusive avec `qrLogo`. */
  qrLogoKey?: string;
  coverImage?: FileInput;
  logoImage?: FileInput;
  /** Galerie : 16 photos au plus. */
  photos?: FileInput[];
  qrLogo?: FileInput;
}

export type EventUpdateOptions = EventOptions & { title?: string; startAt?: string };

const seg = encodeURIComponent;
const BASE = '/api/v1/tools/event';
const JSON_FIELDS = ['pricingOptions', 'schedule', 'customFields', 'organizers', 'sponsors', 'tags'] as const;

function split(options: EventUpdateOptions): { fields: Record<string, string | number | boolean | undefined>; files: Record<string, FileInput | FileInput[]> } {
  const { coverImage, logoImage, photos, qrLogo, ...rest } = options;
  const fields: Record<string, string | number | boolean | undefined> = {};
  for (const [name, value] of Object.entries(rest)) {
    fields[name] = (JSON_FIELDS as readonly string[]).includes(name) && typeof value !== 'string' && value !== undefined ? JSON.stringify(value) : (value as string | number | boolean | undefined);
  }

  const files: Record<string, FileInput | FileInput[]> = {};
  if (coverImage !== undefined) files.coverImage = coverImage;
  if (logoImage !== undefined) files.logoImage = logoImage;
  if (qrLogo !== undefined) files.qrLogo = qrLogo;
  if (photos !== undefined && photos.length > 0) files.photos = photos;

  return { fields, files };
}

/** Pages evenement (`/api/v1/tools/event/*`). */
export class EventApi {
  constructor(private readonly http: HttpClient) {}

  create(title: string, startAt: string, options: EventOptions = {}): Promise<Record<string, unknown>> {
    const { fields, files } = split({ ...options, title, startAt });
    return this.http.multipart(`${BASE}/create`, fields, files);
  }

  /** Met a jour un evenement du compte : seuls les champs fournis changent, les photos s'ajoutent a la galerie. */
  update(slug: string, options: EventUpdateOptions = {}): Promise<Record<string, unknown>> {
    const { fields, files } = split(options);
    return this.http.multipart(`${BASE}/${seg(slug)}`, fields, files);
  }

  get(slug: string): Promise<Record<string, unknown>> {
    return this.http.json('GET', `${BASE}/${seg(slug)}`);
  }

  /** Image de couverture (binaire). */
  async cover(slug: string): Promise<Uint8Array> {
    return (await this.http.request('GET', `${BASE}/${seg(slug)}/cover`)).body;
  }

  /** Logo (binaire). */
  async logo(slug: string): Promise<Uint8Array> {
    return (await this.http.request('GET', `${BASE}/${seg(slug)}/logo`)).body;
  }

  /** Photo de la galerie (`index` a partir de 0), binaire. */
  async photo(slug: string, index: number): Promise<Uint8Array> {
    return (await this.http.request('GET', `${BASE}/${seg(slug)}/photos/${Math.trunc(index)}`)).body;
  }

  /** QR code de l'evenement (SVG ou PNG selon `format`, `svg` par defaut). */
  async qrCode(slug: string, options: { format?: 'svg' | 'png' } = {}): Promise<Uint8Array> {
    return (await this.http.request('GET', `${BASE}/${seg(slug)}/qrcode`, { query: { format: options.format } })).body;
  }
}
