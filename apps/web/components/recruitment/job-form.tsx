'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Plus, X } from 'lucide-react'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useSession } from '@/components/providers/session-provider'
import { JobDraftAssistant, type JobDraft } from './job-draft-assistant'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { CONTRACT_TYPES, EDUCATION_LEVELS, SALARY_PERIODS, WORKPLACE_TYPES, WORK_SCHEDULES } from '@/lib/jobs'
import { LocationFields, locationFrom, locationPayload } from '@/components/geo/location-fields'
import type { City, JobCategory } from '@/lib/types/jobs'
import type { ManagedJob } from '@/lib/types/recruitment'

const card = 'rounded-xl border border-border bg-card p-5 sm:p-6'

type Props = { organizationId: string; job?: ManagedJob; categories: JobCategory[]; cities: City[] }

/** Création (brouillon) ou modification d'une offre. La publication se fait ensuite, en un clic. */
export function JobForm({ organizationId, job, categories, cities }: Props) {
  const router = useRouter()
  const { enabled } = useSession()
  const { pending, error, run } = useAction()
  const [saved, setSaved] = React.useState(false)
  const [form, setForm] = React.useState({
    title: job?.title ?? '',
    category_id: job?.category_id ? String(job.category_id) : '',
    contract_type: job?.contract_type ?? 'cdi',
    work_schedule: job?.work_schedule ?? 'full_time',
    workplace_type: job?.workplace_type ?? 'on_site',
    positions_count: String(job?.positions_count ?? 1),
    description: job?.description ?? '',
    missions: job?.missions ?? '',
    requirements: job?.requirements ?? '',
    special_conditions: job?.special_conditions ?? '',
    education_level: job?.education_level ?? '',
    experience_min_years: job?.experience_min_years != null ? String(job.experience_min_years) : '',
    salary_min: job?.salary_internal.min != null ? String(job.salary_internal.min) : '',
    salary_max: job?.salary_internal.max != null ? String(job.salary_internal.max) : '',
    salary_currency: job?.salary_internal.currency ?? 'USD',
    salary_period: job?.salary_internal.period ?? 'month',
    address: job?.location.address ?? '',
    application_deadline: job?.application_deadline ?? '',
  })
  const [salaryVisible, setSalaryVisible] = React.useState(job?.salary_visible ?? true)
  const [skills, setSkills] = React.useState<{ name: string; required: boolean }[]>(job?.skills ?? [])
  const [skillInput, setSkillInput] = React.useState('')
  const [questions, setQuestions] = React.useState<{ label: string; required: boolean }[]>(job?.questions.map(({ label, required }) => ({ label, required })) ?? [])
  const [position, setPosition] = React.useState<{ latitude: number; longitude: number } | null>(
    job?.location.latitude != null && job.location.longitude != null ? { latitude: job.location.latitude, longitude: job.location.longitude } : null,
  )
  const [geoMessage, setGeoMessage] = React.useState<string | null>(null)

  /** Proposition de l'assistant : remplit les champs, que le recruteur relit avant d'enregistrer. */
  const applyDraft = (draft: JobDraft) => {
    setSaved(false)
    setForm((current) => ({
      ...current,
      description: draft.description || current.description,
      missions: draft.missions || current.missions,
      requirements: draft.requirements || current.requirements,
      education_level: draft.education_level ?? current.education_level,
      experience_min_years: draft.experience_min_years != null ? String(draft.experience_min_years) : current.experience_min_years,
    }))
    if (draft.skills.length) setSkills(draft.skills)
  }

  const [location, setLocation] = React.useState(() => locationFrom(job ?? {}))

  const set = (name: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) => {
    setSaved(false)
    setForm((current) => ({ ...current, [name]: event.target.value }))
  }

  const addSkill = () => {
    const name = skillInput.trim()
    if (name.length >= 2 && skills.length < 20 && !skills.some((skill) => skill.name.toLowerCase() === name.toLowerCase())) setSkills([...skills, { name, required: true }])
    setSkillInput('')
  }

  const locate = () => {
    if (!window.isSecureContext) return setGeoMessage('La localisation n’est possible que sur une connexion sécurisée (https).')
    setGeoMessage('Localisation en cours…')
    navigator.geolocation?.getCurrentPosition(
      ({ coords }) => { setPosition({ latitude: Number(coords.latitude.toFixed(6)), longitude: Number(coords.longitude.toFixed(6)) }); setGeoMessage('Position du lieu de travail enregistrée.') },
      () => setGeoMessage('Position introuvable ou refusée.'),
      { enableHighAccuracy: true, timeout: 15_000 },
    )
  }

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    const hasSalary = form.salary_min !== '' || form.salary_max !== ''
    const body = {
      title: form.title,
      category_id: form.category_id ? Number(form.category_id) : null,
      contract_type: form.contract_type,
      work_schedule: form.work_schedule,
      workplace_type: form.workplace_type,
      positions_count: Number(form.positions_count) || 1,
      description: form.description,
      missions: form.missions || null,
      requirements: form.requirements || null,
      special_conditions: form.special_conditions || null,
      education_level: form.education_level || null,
      experience_min_years: form.experience_min_years === '' ? null : Number(form.experience_min_years),
      salary_min: form.salary_min === '' ? null : Number(form.salary_min),
      salary_max: form.salary_max === '' ? null : Number(form.salary_max),
      salary_currency: hasSalary ? form.salary_currency : null,
      salary_period: hasSalary ? form.salary_period : null,
      salary_visible: salaryVisible,
      ...locationPayload(location),
      address: form.address || null,
      latitude: position?.latitude ?? null,
      longitude: position?.longitude ?? null,
      application_deadline: form.application_deadline || null,
      skills,
      questions: questions.filter((question) => question.label.trim()),
    }
    run(async () => {
      if (job) {
        await api.put(`/manage/jobs/${job.id}`, body)
        setSaved(true)
        router.refresh()
      } else {
        const created = await api.post<{ data: { id: string } }>(`/organizations/${organizationId}/jobs`, body)
        router.push(`/espace/organisations/${organizationId}/offres/${created.data.id}`)
        router.refresh()
      }
    })
  }

  const err = (name: string) => error?.field(name)

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      {error && <Alert tone="error">{Object.keys(error.errors).length ? 'Certains champs sont à corriger.' : error.message}</Alert>}
      {saved && <Alert tone="success">Offre enregistrée.</Alert>}

      <section className={card}>
        <h2 className="text-lg font-bold">Le poste</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <Field label="Intitulé du poste" htmlFor="title" error={err('title')} className="sm:col-span-2"><Input {...fieldProps('title', err('title'))} value={form.title} onChange={set('title')} maxLength={150} placeholder="Ex. Comptable" /></Field>
          <Field label="Catégorie" htmlFor="category_id" error={err('category_id')}>
            <Select {...fieldProps('category_id', err('category_id'))} value={form.category_id} onChange={set('category_id')}>
              <option value="">Choisir</option>
              {categories.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
            </Select>
          </Field>
          <Field label="Type de contrat" htmlFor="contract_type" error={err('contract_type')}>
            <Select {...fieldProps('contract_type', err('contract_type'))} value={form.contract_type} onChange={set('contract_type')}>{CONTRACT_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select>
          </Field>
          <Field label="Temps de travail" htmlFor="work_schedule" error={err('work_schedule')}>
            <Select {...fieldProps('work_schedule', err('work_schedule'))} value={form.work_schedule} onChange={set('work_schedule')}>{WORK_SCHEDULES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select>
          </Field>
          <Field label="Lieu de travail" htmlFor="workplace_type" error={err('workplace_type')}>
            <Select {...fieldProps('workplace_type', err('workplace_type'))} value={form.workplace_type} onChange={set('workplace_type')}>{WORKPLACE_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select>
          </Field>
          <Field label="Nombre de postes" htmlFor="positions_count" error={err('positions_count')}><Input {...fieldProps('positions_count', err('positions_count'))} type="number" min={1} max={1000} value={form.positions_count} onChange={set('positions_count')} /></Field>
          <Field label="Date limite de candidature" htmlFor="application_deadline" error={err('application_deadline')}><Input {...fieldProps('application_deadline', err('application_deadline'))} type="date" value={form.application_deadline} onChange={set('application_deadline')} /></Field>
        </div>
      </section>

      {enabled('ai_job_writing') && (
        <JobDraftAssistant organizationId={organizationId} title={form.title} contractType={form.contract_type} workplaceType={form.workplace_type} onDraft={applyDraft} />
      )}

      <section className={card}>
        <h2 className="text-lg font-bold">Description</h2>
        <div className="mt-5 space-y-4">
          <Field label="Présentation du poste" htmlFor="description" error={err('description')} hint="30 caractères au moins."><Textarea {...fieldProps('description', err('description'))} value={form.description} onChange={set('description')} rows={6} maxLength={10000} /></Field>
          <Field label="Missions" htmlFor="missions" error={err('missions')}><Textarea {...fieldProps('missions', err('missions'))} value={form.missions} onChange={set('missions')} rows={4} maxLength={5000} /></Field>
          <Field label="Profil recherché" htmlFor="requirements" error={err('requirements')}><Textarea {...fieldProps('requirements', err('requirements'))} value={form.requirements} onChange={set('requirements')} rows={4} maxLength={5000} /></Field>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Niveau d’études minimum" htmlFor="education_level" error={err('education_level')}>
              <Select {...fieldProps('education_level', err('education_level'))} value={form.education_level} onChange={set('education_level')}>
                <option value="">Non exigé</option>
                {EDUCATION_LEVELS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
              </Select>
            </Field>
            <Field label="Expérience minimum (années)" htmlFor="experience_min_years" error={err('experience_min_years')}><Input {...fieldProps('experience_min_years', err('experience_min_years'))} type="number" min={0} max={40} value={form.experience_min_years} onChange={set('experience_min_years')} /></Field>
          </div>
          <Field label="Conditions particulières" htmlFor="special_conditions" error={err('special_conditions')}><Textarea {...fieldProps('special_conditions', err('special_conditions'))} value={form.special_conditions} onChange={set('special_conditions')} rows={3} maxLength={2000} /></Field>
        </div>
      </section>

      <section className={card}>
        <h2 className="text-lg font-bold">Compétences</h2>
        <div className="mt-4 flex gap-2">
          <Input value={skillInput} onChange={(e) => setSkillInput(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addSkill() } }} placeholder="Ex. Excel" aria-label="Compétence" maxLength={100} />
          <button type="button" onClick={addSkill} className="inline-flex h-12 shrink-0 items-center gap-2 rounded-lg border border-border px-4 text-sm font-semibold hover:bg-muted"><Plus size={16} />Ajouter</button>
        </div>
        <ul className="mt-3 flex flex-wrap gap-2">
          {skills.map((skill, index) => (
            <li key={skill.name} className="inline-flex items-center gap-2 rounded-lg bg-secondary px-3 py-1.5 text-sm text-primary">
              {skill.name}
              <label className="flex items-center gap-1 text-xs text-muted-foreground"><input type="checkbox" checked={skill.required} onChange={(e) => setSkills(skills.map((item, i) => (i === index ? { ...item, required: e.target.checked } : item)))} className="accent-primary" />requise</label>
              <button type="button" onClick={() => setSkills(skills.filter((_, i) => i !== index))} aria-label={`Retirer ${skill.name}`}><X size={14} /></button>
            </li>
          ))}
        </ul>
      </section>

      <section className={card}>
        <h2 className="text-lg font-bold">Salaire</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-4">
          <Field label="Minimum" htmlFor="salary_min" error={err('salary_min')}><Input {...fieldProps('salary_min', err('salary_min'))} type="number" min={0} value={form.salary_min} onChange={set('salary_min')} /></Field>
          <Field label="Maximum" htmlFor="salary_max" error={err('salary_max')}><Input {...fieldProps('salary_max', err('salary_max'))} type="number" min={0} value={form.salary_max} onChange={set('salary_max')} /></Field>
          <Field label="Devise" htmlFor="salary_currency" error={err('salary_currency')}>
            <Select {...fieldProps('salary_currency', err('salary_currency'))} value={form.salary_currency} onChange={set('salary_currency')}><option value="USD">USD</option><option value="CDF">CDF</option></Select>
          </Field>
          <Field label="Période" htmlFor="salary_period" error={err('salary_period')}>
            <Select {...fieldProps('salary_period', err('salary_period'))} value={form.salary_period} onChange={set('salary_period')}>{SALARY_PERIODS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</Select>
          </Field>
        </div>
        <label className="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" checked={salaryVisible} onChange={(e) => setSalaryVisible(e.target.checked)} className="size-4 accent-primary" />Afficher le salaire sur l’offre</label>
      </section>

      <section className={card}>
        <h2 className="text-lg font-bold">Lieu</h2>
        {form.workplace_type === 'remote' && <p className="mt-1 text-sm text-muted-foreground">Poste en télétravail : le lieu est facultatif, l’offre est proposée dans toutes les villes.</p>}
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <LocationFields value={location} onChange={(value) => { setSaved(false); setLocation(value) }} cities={cities} error={err} required={form.workplace_type !== 'remote'} />
          <Field label="Adresse" htmlFor="address" error={err('address')}><Input {...fieldProps('address', err('address'))} value={form.address} onChange={set('address')} maxLength={255} /></Field>
        </div>
        <div className="mt-4 flex flex-wrap items-center gap-2 text-sm">
          <button type="button" onClick={locate} className="rounded-lg border border-border px-3 py-2 font-semibold text-primary hover:bg-secondary">{position ? 'Mettre à jour la position GPS' : 'Utiliser ma position actuelle (sur le lieu)'}</button>
          {position && <button type="button" onClick={() => setPosition(null)} className="rounded-lg px-2 py-1 text-muted-foreground hover:bg-muted">Effacer</button>}
          {geoMessage && <span className="text-muted-foreground">{geoMessage}</span>}
        </div>
        <p className="mt-2 text-xs text-muted-foreground">La position permet aux candidats de trouver l’offre avec « Autour de moi ».</p>
      </section>

      <section className={card}>
        <h2 className="text-lg font-bold">Questions aux candidats</h2>
        <p className="mt-1 text-sm text-muted-foreground">Jusqu’à 10 questions, posées au moment de postuler.</p>
        <div className="mt-4 space-y-2">
          {questions.map((question, index) => (
            <div key={index} className="flex flex-col gap-2 sm:flex-row sm:items-center">
              <Input value={question.label} onChange={(e) => setQuestions(questions.map((item, i) => (i === index ? { ...item, label: e.target.value } : item)))} maxLength={300} aria-label={`Question ${index + 1}`} />
              <label className="flex shrink-0 items-center gap-1 text-sm"><input type="checkbox" checked={question.required} onChange={(e) => setQuestions(questions.map((item, i) => (i === index ? { ...item, required: e.target.checked } : item)))} className="accent-primary" />Obligatoire</label>
              <button type="button" onClick={() => setQuestions(questions.filter((_, i) => i !== index))} aria-label="Retirer la question" className="self-start rounded-lg p-2 text-muted-foreground hover:text-destructive sm:self-auto"><X size={16} /></button>
            </div>
          ))}
          {questions.length < 10 && <button type="button" onClick={() => setQuestions([...questions, { label: '', required: false }])} className="inline-flex items-center gap-2 text-sm font-semibold text-primary"><Plus size={16} />Ajouter une question</button>}
        </div>
      </section>

      <button type="submit" disabled={pending} className={primaryButton}>{pending && <Spinner />} {job ? 'Enregistrer les modifications' : 'Créer le brouillon'}</button>
    </form>
  )
}
