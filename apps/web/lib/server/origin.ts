import 'server-only'
import { headers } from 'next/headers'
import QRCode from 'qrcode'

/** Adresse publique du site, d'après la requête en cours (derrière un relais : en-têtes X-Forwarded). */
export async function siteOrigin(): Promise<string> {
  const list = await headers()
  const host = list.get('x-forwarded-host') ?? list.get('host') ?? 'localhost:3000'
  const proto = list.get('x-forwarded-proto') ?? (host.startsWith('localhost') || host.startsWith('127.') ? 'http' : 'https')
  return `${proto}://${host}`
}

/** QR code (SVG) menant à la page publique de vérification d'une attestation. */
export async function certificateQr(code: string): Promise<string> {
  return QRCode.toString(`${await siteOrigin()}/attestations/${encodeURIComponent(code)}`, { type: 'svg', margin: 1, width: 132, errorCorrectionLevel: 'M' })
}
