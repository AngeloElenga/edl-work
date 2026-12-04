import { NextResponse, type NextRequest } from 'next/server'

/**
 * Redirection rapide vers la connexion pour les espaces privés.
 * La vraie sécurité reste dans Laravel, qui vérifie chaque requête.
 */
export function proxy(request: NextRequest) {
  if (request.cookies.get('edl_token')?.value) return NextResponse.next()

  const url = new URL('/connexion', request.url)
  url.searchParams.set('redirect', request.nextUrl.pathname + request.nextUrl.search)
  return NextResponse.redirect(url)
}

export const config = {
  matcher: ['/espace/:path*', '/admin/:path*'],
}
