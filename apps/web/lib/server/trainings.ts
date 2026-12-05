import 'server-only'
import { cache } from 'react'
import type { ManagedCourse } from '@/lib/types/trainings'
import { serverData } from './api'

export const getManagedCourse = cache((id: string) => serverData<ManagedCourse>(`/manage/courses/${encodeURIComponent(id)}`))
export const getCourseCategories = cache(() => serverData<{ id: number; name: string }[]>('/course-categories', { auth: false, revalidate: 3600 }))
