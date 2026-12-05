'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Alert } from '@/components/ui/alert'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { PROFILE_CHOICES, toggleProfileChoice } from '@/lib/account'
import { api } from '@/lib/api/client'
import type { ProfileKey } from '@/lib/types/user'
import { cn } from '@/lib/utils'
import { primaryButton } from './ui'

/** Profils du compte : ils décident de ce que montre l'espace (candidatures, recrutement…). */
export function ProfilesEditor({ current, recruiting = false }: { current: ProfileKey[]; recruiting?: boolean }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [profiles, setProfiles] = React.useState<ProfileKey[]>(current)
  const [saved, setSaved] = React.useState(false)
  const changed = [...profiles].sort().join() !== [...current].sort().join()

  const toggle = (key: ProfileKey) => {
    setSaved(false)
    setProfiles(toggleProfileChoice(profiles, key))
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
          // Gestionnaire ou recruteur d'une organisation : pas de recherche d'emploi avec ce compte.
          const locked = key === 'candidate' && recruiting
          return (
            <label key={key} className={cn('flex items-start gap-3 rounded-lg border p-3', locked ? 'cursor-not-allowed opacity-60' : 'cursor-pointer', checked ? 'border-primary bg-secondary' : 'border-border', !locked && !checked && 'hover:bg-muted')}>
              <input type="checkbox" checked={checked} disabled={locked} onChange={() => toggle(key)} className="mt-0.5 size-4 accent-primary" />
              <span className="text-sm"><span className="block font-semibold">{label}</span><span className="text-xs text-muted-foreground">{text}</span></span>
            </label>
          )
        })}
      </div>
      <p className="mt-3 text-xs text-muted-foreground">
        « Je cherche un emploi » et « Je recrute » ne se cumulent pas.
        {recruiting && ' Vous recrutez ou gérez une organisation : pour chercher un emploi avec ce compte, transférez ou quittez d’abord ce rôle.'}
      </p>
      {error && <Alert tone="error" className="mt-3">{error.field('profiles') ?? error.message}</Alert>}
      {saved && <Alert tone="success" className="mt-3">Profils enregistrés : votre espace est à jour.</Alert>}
      {changed && <button type="button" onClick={save} disabled={pending || profiles.length === 0} className={`${primaryButton} mt-4`}>{pending && <Spinner />} Enregistrer mes profils</button>}
    </div>
  )
}
