import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound, redirect } from 'next/navigation'
import { ShieldCheck } from 'lucide-react'
import { EspaceShell } from '@/components/espace/espace-shell'
import { primaryButton } from '@/components/espace/ui'
import { buildAdminNav } from '@/lib/espace-nav'
import { getCurrentUser } from '@/lib/server/session'

export const metadata: Metadata = { title: { default: 'Administration', template: '%s · Administration | EDL Work' } }

/** Administration : réservée à l'équipe, avec la vérification en deux étapes (exigée aussi par Laravel). */
export default async function AdminLayout({ children }: { children: React.ReactNode }) {
  const user = await getCurrentUser()
  if (!user) redirect('/connexion?redirect=/admin')
  if (user.staff_roles.length === 0) notFound()

  return (
    <EspaceShell sections={buildAdminNav(user)} area="Administration" help={false}>
      {user.mfa.enabled ? children : (
        <section className="max-w-xl rounded-xl border border-border bg-card p-8">
          <ShieldCheck size={26} className="text-primary" />
          <h1 className="mt-4 text-2xl font-bold">Vérification en deux étapes requise</h1>
          <p className="mt-2 text-sm leading-6 text-muted-foreground">Par sécurité, l’administration n’est accessible qu’aux comptes protégés par une application d’authentification.</p>
          <Link href="/espace/parametres/securite" className={`${primaryButton} mt-5`}>Activer la vérification</Link>
        </section>
      )}
    </EspaceShell>
  )
}
