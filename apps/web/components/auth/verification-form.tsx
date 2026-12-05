'use client'

import * as React from 'react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Field } from '@/components/ui/field'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { CodeInput } from './code-input'
import { DevCode } from './dev-code'
import { ResendCode } from './resend-code'

type Props = { identifier: string; destination?: string; devCode?: string; sendOnOpen?: boolean }

/** Dernière étape de l'inscription : le code reçu active le compte et ouvre la session. */
export function VerificationForm({ identifier, destination, devCode: initialDevCode, sendOnOpen = false }: Props) {
  const { pending, error, run } = useAction()
  const [code, setCode] = React.useState('')
  const [devCode, setDevCode] = React.useState(initialDevCode)
  const [shownDestination, setShownDestination] = React.useState(destination ?? identifier)
  const sent = React.useRef(false)

  // Arrivée depuis la connexion avec un compte jamais vérifié : on envoie un code tout de suite.
  React.useEffect(() => {
    if (!sendOnOpen || sent.current) return
    sent.current = true
    api.post<{ data: { destination: string; dev_code?: string } }>('/auth/otp/resend', { identifier, purpose: 'verification' })
      .then((body) => { setShownDestination(body.data.destination); setDevCode(body.data.dev_code) })
      .catch(() => undefined)
  }, [sendOnOpen, identifier])

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.session('verify', { identifier, code })
      // Chargement complet : la nouvelle session est prise en compte partout, sans rester sur cette page.
      window.location.replace('/espace?bienvenue=1')
    })
  }

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      <Alert tone="info">Saisissez le code à 6 chiffres envoyé à <strong>{shownDestination}</strong>. Il est valable 10 minutes.</Alert>
      <DevCode code={devCode} />
      {error && <Alert tone="error">{error.field('code') ?? error.message}</Alert>}
      <Field label="Code de vérification" htmlFor="code">
        <CodeInput id="code" value={code} onChange={setCode} invalid={Boolean(error)} />
      </Field>
      <Button type="submit" size="xl" className="w-full" disabled={pending || code.length < 6}>
        {pending && <Spinner />} Activer mon compte
      </Button>
      <ResendCode identifier={identifier} purpose="verification" onSent={setDevCode} />
    </form>
  )
}
