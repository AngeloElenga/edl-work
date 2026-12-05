'use client'

import * as React from 'react'
import { ApiError } from '@/lib/api/client'
import { toast } from '@/lib/toast'

/**
 * Exécute une action asynchrone (envoi de formulaire) en gérant l'attente et l'erreur.
 * L'erreur est toujours une ApiError : champs (`error.field('email')`) et message général.
 * Elle est aussi annoncée en haut de l'écran ; les confirmations passent par `toast.success`.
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
      const error = caught instanceof ApiError ? caught : new ApiError('Une erreur inattendue est survenue. Réessayez.', 0, 'unknown')
      setError(error)
      // Visible même si le formulaire est long : les champs concernés restent signalés sur place.
      toast.error(Object.keys(error.errors).length ? 'Certains champs sont à corriger : ils sont signalés en rouge.' : error.message)
      return undefined
    } finally {
      setPending(false)
    }
  }, [])

  return { pending, error, setError, run }
}
