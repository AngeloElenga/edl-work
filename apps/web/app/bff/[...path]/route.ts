import { cookies } from 'next/headers'
import { NextResponse, type NextRequest } from 'next/server'
import { TOKEN_COOKIE, forwardHeaders, isForeignOrigin, laravelUrl } from '@/lib/server/laravel'

export const dynamic = 'force-dynamic'

/** En-têtes de Laravel renvoyés au navigateur (téléchargement de CV et de justificatifs compris). */
const PASS_HEADERS = ['content-type', 'content-disposition', 'cache-control', 'retry-after']

/** Relais du navigateur vers Laravel, avec le jeton lu dans le cookie httpOnly. */
async function handle(request: NextRequest, { params }: { params: Promise<{ path: string[] }> }) {
  if (isForeignOrigin(request)) {
    return NextResponse.json({ message: 'Origine refusée.', code: 'forbidden' }, { status: 403 })
  }

  const { path } = await params
  const token = (await cookies()).get(TOKEN_COOKIE)?.value
  const hasBody = !['GET', 'HEAD'].includes(request.method)

  let upstream: Response
  try {
    // Le corps est lu en entier : le serveur PHP reçoit sa taille exacte (fichiers compris).
    upstream = await fetch(laravelUrl('/' + path.map(encodeURIComponent).join('/')) + request.nextUrl.search, {
      method: request.method,
      headers: forwardHeaders(request.headers, token),
      body: hasBody ? await request.arrayBuffer() : undefined,
      cache: 'no-store',
      redirect: 'manual',
    })
  } catch {
    return NextResponse.json({ message: 'Le service est momentanément indisponible. Réessayez dans un instant.', code: 'service_unavailable' }, { status: 503 })
  }

  const headers = new Headers()
  for (const name of PASS_HEADERS) {
    const value = upstream.headers.get(name)
    if (value) headers.set(name, value)
  }

  const response = new NextResponse(upstream.status === 204 ? null : upstream.body, { status: upstream.status, headers })

  // Jeton expiré ou révoqué (déconnexion à distance, suspension) : on efface la session.
  if (upstream.status === 401 && token) response.cookies.delete(TOKEN_COOKIE)

  return response
}

export { handle as GET, handle as POST, handle as PUT, handle as PATCH, handle as DELETE }
