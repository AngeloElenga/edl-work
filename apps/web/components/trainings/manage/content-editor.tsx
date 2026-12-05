'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { ArrowDown, ArrowUp, FileText, Link2, ListChecks, Pencil, PlayCircle, Plus, Trash2, Type, Upload } from 'lucide-react'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { duration, LESSON_TYPES } from '@/lib/trainings'
import type { LessonType, ManagedLesson } from '@/lib/types/trainings'
import { QuestionsEditor } from './questions-editor'

type Section = { id: number; title: string; position: number }
const ICONS: Record<LessonType, typeof FileText> = { video: PlayCircle, document: FileText, text: Type, link: Link2, quiz: ListChecks }

/** Programme d'une formation : parties, leçons (ordre, édition, documents, quiz). */
export function ContentEditor({ courseId, initialSections, initialLessons, canEdit, aiEnabled }: {
  courseId: string
  initialSections: Section[]
  initialLessons: ManagedLesson[]
  canEdit: boolean
  aiEnabled: boolean
}) {
  const router = useRouter()
  const [sections, setSections] = React.useState(initialSections)
  const [lessons, setLessons] = React.useState(initialLessons)
  const [editing, setEditing] = React.useState<ManagedLesson | 'new' | null>(null)
  const [newSection, setNewSection] = React.useState('')
  const [deleting, setDeleting] = React.useState<{ kind: 'lesson' | 'section'; id: string | number; label: string } | null>(null)
  const action = useAction()

  React.useEffect(() => { setSections(initialSections); setLessons(initialLessons) }, [initialSections, initialLessons])

  const groups = [
    { id: null as number | null, title: 'Sans partie' },
    ...sections.map((section) => ({ id: section.id as number | null, title: section.title })),
  ].map((group) => ({ ...group, items: lessons.filter((lesson) => (group.id === null ? lesson.section_id === null || !sections.some((s) => s.id === lesson.section_id) : lesson.section_id === group.id)) }))
  const ordered = groups.flatMap((group) => group.items)

  const saveOrder = (list: ManagedLesson[]) => action.run(async () => {
    const body = await api.put<{ data: { sections: Section[]; lessons: ManagedLesson[] } }>(`/manage/courses/${courseId}/order`, {
      lessons: list.map((lesson) => ({ id: lesson.id, section_id: lesson.section_id })),
    })
    setLessons(body.data.lessons)
  })

  const move = (lesson: ManagedLesson, direction: -1 | 1) => {
    const group = groups.find((g) => g.items.some((item) => item.id === lesson.id))!
    const index = group.items.findIndex((item) => item.id === lesson.id)
    const target = index + direction
    if (target < 0 || target >= group.items.length) return
    const items = [...group.items]
    ;[items[index], items[target]] = [items[target], items[index]]
    saveOrder(groups.flatMap((g) => (g.id === group.id ? items : g.items)))
  }

  const addSection = (event: React.FormEvent) => {
    event.preventDefault()
    const title = newSection.trim()
    if (title.length < 2) return
    action.run(async () => {
      const body = await api.post<{ data: Section }>(`/manage/courses/${courseId}/sections`, { title })
      setSections([...sections, body.data])
      setNewSection('')
    })
  }

  const [renaming, setRenaming] = React.useState<{ id: number; title: string } | null>(null)

  const renameSection = (event: React.FormEvent) => {
    event.preventDefault()
    if (!renaming) return
    const title = renaming.title.trim()
    if (title.length < 2) return
    action.run(async () => {
      await api.put(`/manage/sections/${renaming.id}`, { title })
      setSections(sections.map((item) => (item.id === renaming.id ? { ...item, title } : item)))
      setRenaming(null)
    })
  }

  const confirmDelete = () => action.run(async () => {
    if (!deleting) return
    if (deleting.kind === 'lesson') {
      await api.delete(`/manage/lessons/${deleting.id}`)
      setLessons(lessons.filter((lesson) => lesson.id !== deleting.id))
    } else {
      await api.delete(`/manage/sections/${deleting.id}`)
      setSections(sections.filter((section) => section.id !== deleting.id))
      setLessons(lessons.map((lesson) => (lesson.section_id === deleting.id ? { ...lesson, section_id: null } : lesson)))
    }
    setDeleting(null)
    router.refresh()
  })

  const onSaved = (lesson: ManagedLesson, created: boolean) => {
    setLessons((list) => (created ? [...list, lesson] : list.map((item) => (item.id === lesson.id ? lesson : item))))
    setEditing(lesson)
    router.refresh()
  }

  return (
    <div className="space-y-5">
      {action.error && !deleting && <Alert tone="error">{action.error.message}</Alert>}

      {groups.filter((group) => group.id !== null || group.items.length > 0).map((group) => (
        <section key={group.id ?? 'none'} className="rounded-xl border border-border bg-card">
          <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border px-5 py-3">
            {renaming && renaming.id === group.id ? (
              <form onSubmit={renameSection} className="flex flex-1 gap-2">
                <Input value={renaming.title} onChange={(e) => setRenaming({ ...renaming, title: e.target.value })} className="h-9" aria-label="Titre de la partie" maxLength={150} autoFocus />
                <Button type="submit" size="lg" disabled={action.pending}>OK</Button>
                <Button type="button" variant="ghost" size="lg" onClick={() => setRenaming(null)}>Annuler</Button>
              </form>
            ) : <h3 className="font-bold">{group.title}</h3>}
            {canEdit && group.id !== null && renaming?.id !== group.id && (
              <div className="flex gap-3 text-sm">
                <button type="button" onClick={() => setRenaming({ id: group.id!, title: group.title })} className="font-semibold text-primary">Renommer</button>
                <button type="button" onClick={() => setDeleting({ kind: 'section', id: group.id!, label: group.title })} className="font-semibold text-destructive">Supprimer</button>
              </div>
            )}
          </div>
          {group.items.length === 0 ? (
            <p className="px-5 py-4 text-sm text-muted-foreground">Aucune leçon dans cette partie.</p>
          ) : (
            <ol className="divide-y divide-border">
              {group.items.map((lesson, index) => {
                const Icon = ICONS[lesson.type]
                return (
                  <li key={lesson.id} className="flex flex-wrap items-center gap-3 px-5 py-3">
                    <Icon size={18} className="shrink-0 text-primary" aria-hidden />
                    <div className="min-w-0 flex-1">
                      <p className="truncate text-sm font-semibold">{lesson.title}</p>
                      <p className="text-xs text-muted-foreground">
                        {lesson.is_final_exam ? 'Examen final' : lesson.type_label}
                        {lesson.duration_minutes ? ` · ${duration(lesson.duration_minutes)}` : ''}
                        {lesson.type === 'quiz' && ` · ${lesson.questions?.length ?? 0} question(s)`}
                        {lesson.type === 'document' && !lesson.file && ' · document manquant'}
                        {lesson.is_preview && ' · aperçu gratuit'}
                      </p>
                    </div>
                    {canEdit && (
                      <div className="flex items-center gap-1">
                        <button type="button" onClick={() => move(lesson, -1)} disabled={index === 0 || action.pending} aria-label="Monter" className="rounded p-1.5 hover:bg-muted disabled:opacity-30"><ArrowUp size={15} /></button>
                        <button type="button" onClick={() => move(lesson, 1)} disabled={index === group.items.length - 1 || action.pending} aria-label="Descendre" className="rounded p-1.5 hover:bg-muted disabled:opacity-30"><ArrowDown size={15} /></button>
                        <button type="button" onClick={() => setEditing(lesson)} aria-label={`Modifier ${lesson.title}`} className="rounded p-1.5 text-primary hover:bg-muted"><Pencil size={15} /></button>
                        <button type="button" onClick={() => setDeleting({ kind: 'lesson', id: lesson.id, label: lesson.title })} aria-label={`Supprimer ${lesson.title}`} className="rounded p-1.5 text-destructive hover:bg-muted"><Trash2 size={15} /></button>
                      </div>
                    )}
                  </li>
                )
              })}
            </ol>
          )}
        </section>
      ))}

      {ordered.length === 0 && <p className="rounded-xl border border-dashed border-border p-6 text-center text-sm text-muted-foreground">Aucune leçon pour le moment. Ajoutez des textes, vidéos, documents ou quiz.</p>}

      {canEdit && (
        <div className="flex flex-wrap items-end gap-3">
          <Button size="xl" onClick={() => setEditing('new')}><Plus className="size-4" aria-hidden />Ajouter une leçon</Button>
          <form onSubmit={addSection} className="flex gap-2">
            <Input value={newSection} onChange={(e) => setNewSection(e.target.value)} placeholder="Nouvelle partie (ex. Module 1)" aria-label="Titre de la nouvelle partie" className="h-12" maxLength={150} />
            <Button type="submit" variant="outline" size="xl" disabled={newSection.trim().length < 2 || action.pending}>Ajouter la partie</Button>
          </form>
        </div>
      )}

      {editing && (
        <LessonDialog
          courseId={courseId}
          lesson={editing === 'new' ? null : editing}
          sections={sections}
          aiEnabled={aiEnabled}
          onSaved={onSaved}
          onClose={() => setEditing(null)}
        />
      )}

      <ConfirmDialog open={deleting !== null} title={deleting?.kind === 'section' ? 'Supprimer la partie ?' : 'Supprimer la leçon ?'} pending={action.pending} error={action.error} onConfirm={confirmDelete} onClose={() => setDeleting(null)}>
        <p>« {deleting?.label} » {deleting?.kind === 'section' ? 'sera supprimée ; ses leçons sont conservées hors partie.' : 'sera supprimée, avec la progression des apprenants sur cette leçon.'}</p>
      </ConfirmDialog>
    </div>
  )
}

function LessonDialog({ courseId, lesson, sections, aiEnabled, onSaved, onClose }: {
  courseId: string
  lesson: ManagedLesson | null
  sections: Section[]
  aiEnabled: boolean
  onSaved: (lesson: ManagedLesson, created: boolean) => void
  onClose: () => void
}) {
  const { pending, error, run } = useAction()
  const upload = useAction()
  const [saved, setSaved] = React.useState(false)
  const file = React.useRef<HTMLInputElement>(null)
  const [form, setForm] = React.useState({
    title: lesson?.title ?? '',
    type: lesson?.type ?? 'text' as LessonType,
    section_id: lesson?.section_id ? String(lesson.section_id) : '',
    content: lesson?.content ?? '',
    video_url: lesson?.video_url ?? '',
    external_url: lesson?.external_url ?? '',
    duration_minutes: lesson?.duration_minutes ? String(lesson.duration_minutes) : '',
    is_preview: lesson?.is_preview ?? false,
    is_final_exam: lesson?.is_final_exam ?? false,
    pass_score: lesson?.pass_score ? String(lesson.pass_score) : '',
    max_attempts: lesson?.max_attempts ? String(lesson.max_attempts) : '',
  })

  const set = (name: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) => {
    setSaved(false)
    const value = event.target.type === 'checkbox' ? (event.target as HTMLInputElement).checked : event.target.value
    setForm((current) => ({ ...current, [name]: value }))
  }

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    const quiz = form.type === 'quiz'
    const body = {
      title: form.title,
      type: form.type,
      section_id: form.section_id ? Number(form.section_id) : null,
      content: form.content || null,
      video_url: form.type === 'video' ? form.video_url || null : null,
      external_url: form.type === 'link' ? form.external_url || null : null,
      duration_minutes: form.duration_minutes ? Number(form.duration_minutes) : null,
      is_preview: form.is_preview,
      is_final_exam: quiz && form.is_final_exam,
      pass_score: quiz && form.pass_score ? Number(form.pass_score) : null,
      max_attempts: quiz && form.max_attempts ? Number(form.max_attempts) : null,
    }
    run(async () => {
      const result = lesson
        ? await api.put<{ data: ManagedLesson }>(`/manage/lessons/${lesson.id}`, body)
        : await api.post<{ data: ManagedLesson }>(`/manage/courses/${courseId}/lessons`, body)
      setSaved(true)
      onSaved(result.data, !lesson)
    })
  }

  const sendFile = (selected: File) => upload.run(async () => {
    const data = new FormData()
    data.append('file', selected)
    const result = await api.post<{ data: ManagedLesson }>(`/manage/lessons/${lesson!.id}/file`, data)
    onSaved(result.data, false)
  })

  const err = (name: string) => error?.field(name)

  return (
    <Dialog open onClose={onClose} title={lesson ? 'Modifier la leçon' : 'Nouvelle leçon'} className="w-[min(100%-2rem,760px)]">
      <form onSubmit={submit} className="space-y-4" noValidate>
        {error && <Alert tone="error">{Object.keys(error.errors).length ? 'Certains champs sont à corriger.' : error.message}</Alert>}
        {saved && <Alert tone="success">{lesson ? 'Leçon enregistrée.' : 'Leçon ajoutée.'}</Alert>}
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Titre" htmlFor="lesson-title" error={err('title')} className="sm:col-span-2"><Input {...fieldProps('lesson-title', err('title'))} value={form.title} onChange={set('title')} maxLength={150} /></Field>
          <Field label="Type" htmlFor="lesson-type" error={err('type')}>
            <Select {...fieldProps('lesson-type', err('type'))} value={form.type} onChange={set('type')}>{LESSON_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select>
          </Field>
          <Field label="Partie" htmlFor="lesson-section" error={err('section_id')}>
            <Select {...fieldProps('lesson-section', err('section_id'))} value={form.section_id} onChange={set('section_id')}>
              <option value="">Sans partie</option>
              {sections.map((section) => <option key={section.id} value={section.id}>{section.title}</option>)}
            </Select>
          </Field>
          {form.type === 'video' && <Field label="Lien de la vidéo" htmlFor="lesson-video" error={err('video_url')} hint="YouTube ou Vimeo s’affichent dans la page ; les autres liens s’ouvrent à part." className="sm:col-span-2"><Input {...fieldProps('lesson-video', err('video_url'))} type="url" value={form.video_url} onChange={set('video_url')} placeholder="https://www.youtube.com/watch?v=…" /></Field>}
          {form.type === 'link' && <Field label="Lien de la ressource" htmlFor="lesson-link" error={err('external_url')} className="sm:col-span-2"><Input {...fieldProps('lesson-link', err('external_url'))} type="url" value={form.external_url} onChange={set('external_url')} /></Field>}
          <Field label={form.type === 'text' ? 'Contenu' : form.type === 'quiz' ? 'Consignes (facultatif)' : 'Texte d’accompagnement (facultatif)'} htmlFor="lesson-content" error={err('content')} className="sm:col-span-2">
            <Textarea {...fieldProps('lesson-content', err('content'))} value={form.content} onChange={set('content')} rows={form.type === 'text' ? 10 : 3} />
          </Field>
          <Field label="Durée (minutes)" htmlFor="lesson-duration" error={err('duration_minutes')}><Input {...fieldProps('lesson-duration', err('duration_minutes'))} type="number" min={1} value={form.duration_minutes} onChange={set('duration_minutes')} /></Field>
          <label className="flex items-center gap-2 self-end pb-3 text-sm"><input type="checkbox" checked={form.is_preview} onChange={set('is_preview')} className="size-4 accent-primary" />Aperçu gratuit (visible sans inscription)</label>
          {form.type === 'quiz' && (
            <>
              <label className="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" checked={form.is_final_exam} onChange={set('is_final_exam')} className="size-4 accent-primary" />Examen final (compte pour l’attestation de réussite, corrections non affichées)</label>
              <Field label="Note de réussite (%)" htmlFor="lesson-pass" error={err('pass_score')} hint="Vide = celle de la formation."><Input {...fieldProps('lesson-pass', err('pass_score'))} type="number" min={1} max={100} value={form.pass_score} onChange={set('pass_score')} /></Field>
              <Field label="Tentatives maximum" htmlFor="lesson-attempts" error={err('max_attempts')} hint="Vide = illimité."><Input {...fieldProps('lesson-attempts', err('max_attempts'))} type="number" min={1} max={20} value={form.max_attempts} onChange={set('max_attempts')} /></Field>
            </>
          )}
        </div>
        <div className="flex justify-end gap-2">
          <Button type="button" variant="outline" size="xl" onClick={onClose}>Fermer</Button>
          <Button type="submit" size="xl" disabled={pending}>{pending && <Spinner />} {lesson ? 'Enregistrer' : 'Ajouter la leçon'}</Button>
        </div>
      </form>

      {lesson && lesson.type === 'document' && (
        <div className="mt-6 border-t border-border pt-5">
          <h3 className="font-bold">Document</h3>
          <p className="mt-1 text-sm text-muted-foreground">{lesson.file ? `Fichier actuel : ${lesson.file.name}` : 'Aucun fichier pour le moment.'} PDF, Word, PowerPoint, Excel, images ou ZIP, 20 Mo au plus. Seuls les inscrits peuvent le télécharger.</p>
          <input ref={file} type="file" className="hidden" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.odt,.odp,.ods,.txt,.zip,.jpg,.jpeg,.png" onChange={(e) => { const selected = e.target.files?.[0]; if (selected) sendFile(selected); e.target.value = '' }} />
          <Button variant="outline" size="xl" className="mt-3" onClick={() => file.current?.click()} disabled={upload.pending}>{upload.pending ? <Spinner /> : <Upload className="size-4" aria-hidden />}{lesson.file ? 'Remplacer le document' : 'Téléverser le document'}</Button>
          {upload.error && <p role="alert" className="mt-2 text-sm text-destructive">{upload.error.field('file') ?? upload.error.message}</p>}
        </div>
      )}

      {lesson && lesson.type === 'quiz' && (
        <div className="mt-6 border-t border-border pt-5">
          <QuestionsEditor key={lesson.id} lesson={lesson} aiEnabled={aiEnabled} onSaved={(updated) => onSaved(updated, false)} />
        </div>
      )}
      {!lesson && (form.type === 'quiz' || form.type === 'document') && <p className="mt-4 text-sm text-muted-foreground">{form.type === 'quiz' ? 'Ajoutez la leçon, puis rédigez ses questions.' : 'Ajoutez la leçon, puis téléversez le document.'}</p>}
    </Dialog>
  )
}
