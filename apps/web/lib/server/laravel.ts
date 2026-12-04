import 'server-only'
import type { NextRequest } from 'next/server'

/** Cookie httpOnly qui contient le jeton Sanctum. Le navigateur ne peut jamais le lire. */
export const TOKEN_COOKIE = 'edl_token'

export const COOKIE_OPTIONS = {
  httpOnly: true,
  secure: process.env.NODE_ENV === 'production',
  sameSite: 'lax' as const,
  path: '/',
  maxAge: 60 * 60 * 24 * 30, // 30 jours, comme le jeton côté Laravel
}

/** Adresse de l'API Laravel, connue du serveur Next.js uniquement. */
export function laravelUrl(path: string): string {
  const base = (process.env.EDL_API_URL ?? 'http://127.0.0.1:8000/api/v1').replace(/\/$/, '')
  return base + (path.startsWith('/') ? path : `/${path}`)
}

/** En-têtes transmis à Laravel : ceux du navigateur utiles à la sécurité, plus le jeton. */
export function forwardHeaders(source: Headers, token?: string): Headers {
  const headers = new Headers({ Accept: 'application/json' })

  for (const name of ['content-type', 'accept-language', 'user-agent']) {
    const value = source.get(name)
    if (value) headers.set(name, value)
  }

  const ip = source.get('x-forwarded-for') ?? source.get('x-real-ip')
  if (ip) headers.set('X-Forwarded-For', ip)
  if (token) headers.set('Authorization', `Bearer ${token}`)

  return headers
}

/** Refuse les requêtes qui modifient des données depuis un autre site (protection CSRF). */
export function isForeignOrigin(request: NextRequest): boolean {
  if (['GET', 'HEAD', 'OPTIONS'].includes(request.method)) return false

  const origin = request.headers.get('origin')
  if (!origin) return false

  const host = request.headers.get('x-forwarded-host') ?? request.headers.get('host')
  try {
    return new URL(origin).host !== host
  } catch {
    return true
  }
}

/** Nom lisible de l'appareil, affiché dans « Appareils connectés ». */
export function deviceName(userAgent: string | null): string {
  const ua = userAgent ?? ''
  const browser = /Edg\//.test(ua) ? 'Edge' : /OPR\//.test(ua) ? 'Opera' : /Chrome\//.test(ua) ? 'Chrome' : /Firefox\//.test(ua) ? 'Firefox' : /Safari\//.test(ua) ? 'Safari' : 'Navigateur'
  const system = /Android/.test(ua) ? 'Android' : /iPhone|iPad/.test(ua) ? 'iOS' : /Windows/.test(ua) ? 'Windows' : /Mac OS/.test(ua) ? 'macOS' : /Linux/.test(ua) ? 'Linux' : 'appareil inconnu'
  return `${browser} sur ${system}`
}
