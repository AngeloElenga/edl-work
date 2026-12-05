import Link from 'next/link'
import { CheckCircle2, Circle, FileText, Link2, ListChecks, Lock, PlayCircle, Type } from 'lucide-react'
import { duration } from '@/lib/trainings'
import type { LessonOutline, LessonType } from '@/lib/types/trainings'

const ICONS: Record<LessonType, typeof FileText> = { video: PlayCircle, document: FileText, text: Type, link: Link2, quiz: ListChecks }

type Item = LessonOutline & { completed?: boolean; locked?: boolean }

/**
 * Programme d'une formation, groupé par partie.
 * `href` construit le lien d'une leçon accessible (null = pas de lien).
 */
export function Syllabus({ sections, lessons, href }: {
  sections: { id: number; title: string }[]
  lessons: Item[]
  href?: (lesson: Item) => string | null
}) {
  const groups = [
    { id: null as number | null, title: null as string | null, items: lessons.filter((lesson) => lesson.section_id === null || !sections.some((s) => s.id === lesson.section_id)) },
    ...sections.map((section) => ({ id: section.id as number | null, title: section.title as string | null, items: lessons.filter((lesson) => lesson.section_id === section.id) })),
  ].filter((group) => group.items.length > 0)

  if (lessons.length === 0) return <p className="text-sm text-muted-foreground">Le programme détaillé sera publié prochainement.</p>

  return (
    <div className="space-y-5">
      {groups.map((group) => (
        <div key={group.id ?? 'none'}>
          {group.title && <h3 className="mb-2 text-sm font-bold tracking-wide text-muted-foreground">{group.title.toUpperCase()}</h3>}
          <ol className="divide-y divide-border overflow-hidden rounded-xl border border-border">
            {group.items.map((lesson) => {
              const Icon = ICONS[lesson.type]
              const link = href?.(lesson) ?? null
              const status = lesson.completed === undefined ? null : lesson.completed
                ? <CheckCircle2 size={17} className="shrink-0 text-emerald-600" aria-label="Terminée" />
                : lesson.locked ? <Lock size={15} className="shrink-0 text-muted-foreground" aria-label="Verrouillée" /> : <Circle size={17} className="shrink-0 text-muted-foreground" aria-label="À faire" />
              const body = (
                <>
                  <Icon size={18} className="shrink-0 text-primary" aria-hidden />
                  <span className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-medium">{lesson.title}</span>
                    <span className="text-xs text-muted-foreground">
                      {lesson.is_final_exam ? 'Examen final' : lesson.type_label}
                      {lesson.duration_minutes ? ` · ${duration(lesson.duration_minutes)}` : ''}
                    </span>
                  </span>
                  {lesson.is_preview && lesson.completed === undefined && <span className="rounded-full bg-secondary px-2 py-0.5 text-xs font-semibold text-primary">Aperçu gratuit</span>}
                  {status}
                </>
              )
              return (
                <li key={lesson.id}>
                  {link
                    ? <Link href={link} className="flex items-center gap-3 bg-card px-4 py-3 hover:bg-muted">{body}</Link>
                    : <div className="flex items-center gap-3 bg-card px-4 py-3">{body}</div>}
                </li>
              )
            })}
          </ol>
        </div>
      ))}
    </div>
  )
}
