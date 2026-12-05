import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { CheckCircle2, ChevronLeft } from 'lucide-react'
import { BackLink } from '@/components/espace/ui'
import { CompleteLesson } from '@/components/trainings/learner-actions'
import { LessonContent } from '@/components/trainings/lesson-content'
import { QuizPlayer } from '@/components/trainings/quiz-player'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import type { EnrollmentDetail, Lesson } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Leçon' }

export default async function LessonPage({ params }: { params: Promise<{ id: string; lessonId: string }> }) {
  const { id, lessonId } = await params
  const [detail, lesson] = await Promise.all([
    serverData<EnrollmentDetail>(`/me/enrollments/${encodeURIComponent(id)}`),
    serverData<Lesson>(`/me/enrollments/${encodeURIComponent(id)}/lessons/${encodeURIComponent(lessonId)}`),
  ])
  if (!detail) notFound()

  const index = detail.lessons.findIndex((item) => item.id === lessonId)
  const previous = index > 0 ? detail.lessons[index - 1] : null
  const following = detail.lessons.slice(index + 1).find((item) => !item.locked) ?? null
  const base = `/espace/formations/${id}`

  return (
    <div className="max-w-3xl">
      <BackLink href={base}>{detail.enrollment.course.title}</BackLink>
      {!lesson ? (
        <Alert tone="error" className="mt-6">Cette leçon n’est pas accessible : le contenu s’ouvre dès que l’organisme a confirmé votre inscription.</Alert>
      ) : (
        <>
          <p className="mt-6 text-xs font-bold tracking-[.13em] text-primary">
            LEÇON {index + 1} SUR {detail.lessons.length} · {(lesson.is_final_exam ? 'Examen final' : lesson.type_label).toUpperCase()}
          </p>
          <h1 className="mt-2 flex items-start gap-2 text-3xl font-bold tracking-tight">
            {lesson.title}
            {lesson.progress?.completed && <CheckCircle2 className="mt-1.5 shrink-0 text-emerald-600" aria-label="Terminée" />}
          </h1>

          <div className="mt-6 rounded-xl border border-border bg-card p-5 sm:p-8">
            {lesson.type === 'quiz'
              ? <QuizPlayer lesson={lesson} enrollmentId={detail.enrollment.status === 'active' || detail.enrollment.status === 'completed' ? id : null} />
              : <LessonContent lesson={lesson} />}
          </div>

          <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
            {previous ? <Link href={`${base}/lecons/${previous.id}`} className="inline-flex items-center gap-1 text-sm font-semibold text-primary"><ChevronLeft size={16} />{previous.title}</Link> : <span />}
            {lesson.type !== 'quiz'
              ? <CompleteLesson enrollmentId={id} lessonId={lesson.id} completed={Boolean(lesson.progress?.completed)} nextHref={following ? `${base}/lecons/${following.id}` : null} />
              : following && <Link href={`${base}/lecons/${following.id}`} className="text-sm font-semibold text-primary">Leçon suivante →</Link>}
          </div>
        </>
      )}
    </div>
  )
}
