'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Plus, X } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Input, Select } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { SKILL_LEVELS } from '@/lib/profile'
import type { Skill, SkillLevel } from '@/lib/types/profile'
import { primaryButton } from './ui'

type Row = { name: string; level: SkillLevel }

export function SkillsEditor({ skills }: { skills: Skill[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [rows, setRows] = React.useState<Row[]>(skills.map((skill) => ({ name: skill.name, level: skill.level ?? 'intermediate' })))
  const [name, setName] = React.useState('')
  const [level, setLevel] = React.useState<SkillLevel>('intermediate')
  const [suggestions, setSuggestions] = React.useState<string[]>([])
  const [saved, setSaved] = React.useState(false)

  // Suggestions de compétences déjà connues, pour garder une orthographe commune.
  React.useEffect(() => {
    if (name.trim().length < 2) { setSuggestions([]); return }
    const controller = new AbortController()
    const timer = window.setTimeout(() => {
      api.get<{ data: Skill[] }>(`/skills?q=${encodeURIComponent(name.trim())}`, controller.signal)
        .then((body) => setSuggestions(body.data.map((skill) => skill.name)))
        .catch(() => undefined)
    }, 250)
    return () => { controller.abort(); window.clearTimeout(timer) }
  }, [name])

  const add = () => {
    const value = name.trim()
    if (value.length < 2 || rows.some((row) => row.name.toLowerCase() === value.toLowerCase()) || rows.length >= 30) return
    setRows([...rows, { name: value, level }])
    setName('')
    setSaved(false)
  }

  const save = () => run(async () => {
    await api.put('/me/skills', { skills: rows })
    setSaved(true)
    router.refresh()
  })

  return (
    <section className="max-w-4xl rounded-xl border border-border bg-card p-5 sm:p-6">
      <h2 className="text-lg font-bold">Compétences professionnelles</h2>
      <p className="mt-1 text-sm text-muted-foreground">Jusqu’à 30 compétences, langues comprises. Les recruteurs vous trouvent grâce à elles.</p>

      <div className="mt-5 flex flex-col gap-2 sm:flex-row">
        <Input value={name} onChange={(e) => setName(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); add() } }} list="skill-suggestions" placeholder="Ex. Gestion de projet" aria-label="Compétence" maxLength={100} />
        <datalist id="skill-suggestions">{suggestions.map((item) => <option key={item} value={item} />)}</datalist>
        <Select value={level} onChange={(e) => setLevel(e.target.value as SkillLevel)} aria-label="Niveau" className="sm:w-44">
          {SKILL_LEVELS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
        </Select>
        <button type="button" onClick={add} className="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-lg border border-border px-4 text-sm font-semibold hover:bg-muted"><Plus size={16} />Ajouter</button>
      </div>

      <ul className="mt-5 flex flex-col gap-2">
        {rows.length === 0 && <li className="rounded-lg bg-muted p-6 text-center text-sm text-muted-foreground">Aucune compétence pour l’instant.</li>}
        {rows.map((row, index) => (
          <li key={row.name} className="flex items-center gap-3 rounded-lg bg-secondary px-3 py-2">
            <span className="flex-1 text-sm font-semibold text-primary">{row.name}</span>
            <select value={row.level} onChange={(e) => { setSaved(false); setRows(rows.map((item, i) => (i === index ? { ...item, level: e.target.value as SkillLevel } : item))) }} aria-label={`Niveau en ${row.name}`} className="h-9 rounded-lg border border-border bg-card px-2 text-sm">
              {SKILL_LEVELS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
            </select>
            <button type="button" onClick={() => { setSaved(false); setRows(rows.filter((_, i) => i !== index)) }} aria-label={`Retirer ${row.name}`} className="rounded-lg p-1.5 text-muted-foreground hover:text-destructive"><X size={16} /></button>
          </li>
        ))}
      </ul>

      {error && <Alert tone="error" className="mt-4">{Object.values(error.errors)[0]?.[0] ?? error.message}</Alert>}
      {saved && <Alert tone="success" className="mt-4">Compétences enregistrées.</Alert>}
      <button type="button" onClick={save} disabled={pending} className={`${primaryButton} mt-5`}>{pending && <Spinner />} Enregistrer mes compétences</button>
    </section>
  )
}
