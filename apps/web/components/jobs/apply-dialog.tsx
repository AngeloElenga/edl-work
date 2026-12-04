'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { FileText, Upload } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button, buttonVariants } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { Resume } from '@/lib/types/applications'
import type { Job } from '@/lib/types/jobs'
import { cn } from '@/lib/utils'

export function ApplyDialog({ job, open, onClose }: { job: Job; open: boolean; onClose: () => void }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const upload = useAction()
  const [resumes, setResumes] = React.useState<Resume[] | null>(null)
  const [resumeId, setResumeId] = React.useState<number | null>(null)
  const [coverLetter, setCoverLetter] = React.useState('')
  const [answers, setAnswers] = React.useState<string[]>(() => job.questions.map(() => ''))
  const [done, setDone] = React.useState(false)
  const fileInput = React.useRef<HTMLInputElement>(null)

  React.useEffect(() => {
    if (!open || resumes) return
    api.get<{ data: Resume[] }>('/me/resumes')
      .then((body) => {
        setResumes(body.data)
        setResumeId(body.data.find((resume) => resume.is_default)?.id ?? body.data[0]?.id ?? null)
      })
      .catch(() => setResumes([]))
  }, [open, resumes])

  const uploadResume = (file: File) => upload.run(async () => {
    const form = new FormData()
    form.append('file', file)
    form.append('title', file.name.replace(/\.[^.]+$/, '').slice(0, 100))
    const body = await api.post<{ data: Resume }>('/me/resumes', form)
    setResumes((current) => [body.data, ...(current ?? [])])
    setResumeId(body.data.id)
  })

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.post(`/jobs/${job.id}/apply`, { resume_id: resumeId, cover_letter: coverLetter || null, answers })
      setDone(true)
      router.refresh()
    })
  }

  if (done) {
    return (
      <Dialog open={open} onClose={onClose} title="Candidature envoyée">
        <Alert tone="success">Votre candidature pour « {job.title} » a été transmise à {job.organization.name}. Vous serez prévenu à chaque étape.</Alert>
        <div className="mt-5 flex justify-end gap-2">
          <Button variant="outline" size="xl" onClick={onClose}>Fermer</Button>
          <Link href="/espace/emploi/candidatures" className={buttonVariants({ size: 'xl' })}>Suivre mes candidatures</Link>
        </div>
      </Dialog>
    )
  }

  return (
    <Dialog open={open} onClose={onClose} title={`Postuler : ${job.title}`}>
      <form onSubmit={submit} className="space-y-5" noValidate>
        {error && Object.keys(error.errors).length === 0 && <Alert tone="error">{error.message}</Alert>}

        <fieldset className="space-y-2">
          <legend className="text-sm font-semibold">CV</legend>
          {resumes === null ? (
            <p className="flex items-center gap-2 text-sm text-muted-foreground"><Spinner /> Chargement de vos CV…</p>
          ) : (
            <div className="space-y-2">
              {resumes.map((resume) => (
                <label key={resume.id} className={cn('flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm', resumeId === resume.id ? 'border-primary bg-secondary' : 'border-border hover:bg-muted')}>
                  <input type="radio" name="resume" checked={resumeId === resume.id} onChange={() => setResumeId(resume.id)} className="accent-primary" />
                  <FileText className="size-4 text-primary" aria-hidden />
                  <span className="min-w-0 flex-1 truncate">{resume.title ?? resume.original_name}</span>
                  {resume.is_default && <span className="text-xs text-muted-foreground">Par défaut</span>}
                </label>
              ))}
              <label className={cn('flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm', resumeId === null ? 'border-primary bg-secondary' : 'border-border hover:bg-muted')}>
                <input type="radio" name="resume" checked={resumeId === null} onChange={() => setResumeId(null)} className="accent-primary" />
                Postuler sans CV (mon profil suffit)
              </label>
              <input ref={fileInput} type="file" accept=".pdf,.doc,.docx" className="sr-only" onChange={(e) => { const file = e.target.files?.[0]; if (file) uploadResume(file); e.target.value = '' }} />
              <Button type="button" variant="outline" size="lg" onClick={() => fileInput.current?.click()} disabled={upload.pending}>
                {upload.pending ? <Spinner /> : <Upload className="size-4" aria-hidden />} Ajouter un CV (PDF ou Word, 5 Mo)
              </Button>
              {upload.error && <p role="alert" className="text-sm text-destructive">{upload.error.field('file') ?? upload.error.message}</p>}
            </div>
          )}
        </fieldset>

        <Field label="Lettre de motivation (facultative)" htmlFor="cover_letter" error={error?.field('cover_letter')}>
          <Textarea id="cover_letter" value={coverLetter} onChange={(e) => setCoverLetter(e.target.value)} maxLength={5000} rows={5} placeholder="Pourquoi ce poste vous intéresse, ce que vous apporterez…" />
        </Field>

        {job.questions.map((question) => (
          <Field key={question.index} label={`${question.label}${question.required ? ' *' : ''}`} htmlFor={`answer-${question.index}`} error={error?.field(`answers.${question.index}`)}>
            <Textarea id={`answer-${question.index}`} value={answers[question.index] ?? ''} rows={3} maxLength={2000} required={question.required}
              onChange={(e) => setAnswers((current) => current.map((value, i) => (i === question.index ? e.target.value : value)))} />
          </Field>
        ))}

        <div className="flex justify-end gap-2">
          <Button type="button" variant="outline" size="xl" onClick={onClose}>Annuler</Button>
          <Button type="submit" size="xl" disabled={pending || resumes === null}>{pending && <Spinner />} Envoyer ma candidature</Button>
        </div>
      </form>
    </Dialog>
  )
}
