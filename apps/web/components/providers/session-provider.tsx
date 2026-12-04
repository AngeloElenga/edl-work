'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { api } from '@/lib/api/client'
import type { CurrentUser, FeatureMap } from '@/lib/types/user'

type SessionContextValue = {
  user: CurrentUser | null
  features: FeatureMap
  /** La fonctionnalité est-elle ouverte pour ce visiteur ? */
  enabled: (feature: string) => boolean
  can: (permission: string) => boolean
  logout: () => Promise<void>
}

const SessionContext = React.createContext<SessionContextValue | null>(null)

/**
 * Session partagée par toute l'application.
 * L'utilisateur et les interrupteurs sont lus côté serveur à chaque navigation :
 * après une connexion, `router.refresh()` suffit à mettre l'application à jour.
 */
export function SessionProvider({ user, features, children }: { user: CurrentUser | null; features: FeatureMap; children: React.ReactNode }) {
  const router = useRouter()

  const value = React.useMemo<SessionContextValue>(() => ({
    user,
    features,
    enabled: (feature) => features[feature] === true,
    can: (permission) => user?.permissions.includes(permission) ?? false,
    logout: async () => {
      await api.session('logout').catch(() => undefined)
      router.replace('/')
      router.refresh()
    },
  }), [user, features, router])

  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>
}

export function useSession(): SessionContextValue {
  const context = React.useContext(SessionContext)
  if (!context) throw new Error('useSession doit être utilisé dans <SessionProvider>.')
  return context
}
