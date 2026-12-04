/** N'accepte qu'une adresse interne (évite les redirections vers un autre site). */
export function safeRedirect(value: string | null | undefined, fallback = '/espace'): string {
  if (!value || !value.startsWith('/') || value.startsWith('//') || value.startsWith('/\\')) return fallback
  if (['/connexion', '/inscription', '/verification'].some((path) => value.startsWith(path))) return fallback
  return value
}

/**
 * Adresse de retour demandée explicitement (page protégée, offre à laquelle postuler…),
 * ou `null` : la connexion mène alors à l'espace de l'utilisateur, jamais à l'accueil.
 */
export function explicitRedirect(value: string | null | undefined): string | null {
  if (!value || value === '/') return null
  const safe = safeRedirect(value, '')
  return safe || null
}
