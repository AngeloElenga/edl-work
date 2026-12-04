import type { ApiErrorBody } from '@/lib/types/api'

/** Erreur renvoyée par l'API. Le code `code` est stable ; `message` est déjà en français. */
export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly code: string = 'unknown',
    public readonly errors: Record<string, string[]> = {},
    public readonly retryAfter?: number,
  ) {
    super(message)
    this.name = 'ApiError'
  }

  /** Premier message d'erreur d'un champ du formulaire. */
  field(name: string): string | undefined {
    return this.errors[name]?.[0]
  }
}

type Body = Record<string, unknown> | FormData | undefined

async function send<T>(url: string, method: string, body?: Body, signal?: AbortSignal): Promise<T> {
  const headers: HeadersInit = { Accept: 'application/json' }
  if (body !== undefined && !(body instanceof FormData)) headers['Content-Type'] = 'application/json'

  let response: Response
  try {
    response = await fetch(url, {
      method,
      headers,
      body: body === undefined ? undefined : body instanceof FormData ? body : JSON.stringify(body),
      credentials: 'same-origin',
      signal,
    })
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') throw error
    throw new ApiError('Connexion impossible. Vérifiez votre accès à Internet.', 0, 'network_error')
  }

  if (response.status === 204) return undefined as T

  const payload = await response.json().catch(() => ({}))

  if (!response.ok) {
    const error = payload as ApiErrorBody
    const retry = Number(response.headers.get('retry-after')) || undefined
    throw new ApiError(error.message ?? 'Une erreur est survenue. Réessayez.', response.status, error.code, error.errors ?? {}, retry)
  }

  return payload as T
}

/** Appels de l'API Laravel depuis le navigateur, toujours via la couche serveur `/bff`. */
export const api = {
  get: <T>(path: string, signal?: AbortSignal) => send<T>(`/bff${path}`, 'GET', undefined, signal),
  post: <T>(path: string, body?: Body) => send<T>(`/bff${path}`, 'POST', body ?? {}),
  put: <T>(path: string, body?: Body) => send<T>(`/bff${path}`, 'PUT', body ?? {}),
  delete: <T>(path: string, body?: Body) => send<T>(`/bff${path}`, 'DELETE', body),
  /** Actions qui ouvrent ou ferment une session (cookie httpOnly posé par le serveur Next.js). */
  session: <T>(action: 'login' | 'verify' | 'login-code' | 'mfa' | 'logout', body?: Body) =>
    send<T>(`/bff/session/${action}`, 'POST', body ?? {}),
}
