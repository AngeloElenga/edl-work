import type { Metadata } from 'next'
import { ContentEditor } from '@/components/trainings/manage/content-editor'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import { getFeatures } from '@/lib/server/session'
import { getManagedCourse } from '@/lib/server/trainings'
import type { ManagedLesson } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Contenu de la formation' }

export default async function CourseContentPage({ params }: { params: Promise<{ id: string; courseId: string }> }) {
  const { courseId } = await params
  const [course, content, features] = await Promise.all([
    getManagedCourse(courseId),
    serverData<{ sections: { id: number; title: string; position: number }[]; lessons: ManagedLesson[] }>(`/manage/courses/${encodeURIComponent(courseId)}/content`),
    getFeatures(),
  ])
  if (!content) return <Alert tone="error">Le contenu ne peut pas être chargé pour le moment.</Alert>

  return (
    <div className="max-w-4xl">
      <p className="mb-5 text-sm text-muted-foreground">
        {course!.format === 'in_person'
          ? 'Formation en présentiel : ajoutez si besoin des supports (documents, quiz) accessibles aux inscrits.'
          : 'Organisez le programme en parties et leçons. Les vidéos se publient par lien (YouTube, Vimeo) : elles ne sont pas stockées ici.'}
      </p>
      <ContentEditor
        courseId={course!.id}
        initialSections={content.sections}
        initialLessons={content.lessons}
        canEdit={course!.status !== 'suspended'}
        aiEnabled={Boolean(features.ai_course_assistant)}
      />
    </div>
  )
}
