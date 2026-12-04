import 'server-only'
import { cookies } from 'next/headers'
import { TOKEN_COOKIE, laravelUrl } from './laravel'

type Options = {
  /** Joindre le jeton de l'utilisateur connecté (par défaut : oui s'il existe). */
  auth?: boolean
  /** Durée de cache en secondes pour les données publiques. */
  revalidate?: number
}

/**
 * Appel à Laravel depuis un composant serveur. Renvoie le corps JSON,
 * ou `null` si la ressource n'existe pas (404) ou si l'API est injoignable.
 */
export async function serverApi<T>(path: string, options: Options = {}): Promise<T | null> {
  const headers = new Headers({ Accept: 'application/json', 'Accept-Language': 'fr' })
  const token = options.auth === false ? undefined : (await cookies()).get(TOKEN_COOKIE)?.value
  if (token) headers.set('Authorization', `Bearer ${token}`)

  try {
    const response = await fetch(laravelUrl(path), {
      headers,
      ...(token || options.revalidate === undefined ? { cache: 'no-store' as const } : { next: { revalidate: options.revalidate } }),
    })

    if (!response.ok) return null
    return (await response.json()) as T
  } catch {
    return null
  }
}

/** Variante qui extrait directement `data`. */
export async function serverData<T>(path: string, options: Options = {}): Promise<T | null> {
  const body = await serverApi<{ data: T }>(path, options)
  return body?.data ?? null
}
