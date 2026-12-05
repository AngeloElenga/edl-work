import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight, LockKeyhole } from 'lucide-react'
import { ConsentList } from '@/components/espace/consent-list'
import { ContactEditor } from '@/components/espace/contact-editor'
import { NotificationPreferences } from '@/components/espace/notification-preferences'
import { PageHeader } from '@/components/espace/page-header'
import { ProfilesEditor } from '@/components/espace/profiles-editor'
import { Section } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import { getCurrentUser } from '@/lib/server/session'
import type { Consent, NotificationPreferenceRow } from '@/lib/types/profile'

export const metadata: Metadata = { title: 'Paramètres' }

export default async function SettingsPage() {
  const [user, preferences, consents] = await Promise.all([
    getCurrentUser(),
    serverData<NotificationPreferenceRow[]>('/me/notification-preferences'),
    serverData<Consent[]>('/me/consents'),
  ])
  if (!user) return null

  return (
    <>
      <PageHeader eyebrow="MON COMPTE" title="Paramètres" description="Gérez votre compte et vos préférences de communication." />
      <div className="grid grid-cols-1 max-w-5xl items-start gap-5 lg:grid-cols-2">
        {user.staff_roles.length === 0 && (
          <div id="profils" className="scroll-mt-24 lg:col-span-2">
            <Section title="Mes profils" description="Ce que vous faites sur la plateforme. Votre espace s’adapte à ces choix ; vous pouvez en cumuler plusieurs.">
              <ProfilesEditor current={user.profiles} recruiting={user.capabilities.recruit} />
            </Section>
          </div>
        )}
        <Section title="Coordonnées de connexion" description="Vous pouvez vous connecter avec l’une ou l’autre. Chaque changement est confirmé par un code.">
          <div className="mt-4 flex flex-col gap-3">
            <ContactEditor type="phone" value={user.phone} verified={user.phone_verified} />
            <ContactEditor type="email" value={user.email} verified={user.email_verified} />
          </div>
          <p className="mt-4 text-xs text-muted-foreground">Identifiant : <span className="font-mono">{user.edl_id}</span></p>
        </Section>

        <Section title="Préférences de notification">
          {preferences ? <NotificationPreferences rows={preferences} /> : <Alert tone="error" className="mt-4">Préférences indisponibles pour le moment.</Alert>}
        </Section>

        <Section title="Confidentialité et consentements" className="lg:col-span-2">
          {consents ? <ConsentList consents={consents} /> : <Alert tone="error" className="mt-4">Consentements indisponibles pour le moment.</Alert>}
        </Section>

        <Link href="/espace/parametres/securite" className="flex items-start gap-3 rounded-xl border border-border bg-secondary p-4 hover:shadow-md lg:col-span-2">
          <LockKeyhole size={19} className="mt-0.5 shrink-0 text-primary" />
          <span className="flex-1 text-sm leading-6"><strong>Sécurité et connexions</strong> : mot de passe, vérification en deux étapes, appareils connectés et historique.</span>
          <ArrowRight size={16} className="mt-1 text-primary" />
        </Link>
      </div>
    </>
  )
}
