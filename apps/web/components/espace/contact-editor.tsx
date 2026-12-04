'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { BadgeCheck, Mail, Phone } from 'lucide-react'
import { CodeInput } from '@/components/auth/code-input'
import { DevCode } from '@/components/auth/dev-code'
import { Alert } from '@/components/ui/alert'
import { Input } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { primaryButton } from './ui'

/** Ajout ou changement d'une coordonnée : un code est envoyé à la nouvelle adresse ou au nouveau numéro. */
export function ContactEditor({ type, value, verified }: { type: 'email' | 'phone'; value: string | null; verified: boolean }) {
  const router = useRouter()
  const { pending, error, setError, run } = useAction()
  const [step, setStep] = React.useState<'view' | 'enter' | 'code'>('view')
  const [input, setInput] = React.useState('')
  const [code, setCode] = React.useState('')
  const [destination, setDestination] = React.useState('')
  const [devCode, setDevCode] = React.useState<string>()
  const [done, setDone] = React.useState<string | null>(null)

  const isEmail = type === 'email'
  const Icon = isEmail ? Mail : Phone
  const label = isEmail ? 'Adresse e-mail' : 'Téléphone'

  const request = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ data: { destination: string; dev_code?: string } }>(`/me/contacts/${type}/request`, { value: input })
      setDestination(body.data.destination)
      setDevCode(body.data.dev_code)
      setCode('')
      setStep('code')
    })
  }

  const verify = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ message?: string }>(`/me/contacts/${type}/verify`, { value: input, code })
      setDone(body.message ?? 'Coordonnée vérifiée.')
      setStep('view')
      router.refresh()
    })
  }

  const cancel = () => { setStep('view'); setError(null) }

  return (
    <div className="rounded-lg border border-border p-4">
      <div className="flex flex-wrap items-center gap-3">
        <span className="flex size-10 items-center justify-center rounded-lg bg-secondary text-primary"><Icon size={18} /></span>
        <div className="min-w-0 flex-1">
          <p className="text-xs text-muted-foreground">{label}</p>
          <p className="flex items-center gap-1.5 truncate text-sm font-semibold">
            {value ?? 'Non renseigné'}
            {value && (verified ? <BadgeCheck size={15} className="text-primary" aria-label="Vérifié" /> : <span className="text-xs font-normal text-muted-foreground">(non vérifié)</span>)}
          </p>
        </div>
        {step === 'view' && <button type="button" onClick={() => { setInput(''); setDone(null); setStep('enter') }} className="text-sm font-semibold text-primary">{value ? 'Changer' : 'Ajouter'}</button>}
      </div>

      {done && step === 'view' && <Alert tone="success" className="mt-3">{done}</Alert>}

      {step === 'enter' && (
        <form onSubmit={request} className="mt-4 space-y-3" noValidate>
          <Input type={isEmail ? 'email' : 'tel'} value={input} onChange={(e) => setInput(e.target.value)} placeholder={isEmail ? 'nom@exemple.com' : '0812345678'} aria-label={`Nouvelle ${label.toLowerCase()}`} autoFocus />
          {error && <p role="alert" className="text-sm text-destructive">{error.field('value') ?? error.message}</p>}
          <div className="flex gap-2">
            <button type="submit" disabled={pending || !input} className={primaryButton}>{pending && <Spinner />} Recevoir un code</button>
            <button type="button" onClick={cancel} className="rounded-lg px-4 text-sm font-semibold text-muted-foreground hover:bg-muted">Annuler</button>
          </div>
        </form>
      )}

      {step === 'code' && (
        <form onSubmit={verify} className="mt-4 space-y-3" noValidate>
          <p className="text-sm text-muted-foreground">Code envoyé à <strong className="text-foreground">{destination}</strong>.</p>
          <DevCode code={devCode} />
          <CodeInput id={`code-${type}`} value={code} onChange={setCode} invalid={Boolean(error)} />
          {error && <p role="alert" className="text-sm text-destructive">{error.field('code') ?? error.message}</p>}
          <div className="flex gap-2">
            <button type="submit" disabled={pending || code.length < 6} className={primaryButton}>{pending && <Spinner />} Vérifier</button>
            <button type="button" onClick={cancel} className="rounded-lg px-4 text-sm font-semibold text-muted-foreground hover:bg-muted">Annuler</button>
          </div>
        </form>
      )}
    </div>
  )
}
