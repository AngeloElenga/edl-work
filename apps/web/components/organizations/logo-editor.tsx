'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { ImagePlus, Trash2 } from 'lucide-react'
import { OrganizationLogo } from '@/components/jobs/organization-logo'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'

export function LogoEditor({ organizationId, name, url }: { organizationId: string; name: string; url: string | null }) {
  const router = useRouter()
  const input = React.useRef<HTMLInputElement>(null)
  const { pending, error, run } = useAction()

  const upload = (file: File) => run(async () => {
    const form = new FormData()
    form.append('logo', file)
    await api.post(`/organizations/${organizationId}/logo`, form)
    toast.success('Logo mis à jour.')
    router.refresh()
  })

  const remove = () => run(async () => { await api.delete(`/organizations/${organizationId}/logo`); toast.success('Logo retiré.'); router.refresh() })

  return (
    <div className="flex flex-wrap items-center gap-4">
      <OrganizationLogo name={name} url={url} className="size-20" />
      <div className="space-y-2">
        <div className="flex flex-wrap gap-2">
          <input ref={input} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => { const file = e.target.files?.[0]; if (file) upload(file); e.target.value = '' }} />
          <button type="button" onClick={() => input.current?.click()} disabled={pending} className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-3 py-2 text-sm font-semibold hover:bg-muted disabled:opacity-60">
            {pending ? <Spinner /> : <ImagePlus size={16} />} {url ? 'Changer le logo' : 'Ajouter un logo'}
          </button>
          {url && <button type="button" onClick={remove} disabled={pending} className="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-destructive hover:bg-destructive/5"><Trash2 size={16} />Retirer</button>}
        </div>
        <p className="text-xs text-muted-foreground">Image carrée de préférence (JPG, PNG ou WebP).</p>
        {error && <p role="alert" className="text-sm text-destructive">{error.field('logo') ?? error.message}</p>}
      </div>
    </div>
  )
}
