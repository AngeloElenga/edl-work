'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Pencil, Plus, Trash2 } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { EDUCATION_LEVELS } from '@/lib/jobs'
import { EMPLOYMENT_TYPES } from '@/lib/profile'
import { LocationFields } from '@/components/geo/location-fields'
import type { City } from '@/lib/types/jobs'
import type { Education, Experience } from '@/lib/types/profile'
import { EducationItem, ExperienceItem } from './career-items'
import { ConfirmDialog } from './confirm-dialog'
import { primaryButton } from './ui'
import { toast } from '@/lib/toast'

type Kind = 'experiences' | 'educations'
type Item = Experience | Education

/** « 2022-03-01 » → « 2022-03 » (champ mois) et inversement. */
const toMonth = (date: string | null) => (date ? date.slice(0, 7) : '')
const toDate = (month: string) => (month ? `${month}-01` : null)

const EMPTY = {
  experiences: { position: '', company_name: '', city_id: '', commune_id: '', location: '', employment_type: '', description: '', start: '', end: '', is_current: false },
  educations: { diploma: '', institution: '', level: '', field_of_study: '', description: '', start: '', end: '', is_current: false },
}

type FormState = Record<string, string | boolean>

function initial(kind: Kind, item: Item | null): FormState {
  if (!item) return { ...EMPTY[kind] }
  if (kind === 'experiences') {
    const e = item as Experience
    return { position: e.position, company_name: e.company_name, city_id: e.city_id ? String(e.city_id) : '', commune_id: e.commune_id ? String(e.commune_id) : '', location: e.location ?? '', employment_type: e.employment_type ?? '', description: e.description ?? '', start: toMonth(e.start_date), end: toMonth(e.end_date), is_current: e.is_current }
  }
  const e = item as Education
  return { diploma: e.diploma, institution: e.institution, level: e.level ?? '', field_of_study: e.field_of_study ?? '', description: e.description ?? '', start: toMonth(e.start_date), end: toMonth(e.end_date), is_current: e.is_current }
}

function payload(kind: Kind, form: FormState) {
  const dates = { start_date: toDate(form.start as string), end_date: form.is_current ? null : toDate(form.end as string), is_current: form.is_current }
  if (kind === 'experiences') {
    return {
      position: form.position, company_name: form.company_name,
      city_id: form.city_id ? Number(form.city_id) : null,
      commune_id: form.commune_id ? Number(form.commune_id) : null,
      location: form.city_id ? null : (form.location as string).trim() || null,
      employment_type: form.employment_type || null, description: form.description || null, ...dates,
    }
  }
  return { diploma: form.diploma, institution: form.institution, level: form.level || null, field_of_study: form.field_of_study || null, description: form.description || null, ...dates }
}

const LABELS = {
  experiences: { add: 'Ajouter une expérience', edit: 'Modifier l’expérience', empty: 'Aucune expérience pour l’instant.', remove: 'Supprimer cette expérience ?' },
  educations: { add: 'Ajouter une formation', edit: 'Modifier la formation', empty: 'Aucune formation pour l’instant.', remove: 'Supprimer cette formation ?' },
}

export function CareerManager({ kind, items, cities = [] }: { kind: Kind; items: Item[]; cities?: City[] }) {
  const router = useRouter()
  const [editing, setEditing] = React.useState<Item | null | undefined>(undefined) // undefined = fermé, null = ajout
  const [deleting, setDeleting] = React.useState<Item | null>(null)
  const [form, setForm] = React.useState<FormState>(EMPTY[kind])
  const save = useAction()
  const remove = useAction()
  const labels = LABELS[kind]

  const open = (item: Item | null) => { setForm(initial(kind, item)); setEditing(item); save.setError(null) }
  const set = (name: string) => (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) =>
    setForm((current) => ({ ...current, [name]: event.target.type === 'checkbox' ? (event.target as HTMLInputElement).checked : event.target.value }))

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    save.run(async () => {
      if (editing) await api.put(`/me/${kind}/${editing.id}`, payload(kind, form))
      else await api.post(`/me/${kind}`, payload(kind, form))
      setEditing(undefined)
      toast.success(editing ? 'Modification enregistrée.' : 'Ajout enregistré.')
      router.refresh()
    })
  }

  const confirmDelete = () => remove.run(async () => {
    await api.delete(`/me/${kind}/${deleting!.id}`)
    setDeleting(null)
    toast.success('Élément supprimé.')
    router.refresh()
  })

  const err = (name: string) => save.error?.field(name)
  const isExperience = kind === 'experiences'

  return (
    <>
      <section className="max-w-4xl rounded-xl border border-border bg-card p-5 sm:p-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h2 className="text-lg font-bold">{isExperience ? 'Expériences professionnelles' : 'Parcours de formation'}</h2>
          <button type="button" onClick={() => open(null)} className={primaryButton}><Plus size={16} />{labels.add}</button>
        </div>
        <div className="mt-6 flex flex-col gap-6">
          {items.length === 0 && <p className="rounded-lg bg-muted p-6 text-center text-sm text-muted-foreground">{labels.empty}</p>}
          {items.map((item) => {
            const actions = (
              <div className="flex shrink-0 gap-1">
                <button type="button" onClick={() => open(item)} aria-label="Modifier" className="rounded-lg p-2 text-muted-foreground hover:bg-muted hover:text-primary"><Pencil size={16} /></button>
                <button type="button" onClick={() => { remove.setError(null); setDeleting(item) }} aria-label="Supprimer" className="rounded-lg p-2 text-muted-foreground hover:bg-destructive/5 hover:text-destructive"><Trash2 size={16} /></button>
              </div>
            )
            return isExperience
              ? <ExperienceItem key={item.id} experience={item as Experience}>{actions}</ExperienceItem>
              : <EducationItem key={item.id} education={item as Education}>{actions}</EducationItem>
          })}
        </div>
      </section>

      <Dialog open={editing !== undefined} onClose={() => setEditing(undefined)} title={editing ? labels.edit : labels.add}>
        <form onSubmit={submit} className="space-y-4" noValidate>
          {save.error && Object.keys(save.error.errors).length === 0 && <Alert tone="error">{save.error.message}</Alert>}
          {isExperience ? (
            <>
              <Field label="Poste occupé" htmlFor="position" error={err('position')}><Input {...fieldProps('position', err('position'))} value={form.position as string} onChange={set('position')} maxLength={150} required /></Field>
              <Field label="Entreprise ou organisation" htmlFor="company_name" error={err('company_name')}><Input {...fieldProps('company_name', err('company_name'))} value={form.company_name as string} onChange={set('company_name')} maxLength={150} required /></Field>
              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Field label="Type de contrat" htmlFor="employment_type" error={err('employment_type')}>
                  <Select {...fieldProps('employment_type', err('employment_type'))} value={form.employment_type as string} onChange={set('employment_type')}>
                    <option value="">Non précisé</option>
                    {EMPLOYMENT_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                  </Select>
                </Field>
                <LocationFields
                  value={{ city_id: form.city_id as string, locality: form.location as string, commune_id: form.commune_id as string, quartier_id: '', quartier_name: '' }}
                  onChange={(value) => setForm((current) => ({ ...current, city_id: value.city_id, commune_id: value.commune_id, location: value.locality }))}
                  cities={cities}
                  error={(name) => err(name === 'locality' ? 'location' : name)}
                  quartiers={false}
                />
              </div>
            </>
          ) : (
            <>
              <Field label="Diplôme ou formation" htmlFor="diploma" error={err('diploma')}><Input {...fieldProps('diploma', err('diploma'))} value={form.diploma as string} onChange={set('diploma')} maxLength={150} required /></Field>
              <Field label="Établissement" htmlFor="institution" error={err('institution')}><Input {...fieldProps('institution', err('institution'))} value={form.institution as string} onChange={set('institution')} maxLength={150} required /></Field>
              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Field label="Niveau" htmlFor="level" error={err('level')}>
                  <Select {...fieldProps('level', err('level'))} value={form.level as string} onChange={set('level')}>
                    <option value="">Non précisé</option>
                    {EDUCATION_LEVELS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                  </Select>
                </Field>
                <Field label="Domaine d’étude" htmlFor="field_of_study" error={err('field_of_study')}><Input {...fieldProps('field_of_study', err('field_of_study'))} value={form.field_of_study as string} onChange={set('field_of_study')} maxLength={150} /></Field>
              </div>
            </>
          )}
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field label="Date de début" htmlFor="start_date" error={err('start_date')}><Input {...fieldProps('start_date', err('start_date'))} type="month" value={form.start as string} onChange={set('start')} required={isExperience} /></Field>
            {!form.is_current && <Field label="Date de fin" htmlFor="end_date" error={err('end_date')}><Input {...fieldProps('end_date', err('end_date'))} type="month" value={form.end as string} onChange={set('end')} /></Field>}
          </div>
          <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={form.is_current as boolean} onChange={set('is_current')} className="size-4 accent-primary" />{isExperience ? 'J’occupe actuellement ce poste' : 'Formation en cours'}</label>
          <Field label={isExperience ? 'Missions et réalisations' : 'Description'} htmlFor="description" error={err('description')}><Textarea {...fieldProps('description', err('description'))} value={form.description as string} onChange={set('description')} rows={4} maxLength={2000} /></Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" size="xl" onClick={() => setEditing(undefined)}>Annuler</Button>
            <Button type="submit" size="xl" disabled={save.pending}>{save.pending && <Spinner />} Enregistrer</Button>
          </div>
        </form>
      </Dialog>

      <ConfirmDialog open={deleting !== null} title={labels.remove} pending={remove.pending} error={remove.error} onConfirm={confirmDelete} onClose={() => setDeleting(null)}>
        Cette information sera retirée de votre profil.
      </ConfirmDialog>
    </>
  )
}
