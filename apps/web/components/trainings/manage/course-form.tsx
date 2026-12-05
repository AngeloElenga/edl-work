'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { X } from 'lucide-react'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { CERTIFICATE_TYPES, COURSE_FORMATS, COURSE_LEVELS, LANGUAGES } from '@/lib/trainings'
import type { ManagedCourse } from '@/lib/types/trainings'

const card = 'rounded-xl border border-border bg-card p-5 sm:p-6'

/** Création (brouillon) ou réglages d'une formation. Le contenu et les séances se gèrent ensuite. */
export function CourseForm({ organizationId, course, categories }: { organizationId: string; course?: ManagedCourse; categories: { id: number; name: string }[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [saved, setSaved] = React.useState(false)
  const [form, setForm] = React.useState({
    title: course?.title ?? '',
    summary: course?.summary ?? '',
    description: course?.description ?? '',
    objectives: course?.objectives ?? '',
    prerequisites: course?.prerequisites ?? '',
    audience: course?.audience ?? '',
    category_id: course?.category_id ? String(course.category_id) : '',
    format: course?.format ?? 'online',
    level: course?.level ?? 'all',
    language: course?.language ?? 'fr',
    visibility: course?.visibility ?? 'public',
    duration_hours: course?.duration_hours ? String(course.duration_hours) : '',
    capacity: course?.capacity ? String(course.capacity) : '',
    enrollment_deadline: course?.enrollment_deadline ?? '',
    paid: course ? !course.price.free : false,
    price_amount: course?.price.amount ? String(course.price.amount) : '',
    price_currency: course?.price.currency ?? 'USD',
    certificate_type: course?.certificate_type ?? 'completion',
    pass_score: String(course?.pass_score ?? 70),
    attendance_threshold: String(course?.attendance_threshold ?? 80),
  })
  const [skills, setSkills] = React.useState<string[]>(course?.skills ?? [])
  const [skillInput, setSkillInput] = React.useState('')

  const set = (name: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) => {
    setSaved(false)
    const value = event.target.type === 'checkbox' ? (event.target as HTMLInputElement).checked : event.target.value
    setForm((current) => ({ ...current, [name]: value }))
  }

  const addSkill = () => {
    const name = skillInput.trim()
    if (name.length >= 2 && skills.length < 20 && !skills.some((skill) => skill.toLowerCase() === name.toLowerCase())) setSkills([...skills, name])
    setSkillInput('')
  }

  const sessions = form.format !== 'online'
  const certificates = CERTIFICATE_TYPES.filter((item) => item.value !== 'participation' || sessions)

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    const body = {
      title: form.title,
      summary: form.summary,
      description: form.description,
      objectives: form.objectives || null,
      prerequisites: form.prerequisites || null,
      audience: form.audience || null,
      category_id: form.category_id ? Number(form.category_id) : null,
      format: form.format,
      level: form.level,
      language: form.language,
      visibility: form.visibility,
      duration_hours: form.duration_hours ? Number(form.duration_hours) : null,
      capacity: form.capacity ? Number(form.capacity) : null,
      enrollment_deadline: form.enrollment_deadline || null,
      price_amount: form.paid && form.price_amount ? Number(form.price_amount) : null,
      price_currency: form.paid && form.price_amount ? form.price_currency : null,
      certificate_type: form.certificate_type === 'participation' && !sessions ? 'completion' : form.certificate_type,
      pass_score: Number(form.pass_score),
      attendance_threshold: Number(form.attendance_threshold),
      skills,
    }
    run(async () => {
      if (course) {
        await api.put(`/manage/courses/${course.id}`, body)
        setSaved(true)
        router.refresh()
      } else {
        const created = await api.post<{ data: { id: string } }>(`/organizations/${organizationId}/courses`, body)
        router.push(`/espace/organisations/${organizationId}/formations/${created.data.id}/contenu`)
        router.refresh()
      }
    })
  }

  const err = (name: string) => error?.field(name)

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      {error && <Alert tone="error">{Object.keys(error.errors).length ? 'Certains champs sont à corriger.' : error.message}</Alert>}
      {saved && <Alert tone="success">Formation enregistrée.</Alert>}

      <section className={card}>
        <h2 className="text-lg font-bold">La formation</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <Field label="Titre" htmlFor="title" error={err('title')} className="sm:col-span-2"><Input {...fieldProps('title', err('title'))} value={form.title} onChange={set('title')} maxLength={150} placeholder="Ex. Comptabilité OHADA pour débutants" /></Field>
          <Field label="Résumé" htmlFor="summary" error={err('summary')} hint="Une ou deux phrases affichées dans le catalogue." className="sm:col-span-2"><Input {...fieldProps('summary', err('summary'))} value={form.summary} onChange={set('summary')} maxLength={300} /></Field>
          <Field label="Description" htmlFor="description" error={err('description')} className="sm:col-span-2"><Textarea {...fieldProps('description', err('description'))} value={form.description} onChange={set('description')} rows={6} maxLength={20000} /></Field>
          <Field label="Objectifs : ce que l’apprenant saura faire" htmlFor="objectives" error={err('objectives')} className="sm:col-span-2"><Textarea {...fieldProps('objectives', err('objectives'))} value={form.objectives} onChange={set('objectives')} rows={4} placeholder="- Tenir un journal comptable&#10;- Établir un bilan simple" /></Field>
          <Field label="Prérequis" htmlFor="prerequisites" error={err('prerequisites')}><Textarea {...fieldProps('prerequisites', err('prerequisites'))} value={form.prerequisites} onChange={set('prerequisites')} rows={3} /></Field>
          <Field label="Public visé" htmlFor="audience" error={err('audience')}><Textarea {...fieldProps('audience', err('audience'))} value={form.audience} onChange={set('audience')} rows={3} /></Field>
          <Field label="Catégorie" htmlFor="category_id" error={err('category_id')}>
            <Select {...fieldProps('category_id', err('category_id'))} value={form.category_id} onChange={set('category_id')}>
              <option value="">Choisir</option>
              {categories.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
            </Select>
          </Field>
          <Field label="Niveau" htmlFor="level" error={err('level')}>
            <Select {...fieldProps('level', err('level'))} value={form.level} onChange={set('level')}>{COURSE_LEVELS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select>
          </Field>
          <Field label="Langue" htmlFor="language" error={err('language')}>
            <Select {...fieldProps('language', err('language'))} value={form.language} onChange={set('language')}>{Object.entries(LANGUAGES).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</Select>
          </Field>
          <Field label="Durée totale (heures)" htmlFor="duration_hours" error={err('duration_hours')}><Input {...fieldProps('duration_hours', err('duration_hours'))} type="number" min={1} value={form.duration_hours} onChange={set('duration_hours')} /></Field>
        </div>
        <div className="mt-5">
          <p className="text-sm font-semibold">Compétences travaillées</p>
          <p className="text-sm text-muted-foreground">Elles servent à recommander la formation aux personnes à qui elles manquent.</p>
          <div className="mt-2 flex gap-2">
            <Input value={skillInput} onChange={(e) => setSkillInput(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addSkill() } }} placeholder="Ex. Comptabilité OHADA" aria-label="Compétence" maxLength={100} />
            <button type="button" onClick={addSkill} className="shrink-0 rounded-lg border border-border px-4 text-sm font-semibold hover:bg-muted">Ajouter</button>
          </div>
          <ul className="mt-3 flex flex-wrap gap-2">
            {skills.map((skill) => (
              <li key={skill} className="inline-flex items-center gap-1.5 rounded-md bg-secondary px-2.5 py-1.5 text-xs font-medium text-primary">
                {skill}<button type="button" onClick={() => setSkills(skills.filter((item) => item !== skill))} aria-label={`Retirer ${skill}`}><X size={13} /></button>
              </li>
            ))}
          </ul>
        </div>
      </section>

      <section className={card}>
        <h2 className="text-lg font-bold">Modalité et accès</h2>
        <fieldset className="mt-5">
          <legend className="text-sm font-semibold">Modalité</legend>
          <div className="mt-2 grid gap-2 sm:grid-cols-3">
            {COURSE_FORMATS.map((item) => (
              <label key={item.value} className={`cursor-pointer rounded-lg border p-3 text-sm ${form.format === item.value ? 'border-primary bg-secondary' : 'border-border hover:bg-muted'}`}>
                <input type="radio" name="format" value={item.value} checked={form.format === item.value} onChange={set('format')} className="sr-only" />
                <span className="font-semibold">{item.label}</span>
                <span className="mt-1 block text-muted-foreground">{item.hint}</span>
              </label>
            ))}
          </div>
        </fieldset>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <Field label="Ouverte à" htmlFor="visibility" error={err('visibility')} hint={form.visibility === 'internal' ? 'Invisible du catalogue : vous inscrivez vous-même les membres de l’organisation.' : undefined}>
            <Select {...fieldProps('visibility', err('visibility'))} value={form.visibility} onChange={set('visibility')}>
              <option value="public">Tout le monde (catalogue)</option>
              <option value="internal">Membres de l’organisation uniquement</option>
            </Select>
          </Field>
          <Field label="Nombre de places" htmlFor="capacity" error={err('capacity')} hint="Vide = illimité."><Input {...fieldProps('capacity', err('capacity'))} type="number" min={1} value={form.capacity} onChange={set('capacity')} /></Field>
          <Field label="Date limite d’inscription" htmlFor="enrollment_deadline" error={err('enrollment_deadline')}><Input {...fieldProps('enrollment_deadline', err('enrollment_deadline'))} type="date" value={form.enrollment_deadline} onChange={set('enrollment_deadline')} /></Field>
        </div>
        <label className="mt-5 flex items-center gap-2 text-sm font-semibold">
          <input type="checkbox" checked={form.paid} onChange={set('paid')} className="size-4 accent-primary" />Formation payante
        </label>
        {form.paid && (
          <div className="mt-3 grid gap-4 sm:grid-cols-2">
            <Field label="Prix" htmlFor="price_amount" error={err('price_amount')}><Input {...fieldProps('price_amount', err('price_amount'))} type="number" min={1} value={form.price_amount} onChange={set('price_amount')} /></Field>
            <Field label="Devise" htmlFor="price_currency" error={err('price_currency')}>
              <Select {...fieldProps('price_currency', err('price_currency'))} value={form.price_currency} onChange={set('price_currency')}><option value="USD">USD</option><option value="CDF">CDF</option></Select>
            </Field>
            <Alert tone="info" className="sm:col-span-2">Le paiement en ligne n’est pas encore disponible : l’apprenant vous règle directement, puis vous confirmez son règlement dans la liste des inscrits. Son accès s’ouvre à ce moment.</Alert>
          </div>
        )}
      </section>

      <section className={card}>
        <h2 className="text-lg font-bold">Attestation</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <Field label="Type d’attestation" htmlFor="certificate_type" error={err('certificate_type')} hint={CERTIFICATE_TYPES.find((item) => item.value === form.certificate_type)?.hint} className="sm:col-span-2">
            <Select {...fieldProps('certificate_type', err('certificate_type'))} value={form.certificate_type} onChange={set('certificate_type')}>
              {certificates.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
            </Select>
          </Field>
          {form.certificate_type === 'achievement' && <Field label="Note de réussite (%)" htmlFor="pass_score" error={err('pass_score')}><Input {...fieldProps('pass_score', err('pass_score'))} type="number" min={1} max={100} value={form.pass_score} onChange={set('pass_score')} /></Field>}
          {sessions && form.certificate_type !== 'none' && <Field label="Présence minimale (%)" htmlFor="attendance_threshold" error={err('attendance_threshold')}><Input {...fieldProps('attendance_threshold', err('attendance_threshold'))} type="number" min={1} max={100} value={form.attendance_threshold} onChange={set('attendance_threshold')} /></Field>}
        </div>
        <p className="mt-3 text-xs leading-5 text-muted-foreground">Les attestations sont délivrées sous votre responsabilité et vérifiables en ligne. N’indiquez pas qu’il s’agit d’un diplôme d’État.</p>
      </section>

      <button type="submit" className={primaryButton} disabled={pending}>{pending && <Spinner />} {course ? 'Enregistrer' : 'Créer le brouillon'}</button>
    </form>
  )
}
