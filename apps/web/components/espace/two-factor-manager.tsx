'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import QRCode from 'qrcode'
import { Copy, ShieldCheck } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Input } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { MfaStatus } from '@/lib/types/profile'
import { ConfirmDialog } from './confirm-dialog'
import { primaryButton } from './ui'

const secondary = 'inline-flex items-center justify-center gap-2 rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold hover:bg-muted disabled:opacity-50'

/** Vérification en deux étapes par application (Google Authenticator, Microsoft Authenticator…). */
export function TwoFactorManager({ status }: { status: MfaStatus }) {
  const router = useRouter()
  const { pending, error, setError, run } = useAction()
  const [setup, setSetup] = React.useState<{ secret: string; svg: string } | null>(null)
  const [code, setCode] = React.useState('')
  const [codes, setCodes] = React.useState<string[] | null>(null)
  const [disabling, setDisabling] = React.useState(false)
  const [regenerating, setRegenerating] = React.useState(false)

  const start = () => run(async () => {
    const body = await api.post<{ data: { secret: string; otpauth_uri: string } }>('/auth/mfa/setup')
    setSetup({ secret: body.data.secret, svg: await QRCode.toString(body.data.otpauth_uri, { type: 'svg', margin: 1, width: 200 }) })
    setCode('')
  })

  const confirm = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ data: { recovery_codes: string[] } }>('/auth/mfa/confirm', { code })
      setCodes(body.data.recovery_codes)
      setSetup(null)
      router.refresh()
    })
  }

  const regenerate = () => run(async () => {
    const body = await api.post<{ data: { recovery_codes: string[] } }>('/auth/mfa/recovery-codes', { code })
    setCodes(body.data.recovery_codes)
    setRegenerating(false)
    setCode('')
    router.refresh()
  })

  const disable = () => run(async () => {
    await api.delete('/auth/mfa', { code })
    setDisabling(false)
    setCode('')
    router.refresh()
  })

  if (codes) {
    return (
      <div className="mt-4 space-y-4">
        <Alert tone="success">Gardez ces codes de secours en lieu sûr (papier, gestionnaire de mots de passe). Chacun ne sert qu’une fois, si vous perdez votre téléphone. Ils ne seront plus affichés.</Alert>
        <ul className="grid grid-cols-2 gap-2 rounded-lg bg-muted p-4 font-mono text-sm">{codes.map((item) => <li key={item}>{item}</li>)}</ul>
        <div className="flex flex-wrap gap-2">
          <button type="button" onClick={() => navigator.clipboard?.writeText(codes.join('\n'))} className={secondary}><Copy size={16} />Copier</button>
          <button type="button" onClick={() => setCodes(null)} className={primaryButton}>J’ai noté mes codes</button>
        </div>
      </div>
    )
  }

  if (setup) {
    return (
      <form onSubmit={confirm} className="mt-4 space-y-4" noValidate>
        <ol className="list-decimal space-y-1 pl-5 text-sm text-muted-foreground">
          <li>Installez une application d’authentification (Google Authenticator, Microsoft Authenticator…).</li>
          <li>Scannez ce QR code avec elle.</li>
          <li>Saisissez le code à 6 chiffres qu’elle affiche.</li>
        </ol>
        <div className="w-fit rounded-xl bg-white p-3" role="img" aria-label="QR code à scanner" dangerouslySetInnerHTML={{ __html: setup.svg }} />
        <p className="text-xs text-muted-foreground">Impossible de scanner ? Saisissez cette clé : <span className="break-all font-mono text-foreground">{setup.secret}</span></p>
        <Input value={code} onChange={(e) => setCode(e.target.value.replace(/\D/g, '').slice(0, 6))} inputMode="numeric" autoComplete="one-time-code" placeholder="Code à 6 chiffres" aria-label="Code de l’application" className="max-w-xs font-mono tracking-widest" />
        {error && <p role="alert" className="text-sm text-destructive">{error.field('code') ?? error.message}</p>}
        <div className="flex gap-2">
          <button type="submit" disabled={pending || code.length < 6} className={primaryButton}>{pending && <Spinner />} Activer</button>
          <button type="button" onClick={() => setSetup(null)} className={secondary}>Annuler</button>
        </div>
      </form>
    )
  }

  return (
    <div className="mt-4 space-y-3">
      {status.enabled ? (
        <>
          <p className="flex items-center gap-2 text-sm font-semibold text-primary"><ShieldCheck size={17} />Activée · {status.recovery_codes_remaining} code{status.recovery_codes_remaining > 1 ? 's' : ''} de secours restant{status.recovery_codes_remaining > 1 ? 's' : ''}</p>
          <div className="flex flex-wrap gap-2">
            <button type="button" onClick={() => { setError(null); setCode(''); setRegenerating(true) }} className={secondary}>Nouveaux codes de secours</button>
            {!status.required && <button type="button" onClick={() => { setError(null); setCode(''); setDisabling(true) }} className="rounded-lg px-4 py-3 text-sm font-semibold text-destructive hover:bg-destructive/5">Désactiver</button>}
          </div>
          {status.required && <p className="text-xs text-muted-foreground">Obligatoire pour les comptes d’administration.</p>}
        </>
      ) : (
        <>
          <p className="text-sm leading-6 text-muted-foreground">Même si quelqu’un découvre votre mot de passe, il ne pourra pas se connecter sans votre téléphone.</p>
          {error && <Alert tone="error">{error.message}</Alert>}
          <button type="button" onClick={start} disabled={pending} className={primaryButton}>{pending && <Spinner />} Configurer la vérification</button>
        </>
      )}

      {[{ open: regenerating, close: () => setRegenerating(false), title: 'Nouveaux codes de secours', label: 'Générer', action: regenerate, text: 'Les anciens codes ne fonctionneront plus.' },
        { open: disabling, close: () => setDisabling(false), title: 'Désactiver la vérification en deux étapes ?', label: 'Désactiver', action: disable, text: 'Votre compte sera moins protégé.' }].map((dialog) => (
        <ConfirmDialog key={dialog.title} open={dialog.open} title={dialog.title} confirmLabel={dialog.label} pending={pending} error={error} onConfirm={dialog.action} onClose={dialog.close}>
          <p>{dialog.text} Saisissez un code de votre application pour confirmer.</p>
          <Input value={code} onChange={(e) => setCode(e.target.value.trim())} autoComplete="one-time-code" className="mt-3 font-mono tracking-widest" aria-label="Code de l’application" />
        </ConfirmDialog>
      ))}
    </div>
  )
}
