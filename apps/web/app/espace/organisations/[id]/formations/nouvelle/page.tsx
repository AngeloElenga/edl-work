import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { BackLink } from '@/components/espace/ui'
import { CourseForm } from '@/components/trainings/manage/course-form'
import { roleAtLeast } from '@/lib/organizations'
import { getManagedOrganization } from '@/lib/server/organization'
import { getCourseCategories } from '@/lib/server/trainings'

export const metadata: Metadata = { title: 'Nouvelle formation' }

export default async function NewCoursePage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  if (!roleAtLeast(organization.my_role, 'recruiter')) notFound()
  const categories = await getCourseCategories()

  return (
    <div className="max-w-3xl">
      <BackLink href={`/espace/organisations/${organization.id}/formations`}>Formations</BackLink>
      <h2 className="mb-1 mt-5 text-xl font-bold">Nouvelle formation</h2>
      <p className="mb-5 text-sm text-muted-foreground">Elle reste en brouillon : ajoutez ensuite le contenu et les séances, puis publiez-la.</p>
      <CourseForm organizationId={organization.id} categories={categories ?? []} />
    </div>
  )
}
