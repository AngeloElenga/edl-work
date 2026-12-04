/** Code affiché seulement en développement local (l'API ne le renvoie jamais en production). */
export function DevCode({ code }: { code?: string }) {
  if (!code) return null
  return <p className="rounded-lg border border-dashed border-amber-400 bg-amber-50 px-3 py-2 text-sm text-amber-900">Développement : code <strong className="font-mono">{code}</strong></p>
}
