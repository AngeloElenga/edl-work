import 'server-only'
import { cache } from 'react'
import type { ManagedJob } from '@/lib/types/recruitment'
import { serverData } from './api'

export const getManagedJob = cache((id: string) => serverData<ManagedJob>(`/manage/jobs/${encodeURIComponent(id)}`))
