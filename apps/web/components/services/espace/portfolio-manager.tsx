'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { ImagePlus, Pencil, Plus, Trash2 } from 'lucide-react'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDate } from '@/lib/format'
import { mediaUrl } from '@/lib/media'
import { toast } from '@/lib/toast'
import type { PortfolioItem } from '@/lib/types/services'

/** Réalisations : photo, description, lien, date. Douze au plus. */
export function PortfolioManager({ items }: { items: PortfolioItem[] }) {
  const router = useRouter()
  const [editing, setEditing] = React.useState<PortfolioItem | 'new' | null>(null)
  const [deleting, setDeleting] = React.useState<PortfolioItem | null>(null)
  const remove = useAction()

  const confirmDelete = () => remove.run(async () => {
    await api.delete(`/me/provider-profile/portfolio/${deleting!.id}`)
    setDeleting(null)
    toast.success('Réalisation retirée.')
    router.refresh()
  })

  return (
    <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold">Réalisations</h2>
          <p className="mt-1 text-sm text-muted-foreground">Montrez des travaux déjà réalisés : c’est souvent ce qui décide un client.</p>
        </div>
        {items.length < 12 && <Button size="xl" variant="outline" onClick={() => setEditing('new')}><Plus size={16} />Ajouter</Button>}
      </div>
      {items.length === 0 ? (
        <p className="mt-5 text-sm text-muted-foreground">Aucune réalisation pour l’instant.</p>
      ) : (
        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
          {items.map((item) => {
            const image = mediaUrl(item.image_url)
            return (
              <article key={item.id} className="overflow-hidden rounded-xl border border-border">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                {image ? <img src={image} alt={item.title} className="aspect-[4/3] w-full object-cover" /> : <div className="flex aspect-[4/3] items-center justify-center bg-muted text-muted-foreground"><ImagePlus /></div>}
                <div className="p-4">
                  <p className="font-semibold">{item.title}</p>
                  {item.completed_on && <p className="text-xs text-muted-foreground">{formatDate(item.completed_on, { month: 'long', year: 'numeric' })}</p>}
                  <div className="mt-3 flex gap-2">
                    <Button size="sm" variant="outline" onClick={() => setEditing(item)}><Pencil size={13} />Modifier</Button>
                    <Button size="sm" variant="destructive" onClick={() => setDeleting(item)}><Trash2 size={13} />Retirer</Button>
                  </div>
                </div>
              </article>
            )
          })}
        </div>
      )}
      <Dialog open={editing !== null} onClose={() => setEditing(null)} title={editing === 'new' ? 'Nouvelle réalisation' : 'Modifier la réalisation'}>
        {editing !== null && <PortfolioForm item={editing === 'new' ? null : editing} onDone={() => { setEditing(null); router.refresh() }} />}
      </Dialog>
      <ConfirmDialog open={deleting !== null} title="Retirer cette réalisation ?" confirmLabel="Retirer" pending={remove.pending} error={remove.error} onConfirm={confirmDelete} onClose={() => setDeleting(null)}>
        « {deleting?.title} » ne sera plus visible sur votre profil.
      </ConfirmDialog>
    </section>
  )
}

function PortfolioForm({ item, onDone }: { item: PortfolioItem | null; onDone: () => void }) {
  const { pending, error, run } = useAction()
  const [file, setFile] = React.useState<File | null>(null)
  const err = (name: string) => error?.field(name)

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    if (!file) data.delete('image')
    for (const key of ['description', 'url', 'completed_on']) if (data.get(key) === '') data.delete(key)
    run(async () => {
      await api.post(item ? `/me/provider-profile/portfolio/${item.id}` : '/me/provider-profile/portfolio', data)
      toast.success(item ? 'Réalisation modifiée.' : 'Réalisation ajoutée.')
      onDone()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-4" noValidate>
      <Field label="Titre" htmlFor="title" error={err('title')}><Input {...fieldProps('title', err('title'))} defaultValue={item?.title} maxLength={150} required /></Field>
      <Field label="Description" htmlFor="description" error={err('description')}><Textarea {...fieldProps('description', err('description'))} defaultValue={item?.description ?? ''} maxLength={2000} rows={4} /></Field>
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <Field label="Date de réalisation" htmlFor="completed_on" error={err('completed_on')}><Input {...fieldProps('completed_on', err('completed_on'))} type="date" defaultValue={item?.completed_on ?? ''} /></Field>
        <Field label="Lien (facultatif)" htmlFor="url" error={err('url')}><Input {...fieldProps('url', err('url'))} type="url" defaultValue={item?.url ?? ''} placeholder="https://" /></Field>
      </div>
      <Field label="Photo (JPG, PNG ou WebP, 4 Mo au plus)" htmlFor="image" error={err('image')}>
        <Input {...fieldProps('image', err('image'))} type="file" accept="image/jpeg,image/png,image/webp" onChange={(e) => setFile(e.target.files?.[0] ?? null)} className="h-auto py-2" />
      </Field>
      <div className="flex justify-end gap-2">
        <Button type="button" variant="outline" size="xl" onClick={onDone}>Annuler</Button>
        <Button type="submit" size="xl" disabled={pending}>{pending && <Spinner />} Enregistrer</Button>
      </div>
    </form>
  )
}
