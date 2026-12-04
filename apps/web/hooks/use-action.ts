'use client'

import * as React from 'react'
import { ApiError } from '@/lib/api/client'

/**
 * Exécute une action asynchrone (envoi de formulaire) en gérant l'attente et l'erreur.
 * L'erreur est toujours une ApiError : champs (`error.field('email')`) et message général.
 */
export function useAction() {
  const [pending, setPending] = React.useState(false)
  const [error, setError] = React.useState<ApiError | null>(null)

  const run = React.useCallback(async <T,>(action: () => Promise<T>): Promise<T | undefined> => {
    setPending(true)
    setError(null)
    try {
      return await action()
    } catch (caught) {
      setError(caught instanceof ApiError ? caught : new ApiError('Une erreur inattendue est survenue. Réessayez.', 0, 'unknown'))
      return undefined
    } finally {
      setPending(false)
    }
  }, [])

  return { pending, error, setError, run }
}
