'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { CategoryIcon, CATEGORY_ICON_NAMES } from '@/components/services/category-icon'
import { Button } from '@/components/ui/button'
import { Input, Select } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'
import type { ServiceCategory } from '@/lib/types/services'

/** Catégories de prestations : ajout, renommage, icône, ordre, activation (journalisés). */
export function ServiceCategories({ categories }: { categories: (ServiceCategory & { missions_count?: number })[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [name, setName] = React.useState('')
  const [icon, setIcon] = React.useState('briefcase')

  const add = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.post('/admin/service-categories', { name, icon })
      setName('')
      toast.success('Catégorie ajoutée.')
      router.refresh()
    })
  }

  return (
    <div>
      <form onSubmit={add} className="flex flex-wrap items-end gap-2">
        <label className="min-w-56 flex-1 text-sm font-semibold">Nouvelle catégorie<Input value={name} onChange={(e) => setName(e.target.value)} maxLength={100} className="mt-1.5" /></label>
        <label className="text-sm font-semibold">Icône<Select value={icon} onChange={(e) => setIcon(e.target.value)} className="mt-1.5 w-44">{CATEGORY_ICON_NAMES.map((value) => <option key={value} value={value}>{value}</option>)}</Select></label>
        <Button type="submit" size="xl" disabled={pending || name.trim().length < 2}>{pending && <Spinner />}Ajouter</Button>
      </form>
      {error && <p role="alert" className="mt-2 text-sm text-destructive">{error.field('name') ?? error.message}</p>}
      <ul className="mt-5 divide-y divide-border rounded-xl border border-border">
        {categories.map((category) => <CategoryRow key={category.id} category={category} />)}
      </ul>
    </div>
  )
}

function CategoryRow({ category }: { category: ServiceCategory & { missions_count?: number } }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [name, setName] = React.useState(category.name)
  const [icon, setIcon] = React.useState(category.icon ?? 'briefcase')
  const [position, setPosition] = React.useState(String(category.position))
  const dirty = name !== category.name || icon !== (category.icon ?? 'briefcase') || Number(position) !== category.position

  const save = (body: Record<string, unknown>, message: string) => run(async () => {
    await api.put(`/admin/service-categories/${category.id}`, body)
    toast.success(message)
    router.refresh()
  })

  return (
    <li className="flex flex-wrap items-center gap-3 p-3">
      <CategoryIcon name={icon} className="text-primary" />
      <Input value={name} onChange={(e) => setName(e.target.value)} className="h-10 min-w-48 flex-1" aria-label="Nom" maxLength={100} />
      <Select value={icon} onChange={(e) => setIcon(e.target.value)} className="h-10 w-40" aria-label="Icône">{CATEGORY_ICON_NAMES.map((value) => <option key={value} value={value}>{value}</option>)}</Select>
      <Input value={position} onChange={(e) => setPosition(e.target.value)} type="number" min={0} className="h-10 w-20" aria-label="Ordre" />
      <span className="w-24 text-xs text-muted-foreground">{category.missions_count ?? 0} mission(s)</span>
      {dirty && <Button size="lg" disabled={pending} onClick={() => save({ name, icon, position: Number(position) || 0 }, 'Catégorie modifiée.')}>Enregistrer</Button>}
      <Button size="lg" variant="outline" disabled={pending} onClick={() => save({ is_active: !category.is_active }, category.is_active ? 'Catégorie masquée.' : 'Catégorie réactivée.')}>{category.is_active ? 'Masquer' : 'Réactiver'}</Button>
      {error && <p role="alert" className="basis-full text-sm text-destructive">{error.field('name') ?? error.message}</p>}
    </li>
  )
}
