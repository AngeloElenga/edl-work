export type ApiErrorPayload = { message?: string; code?: string; errors?: Record<string, string[]> }
export class ApiError extends Error { constructor(message: string, public status: number, public validationErrors?: Record<string, string[]>, public code?: string) { super(message); this.name = 'ApiError' } }

const apiUrl = process.env.NEXT_PUBLIC_API_URL
function baseUrl() {
  if (!apiUrl) throw new ApiError('L’API Laravel n’est pas configurée.', 0)
  return apiUrl.replace(/\/$/, '')
}
function xsrfToken() {
  if (typeof document === 'undefined') return undefined
  const cookie = document.cookie.split('; ').find(value => value.startsWith('XSRF-TOKEN='))
  if (!cookie) return undefined
  try { return decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) } catch { return undefined }
}
async function request<T>(url: string, options: RequestInit = {}, responseType: 'json' | 'blob' = 'json'): Promise<T> {
  const controller = new AbortController()
  const timeout = setTimeout(() => controller.abort(), 15000)
  const headers = new Headers(options.headers)
  if (!headers.has('Accept')) headers.set('Accept', 'application/json')
  if (options.body != null && !(options.body instanceof FormData) && !headers.has('Content-Type')) headers.set('Content-Type', 'application/json')
  const token = xsrfToken()
  if (token && !['GET', 'HEAD', 'OPTIONS'].includes((options.method ?? 'GET').toUpperCase())) headers.set('X-XSRF-TOKEN', token)
  try {
    const response = await fetch(url, { ...options, credentials: 'include', headers, signal: options.signal ? AbortSignal.any([options.signal, controller.signal]) : controller.signal })
    if (!response.ok) { const error = await response.json().catch(() => ({})) as ApiErrorPayload; throw new ApiError(error.message ?? 'Une erreur est survenue.', response.status, error.errors, error.code) }
    if (response.status === 204) return undefined as T
    if (responseType === 'blob') return await response.blob() as T
    return await response.json() as T
  } finally { clearTimeout(timeout) }
}
export function apiRequest<T>(path: string, options: RequestInit = {}, responseType: 'json' | 'blob' = 'json'): Promise<T> {
  return request<T>(`${baseUrl()}/${path.replace(/^\//, '')}`, options, responseType)
}
export function initializeCsrf(): Promise<void> {
  return request<void>(`${new URL(baseUrl()).origin}/sanctum/csrf-cookie`)
}
