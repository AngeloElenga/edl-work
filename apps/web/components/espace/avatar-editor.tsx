'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Camera, Trash2 } from 'lucide-react'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { Avatar } from './avatar'
import { toast } from '@/lib/toast'

export function AvatarEditor({ name, url }: { name: string; url: string | null }) {
  const router = useRouter()
  const input = React.useRef<HTMLInputElement>(null)
  const { pending, error, run } = useAction()

  const upload = (file: File) => run(async () => {
    const form = new FormData()
    form.append('avatar', file)
    await api.post('/me/avatar', form)
    toast.success('Photo mise à jour.')
    router.refresh()
  })

  const remove = () => run(async () => {
    await api.delete('/me/avatar')
    toast.success('Photo retirée.')
    router.refresh()
  })

  return (
    <div className="flex flex-wrap items-center gap-4">
      <Avatar name={name} url={url} className="size-20 rounded-2xl border-border text-2xl" />
      <div className="space-y-2">
        <div className="flex flex-wrap gap-2">
          <input ref={input} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => { const file = e.target.files?.[0]; if (file) upload(file); e.target.value = '' }} />
          <button type="button" onClick={() => input.current?.click()} disabled={pending} className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-2 text-sm font-semibold hover:bg-muted disabled:opacity-60">
            {pending ? <Spinner /> : <Camera size={16} />} {url ? 'Changer la photo' : 'Ajouter une photo'}
          </button>
          {url && <button type="button" onClick={remove} disabled={pending} className="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-destructive hover:bg-destructive/5"><Trash2 size={16} />Retirer</button>}
        </div>
        <p className="text-xs text-muted-foreground">JPG, PNG ou WebP, 2 Mo maximum.</p>
        {error && <p role="alert" className="text-sm text-destructive">{error.field('avatar') ?? error.message}</p>}
      </div>
    </div>
  )
}
