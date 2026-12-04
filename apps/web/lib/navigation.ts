/** N'accepte qu'une adresse interne (évite les redirections vers un autre site). */
export function safeRedirect(value: string | null | undefined, fallback = '/espace'): string {
  if (!value || !value.startsWith('/') || value.startsWith('//') || value.startsWith('/\\')) return fallback
  if (['/connexion', '/inscription', '/verification'].some((path) => value.startsWith(path))) return fallback
  return value
}
