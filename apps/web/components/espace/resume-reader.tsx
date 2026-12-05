'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { Sparkles } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { Profile } from '@/lib/types/profile'

type Extraction = {
  headline: string | null
  bio: string | null
  skills: string[]
  experiences: { position: string; company_name: string; location: string | null; start: string; end: string | null; is_current: boolean; description: string | null }[]
  educations: { diploma: string; institution: string; field_of_study: string | null; start: string | null; end: string | null }[]
}

const toDate = (month: string | null) => (month ? `${month}-01` : null)

/**
 * Lecture d'un CV par l'IA : la personne voit tout ce qui a été trouvé,
 * coche ce qu'elle garde, et rien n'est ajouté sans son accord.
 */
export function ResumeReader({ resumeId }: { resumeId: number }) {
  const router = useRouter()
  const read = useAction()
  const save = useAction()
  const [result, setResult] = React.useState<Extraction | null>(null)
  const [keep, setKeep] = React.useState<Record<string, boolean>>({})
  const [done, setDone] = React.useState(false)

  const start = () => read.run(async () => {
    const body = await api.post<{ data: Extraction }>(`/me/resumes/${resumeId}/read`)
    const data = body.data
    setResult(data)
    setDone(false)
    setKeep({
      headline: Boolean(data.headline), bio: Boolean(data.bio), skills: data.skills.length > 0,
      ...Object.fromEntries(data.experiences.map((_, i) => [`exp-${i}`, true])),
      ...Object.fromEntries(data.educations.map((_, i) => [`edu-${i}`, true])),
    })
  })

  const apply = () => save.run(async () => {
    if (!result) return
    const profile = (await api.get<{ data: Profile }>('/me/profile')).data
    const update: Record<string, unknown> = {}
    if (keep.headline && result.headline) update.headline = result.headline
    if (keep.bio && result.bio) update.bio = result.bio
    if (Object.keys(update).length) await api.put('/me/profile', update)

    if (keep.skills && result.skills.length) {
      const existing = profile.skills.map((skill) => ({ name: skill.name, level: skill.level ?? 'intermediate' }))
      const added = result.skills.filter((name) => !existing.some((skill) => skill.name.toLowerCase() === name.toLowerCase())).map((name) => ({ name, level: 'intermediate' }))
      await api.put('/me/skills', { skills: [...existing, ...added].slice(0, 30) })
    }
    for (const [i, item] of result.experiences.entries()) {
      if (!keep[`exp-${i}`]) continue
      await api.post('/me/experiences', { position: item.position, company_name: item.company_name, location: item.location, description: item.description, start_date: toDate(item.start), end_date: item.is_current ? null : toDate(item.end), is_current: item.is_current })
    }
    for (const [i, item] of result.educations.entries()) {
      if (!keep[`edu-${i}`]) continue
      await api.post('/me/educations', { diploma: item.diploma, institution: item.institution, field_of_study: item.field_of_study, start_date: toDate(item.start), end_date: toDate(item.end), is_current: false })
    }
    setDone(true)
    router.refresh()
  })

  const box = (key: string, label: React.ReactNode) => (
    <label key={key} className="flex items-start gap-3 rounded-lg border border-border p-3 text-sm">
      <input type="checkbox" checked={keep[key] ?? false} onChange={(e) => setKeep({ ...keep, [key]: e.target.checked })} className="mt-0.5 size-4 accent-primary" />
      <span className="min-w-0">{label}</span>
    </label>
  )

  return (
    <>
      <button type="button" onClick={start} disabled={read.pending} className="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-xs font-semibold text-primary hover:bg-secondary disabled:opacity-60" title="Remplir mon profil à partir de ce CV">
        {read.pending ? <Spinner /> : <Sparkles size={14} />} Remplir mon profil
      </button>
      {read.error && (
        <Alert tone="error" className="mt-2 w-full">
          {read.error.message}{read.error.code === 'consent_required' && <> <Link href="/espace/parametres" className="font-semibold underline">Ouvrir les paramètres</Link></>}
        </Alert>
      )}
      <Dialog open={result !== null} onClose={() => setResult(null)} title="Ce que l’assistant a trouvé">
        {done ? (
          <div className="space-y-4">
            <Alert tone="success">Les éléments choisis ont été ajoutés à votre profil. Vous pouvez les modifier à tout moment.</Alert>
            <div className="flex justify-end gap-2">
              <Link href="/espace/profil" className="inline-flex h-12 items-center rounded-lg border border-border px-5 text-sm font-bold">Voir mon profil</Link>
              <Button size="xl" onClick={() => setResult(null)}>Fermer</Button>
            </div>
          </div>
        ) : result && (
          <div className="space-y-4">
            <Alert tone="info">Extraction automatique : vérifiez chaque élément, décochez ce qui est faux. Rien n’est ajouté sans votre accord.</Alert>
            {result.headline && box('headline', <><span className="font-semibold">Titre :</span> {result.headline}</>)}
            {result.bio && box('bio', <><span className="font-semibold">Présentation :</span> {result.bio}</>)}
            {result.skills.length > 0 && box('skills', <><span className="font-semibold">Compétences :</span> {result.skills.join(', ')}</>)}
            {result.experiences.map((item, i) => box(`exp-${i}`, <><span className="font-semibold">{item.position}</span> · {item.company_name}<span className="block text-xs text-muted-foreground">{item.start} – {item.is_current ? 'aujourd’hui' : item.end}</span></>))}
            {result.educations.map((item, i) => box(`edu-${i}`, <><span className="font-semibold">{item.diploma}</span> · {item.institution}</>))}
            {save.error && <Alert tone="error">{Object.values(save.error.errors)[0]?.[0] ?? save.error.message}</Alert>}
            <div className="flex justify-end gap-2">
              <Button variant="outline" size="xl" onClick={() => setResult(null)}>Annuler</Button>
              <Button size="xl" onClick={apply} disabled={save.pending}>{save.pending && <Spinner />} Ajouter à mon profil</Button>
            </div>
          </div>
        )}
      </Dialog>
    </>
  )
}
