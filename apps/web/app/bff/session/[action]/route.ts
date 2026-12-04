import { cookies } from 'next/headers'
import { NextResponse, type NextRequest } from 'next/server'
import {
  COOKIE_OPTIONS, TOKEN_COOKIE, deviceName, forwardHeaders, isForeignOrigin, laravelUrl,
} from '@/lib/server/laravel'

/**
 * Actions qui délivrent un jeton. Le jeton est placé dans un cookie httpOnly
 * et n'est jamais renvoyé au navigateur.
 */
const ENDPOINTS: Record<string, string> = {
  login: '/auth/login',
  verify: '/auth/verify',
  'login-code': '/auth/login/otp/verify',
  mfa: '/auth/mfa/challenge',
}

export async function POST(request: NextRequest, { params }: { params: Promise<{ action: string }> }) {
  if (isForeignOrigin(request)) {
    return NextResponse.json({ message: 'Origine refusée.', code: 'forbidden' }, { status: 403 })
  }

  const { action } = await params

  if (action === 'logout') {
    const token = (await cookies()).get(TOKEN_COOKIE)?.value

    if (token) {
      // Laravel ferme la session ; on efface le cookie même si l'appel échoue.
      await fetch(laravelUrl('/auth/logout'), { method: 'POST', headers: forwardHeaders(request.headers, token) }).catch(() => null)
    }

    const response = new NextResponse(null, { status: 204 })
    response.cookies.delete(TOKEN_COOKIE)
    return response
  }

  const endpoint = ENDPOINTS[action]
  if (!endpoint) {
    return NextResponse.json({ message: 'Action inconnue.', code: 'not_found' }, { status: 404 })
  }

  const body = (await request.json().catch(() => ({}))) as Record<string, unknown>
  body.device_name ??= deviceName(request.headers.get('user-agent'))

  const headers = forwardHeaders(request.headers)
  headers.set('Content-Type', 'application/json')

  let upstream: Response
  try {
    upstream = await fetch(laravelUrl(endpoint), { method: 'POST', headers, body: JSON.stringify(body), cache: 'no-store' })
  } catch {
    return NextResponse.json({ message: 'Le service est momentanément indisponible. Réessayez dans un instant.', code: 'service_unavailable' }, { status: 503 })
  }

  const payload = await upstream.json().catch(() => ({}))
  const data = payload?.data

  // Erreur, ou double authentification demandée : on relaie tel quel (sans jeton).
  if (!upstream.ok || !data?.token) {
    return NextResponse.json(payload, { status: upstream.status, headers: retryAfter(upstream) })
  }

  const response = NextResponse.json({ data: { user: data.user }, message: payload.message }, { status: upstream.status })
  response.cookies.set(TOKEN_COOKIE, data.token, COOKIE_OPTIONS)
  return response
}

function retryAfter(upstream: Response): HeadersInit | undefined {
  const value = upstream.headers.get('retry-after')
  return value ? { 'Retry-After': value } : undefined
}
