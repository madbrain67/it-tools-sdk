import type { HttpClient } from '../http.js';
import { ProcessedFile } from '../processed-file.js';

export interface CerfaCatalogEntry {
  cerfaId: string;
  intitule: string;
  categories: string[];
  updatedAt: string;
  /** `ready` : libelles et positions etablis ; `degraded` : utilisable, libelles incomplets. */
  status: 'ready' | 'degraded' | 'unprocessed';
}

export type CerfaLabelConfidence = 'verified' | 'suggested' | 'unknown';

export interface CerfaField {
  /** Cle a utiliser dans `data` (`f1`, `f2`...). */
  name: string;
  type: string;
  /** Libelle a afficher. */
  altName: string;
  value?: unknown;
  options?: string[];
  labelConfidence?: CerfaLabelConfidence;
  hint?: string | null;
  section?: string | null;
  page?: number | null;
  [key: string]: unknown;
}

/** Rectangle en points PDF, origine en haut a gauche de la page. */
export interface CerfaPosition {
  page: number;
  x: number;
  y: number;
  width: number;
  height: number;
}

export interface CerfaFormOption {
  /** Valeur a envoyer pour cocher ou choisir cette option. */
  value: string;
  label: string | null;
  position: CerfaPosition | null;
}

export interface CerfaFormField {
  /** Cle a utiliser dans `data`. */
  key: string;
  type: 'text' | 'checkbox' | 'radio' | 'choice';
  label: string | null;
  /** Libelle a afficher, jamais vide. */
  displayLabel: string;
  labelConfidence: CerfaLabelConfidence;
  hint: string | null;
  section: string | null;
  required: boolean;
  readOnly: boolean;
  multiline: boolean;
  maxLength: number | null;
  /** Reserve a l'administration : a laisser vide. */
  adminReserved: boolean;
  options: CerfaFormOption[];
  position: CerfaPosition | null;
}

export interface CerfaForm {
  success: boolean;
  cerfaId: string;
  status: 'ready' | 'degraded' | 'unprocessed';
  pageCount: number;
  pages: Array<{ number: number; width: number; height: number; rotate: number }>;
  coverage: { verified: number; suggested: number; unknown: number; total: number };
  /** Plan de reperage disponible (`map()`). */
  hasMap: boolean;
  fields: CerfaFormField[];
}

const seg = encodeURIComponent;

/** Formulaires CERFA remplissables (`/api/v1/cerfa`). */
export class CerfaApi {
  constructor(private readonly http: HttpClient) {}

  /** Catalogue des CERFA disponibles. */
  catalog(): Promise<{ available: CerfaCatalogEntry[]; [key: string]: unknown }> {
    return this.http.json('GET', '/api/v1/cerfa');
  }

  /** Champs dans l'ordre de lecture : `name` (cle a utiliser), `altName` (libelle a afficher), `type`, `options`, confiance du libelle. */
  fields(cerfaId: string): Promise<{ success: boolean; fields: CerfaField[]; [key: string]: unknown }> {
    return this.http.json('GET', `/api/v1/cerfa/${seg(cerfaId)}/fields`);
  }

  /**
   * Description complete du formulaire pour construire une interface de saisie : libelles et confiance, types,
   * options a envoyer pour les cases a cocher et boutons radio, contraintes et position de chaque champ.
   */
  form(cerfaId: string): Promise<CerfaForm> {
    return this.http.json('GET', `/api/v1/cerfa/${seg(cerfaId)}/form`);
  }

  /**
   * Plan de reperage (PDF) : le formulaire officiel sur lequel chaque champ est encadre et etiquete avec sa cle.
   * Leve une erreur si le plan n'est pas disponible (`hasMap` vaut `false` dans `form()`).
   */
  async map(cerfaId: string): Promise<Uint8Array> {
    return (await this.http.request('GET', `/api/v1/cerfa/${seg(cerfaId)}/map`)).body;
  }

  /** Gabarit pret a remplir : `data` indexe par nom de champ (`f1`, `f2`...). */
  template(cerfaId: string): Promise<{ success: boolean; cerfaId: string; data: Record<string, unknown> }> {
    return this.http.json('GET', `/api/v1/cerfa/${seg(cerfaId)}/template`);
  }

  /** Les cles inconnues de `data` sont ignorees par l'API. */
  async generate(cerfaId: string, data: Record<string, string | number | boolean | null>): Promise<ProcessedFile> {
    const response = await this.http.json('POST', `/api/v1/cerfa/${seg(cerfaId)}/generate`, { json: { data } });
    return new ProcessedFile(this.http, response);
  }
}
