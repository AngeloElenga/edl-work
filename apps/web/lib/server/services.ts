import 'server-only'
import { cache } from 'react'
import type { Contract, ManagedMission, ServiceCategory } from '@/lib/types/services'
import { serverData } from './api'

export const getServiceCategories = cache(() => serverData<ServiceCategory[]>('/service-categories', { auth: false, revalidate: 600 }))
export const getManagedMission = cache((id: string) => serverData<ManagedMission>(`/manage/missions/${encodeURIComponent(id)}`))
export const getContract = cache((id: string) => serverData<Contract>(`/contracts/${encodeURIComponent(id)}`))
