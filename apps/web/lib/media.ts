/**
 * Les fichiers publics de Laravel (photos, logos) passent par le site lui-même (`/storage/...`,
 * relayé par next.config) : ils s'affichent aussi sur téléphone et quelle que soit l'adresse de l'API.
 */
export function mediaUrl(url: string | null | undefined): string | null {
  if (!url) return null
  try {
    const { pathname, search } = new URL(url)
    return pathname.startsWith('/storage/') ? pathname + search : url
  } catch {
    return url
  }
}
