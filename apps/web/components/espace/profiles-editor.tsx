'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Alert } from '@/components/ui/alert'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { PROFILE_CHOICES } from '@/lib/account'
import { api } from '@/lib/api/client'
import type { ProfileKey } from '@/lib/types/user'
import { cn } from '@/lib/utils'
import { primaryButton } from './ui'

/** Profils du compte : ils décident de ce que montre l'espace (candidatures, recrutement…). */
export function ProfilesEditor({ current }: { current: ProfileKey[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [profiles, setProfiles] = React.useState<ProfileKey[]>(current)
  const [saved, setSaved] = React.useState(false)
  const changed = [...profiles].sort().join() !== [...current].sort().join()

  const toggle = (key: ProfileKey) => {
    setSaved(false)
    setProfiles(profiles.includes(key) ? profiles.filter((item) => item !== key) : [...profiles, key])
  }

  const save = () => run(async () => {
    await api.put('/me/profiles', { profiles })
    setSaved(true)
    router.refresh()
  })

  return (
    <div className="mt-4">
      <div className="grid gap-2 sm:grid-cols-2">
        {PROFILE_CHOICES.map(({ key, label, text }) => {
          const checked = profiles.includes(key)
          return (
            <label key={key} className={cn('flex cursor-pointer items-start gap-3 rounded-lg border p-3', checked ? 'border-primary bg-secondary' : 'border-border hover:bg-muted')}>
              <input type="checkbox" checked={checked} onChange={() => toggle(key)} className="mt-0.5 size-4 accent-primary" />
              <span className="text-sm"><span className="block font-semibold">{label}</span><span className="text-xs text-muted-foreground">{text}</span></span>
            </label>
          )
        })}
      </div>
      {error && <Alert tone="error" className="mt-3">{error.field('profiles') ?? error.message}</Alert>}
      {saved && <Alert tone="success" className="mt-3">Profils enregistrés : votre espace est à jour.</Alert>}
      {changed && <button type="button" onClick={save} disabled={pending || profiles.length === 0} className={`${primaryButton} mt-4`}>{pending && <Spinner />} Enregistrer mes profils</button>}
    </div>
  )
}
