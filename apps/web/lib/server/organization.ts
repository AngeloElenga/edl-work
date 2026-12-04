import 'server-only'
import { cache } from 'react'
import type { OrganizationDetail } from '@/lib/types/user'
import { serverData } from './api'

/** Vue interne d'une organisation (membres et agents de vérification), lue une fois par requête. */
export const getManagedOrganization = cache((id: string) => serverData<OrganizationDetail>(`/organizations/${encodeURIComponent(id)}/manage`))
