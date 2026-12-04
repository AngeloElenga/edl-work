import 'server-only'
import { cache } from 'react'
import { cookies } from 'next/headers'
import type { CurrentUser, FeatureMap } from '@/lib/types/user'
import { TOKEN_COOKIE } from './laravel'
import { serverData } from './api'

/** Utilisateur connecté, lu une seule fois par requête. */
export const getCurrentUser = cache(async (): Promise<CurrentUser | null> => {
  if (!(await cookies()).get(TOKEN_COOKIE)?.value) return null
  return serverData<CurrentUser>('/me')
})

/** Fonctionnalités ouvertes pour ce visiteur (interrupteurs off / pilote / on). */
export const getFeatures = cache(async (): Promise<FeatureMap> => {
  return (await serverData<FeatureMap>('/features')) ?? {}
})
