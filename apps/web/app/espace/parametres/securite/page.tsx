import type { Metadata } from 'next'
import { CheckCircle2, KeyRound, MonitorSmartphone, ShieldCheck, XCircle } from 'lucide-react'
import { PageHeader } from '@/components/espace/page-header'
import { PasswordForm } from '@/components/espace/password-form'
import { SessionList } from '@/components/espace/session-list'
import { TwoFactorManager } from '@/components/espace/two-factor-manager'
import { BackLink } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { formatDateTime } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import { getCurrentUser } from '@/lib/server/session'
import type { DeviceSession, LoginEvent, MfaStatus } from '@/lib/types/profile'

export const metadata: Metadata = { title: 'Sécurité et connexions' }

const METHODS: Record<string, string> = {
  password: 'Mot de passe', otp: 'Code par SMS ou e-mail', verification: 'Activation du compte', password_reset: 'Réinitialisation du mot de passe',
}

const card = 'rounded-xl border border-border bg-card p-5 sm:p-6'

export default async function SecurityPage() {
  const [user, mfa, sessions, history] = await Promise.all([
    getCurrentUser(),
    serverData<MfaStatus>('/auth/mfa'),
    serverData<DeviceSession[]>('/auth/sessions'),
    serverData<LoginEvent[]>('/auth/login-history'),
  ])
  if (!user) return null

  return (
    <>
      <BackLink href="/espace/parametres">Retour aux paramètres</BackLink>
      <div className="mt-6"><PageHeader eyebrow="MON COMPTE" title="Sécurité et connexions" description="Gérez la sécurité de votre compte et consultez vos connexions." /></div>
      <div className="grid grid-cols-1 max-w-5xl items-start gap-5 md:grid-cols-2">
        <section className={card}>
          <KeyRound size={22} className="text-primary" />
          <h2 className="mt-4 text-lg font-bold">Mot de passe</h2>
          <p className="mt-2 text-sm leading-6 text-muted-foreground">{user.has_password ? 'Protégez votre compte avec un mot de passe unique.' : 'Vous vous connectez par code. Vous pouvez aussi définir un mot de passe.'}</p>
          <PasswordForm hasPassword={user.has_password} />
        </section>
        <section className={card}>
          <ShieldCheck size={22} className="text-primary" />
          <h2 className="mt-4 text-lg font-bold">Vérification en deux étapes</h2>
          {mfa ? <TwoFactorManager status={mfa} /> : <Alert tone="error" className="mt-4">Indisponible pour le moment.</Alert>}
        </section>
        <section className={`${card} md:col-span-2`}>
          <MonitorSmartphone size={22} className="text-primary" />
          <h2 className="mt-4 text-lg font-bold">Appareils et sessions</h2>
          <p className="mt-2 text-sm leading-6 text-muted-foreground">Un appareil que vous ne reconnaissez pas ? Déconnectez-le puis changez votre mot de passe.</p>
          {sessions ? <SessionList sessions={sessions} /> : <Alert tone="error" className="mt-4">Indisponible pour le moment.</Alert>}
        </section>
        <section className={`${card} md:col-span-2`}>
          <h2 className="text-lg font-bold">Historique des connexions</h2>
          <ul className="mt-4 divide-y divide-border text-sm">
            {(history ?? []).slice(0, 20).map((event, index) => (
              <li key={index} className="flex flex-wrap items-center gap-3 py-3">
                {event.successful ? <CheckCircle2 size={17} className="text-primary" /> : <XCircle size={17} className="text-destructive" />}
                <span className="font-medium">{METHODS[event.method] ?? event.method}</span>
                <span className="text-muted-foreground">{event.successful ? 'réussie' : 'échouée'}</span>
                <span className="ml-auto text-xs text-muted-foreground">{event.ip_address} · {formatDateTime(event.created_at)}</span>
              </li>
            ))}
            {history && history.length === 0 && <li className="py-3 text-muted-foreground">Aucune connexion enregistrée.</li>}
          </ul>
        </section>
      </div>
    </>
  )
}
