import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft } from 'lucide-react'
import { LessonContent } from '@/components/trainings/lesson-content'
import { QuizPlayer } from '@/components/trainings/quiz-player'
import { serverData } from '@/lib/server/api'
import type { Lesson } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Aperçu de la formation' }

export default async function PreviewPage({ params }: { params: Promise<{ slug: string; lessonId: string }> }) {
  const { slug, lessonId } = await params
  const lesson = await serverData<Lesson>(`/courses/${encodeURIComponent(slug)}/lessons/${encodeURIComponent(lessonId)}/preview`)
  if (!lesson) notFound()

  return (
    <div className="container-site max-w-3xl py-12">
      <Link href={`/formations/${slug}`} className="inline-flex items-center gap-2 text-sm font-semibold text-primary"><ArrowLeft size={16} /> Retour à la formation</Link>
      <p className="mt-6 text-xs font-bold tracking-[.15em] text-primary">APERÇU GRATUIT · {lesson.type_label.toUpperCase()}</p>
      <h1 className="mt-2 text-3xl font-bold">{lesson.title}</h1>
      <div className="mt-8 rounded-xl border border-border bg-card p-6 sm:p-8">
        {lesson.type === 'quiz' ? <QuizPlayer lesson={lesson} enrollmentId={null} /> : <LessonContent lesson={lesson} />}
      </div>
    </div>
  )
}
