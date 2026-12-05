import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { CheckCircle2, XCircle } from 'lucide-react'
import { ReasonAction } from '@/components/admin/reason-action'
import { StaffRolesEditor } from '@/components/admin/staff-roles-editor'
import { BackLink, Section } from '@/components/espace/ui'
import { ROLE_LABELS } from '@/lib/admin'
import { formatDate, formatDateTime } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import { getCurrentUser } from '@/lib/server/session'
import type { AdminUserDetail } from '@/lib/types/admin'
import { placeLabel } from '@/lib/geo'

export const metadata: Metadata = { title: 'Utilisateur' }

const SANCTIONS: Record<string, string> = { 'user.suspended': 'Suspendu', 'user.reactivated': 'Réactivé', 'user.staff_roles_changed': 'Rôles de l’équipe modifiés' }

export default async function AdminUserPage({ params }: { params: Promise<{ id: string }> }) {
  const [me, user] = await Promise.all([getCurrentUser(), serverData<AdminUserDetail>(`/admin/users/${encodeURIComponent((await params).id)}`)])
  if (!me || !user) notFound()
  const can = (permission: string) => me.permissions.includes(permission)
  const isMe = me.edl_id === user.edl_id

  return (
    <>
      <BackLink href="/admin/utilisateurs">Retour aux utilisateurs</BackLink>
      <div className="mt-5 flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold">{user.full_name}</h1>
          <p className="mt-1 text-sm text-muted-foreground"><span className="font-mono">{user.edl_id}</span>{user.headline && ` · ${user.headline}`}</p>
        </div>
        <span className={`rounded-full px-3 py-1.5 text-xs font-semibold ${user.status === 'active' ? 'bg-secondary text-primary' : 'bg-destructive/10 text-destructive'}`}>{user.status_label}</span>
      </div>

      <div className="mt-6 grid grid-cols-1 items-start gap-5 xl:grid-cols-2">
        <Section title="Compte">
          <dl className="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
            <dt className="text-muted-foreground">Téléphone</dt><dd>{user.phone ?? '—'} {user.phone && (user.phone_verified ? '(vérifié)' : '(non vérifié)')}</dd>
            <dt className="text-muted-foreground">E-mail</dt><dd className="break-all">{user.email ?? '—'} {user.email && (user.email_verified ? '(vérifié)' : '(non vérifié)')}</dd>
            <dt className="text-muted-foreground">Localisation</dt><dd>{placeLabel({ commune: user.commune, city: user.city }) || '—'}</dd>
            <dt className="text-muted-foreground">Rôles</dt><dd>{user.roles.map((role) => ROLE_LABELS[role] ?? role).join(', ') || '—'}</dd>
            <dt className="text-muted-foreground">Confiance</dt><dd>Niveau {user.trust_level}</dd>
            <dt className="text-muted-foreground">2 étapes</dt><dd>{user.mfa_enabled ? 'Activée' : 'Non'}</dd>
            <dt className="text-muted-foreground">Inscription</dt><dd>{formatDate(user.created_at)}</dd>
            <dt className="text-muted-foreground">Connexion</dt><dd>{user.last_login_at ? formatDateTime(user.last_login_at) : '—'}</dd>
            <dt className="text-muted-foreground">Candidatures</dt><dd>{user.applications_count}</dd>
          </dl>
          {user.organizations.length > 0 && (
            <div className="mt-4 border-t border-border pt-4 text-sm">
              <p className="font-semibold">Organisations</p>
              <ul className="mt-2 space-y-1">{user.organizations.map((organization) => <li key={organization.id}><Link href={`/admin/verifications/${organization.id}`} className="text-primary hover:underline">{organization.name}</Link> <span className="text-muted-foreground">· {organization.role}</span></li>)}</ul>
            </div>
          )}
          {can('users.manage') && !isMe && (
            <div className="mt-5 flex flex-wrap gap-2 border-t border-border pt-4">
              {user.status === 'suspended'
                ? <ReasonAction label="Réactiver le compte" title="Réactiver le compte" endpoint={`/admin/users/${user.id}/reactivate`} minLength={5} />
                : <ReasonAction label="Suspendre le compte" title="Suspendre le compte" description="La personne sera déconnectée de tous ses appareils et ne pourra plus se connecter." endpoint={`/admin/users/${user.id}/suspend`} tone="danger" />}
            </div>
          )}
        </Section>

        {can('roles.manage') && (
          <Section title="Rôles de l’équipe" description={isMe ? 'Vous ne pouvez pas retirer votre propre rôle d’administrateur.' : undefined}>
            <StaffRolesEditor userId={user.id} current={user.roles} />
          </Section>
        )}

        <Section title="Sanctions et décisions">
          <ul className="mt-4 space-y-3 text-sm">
            {user.sanctions.length === 0 && <li className="text-muted-foreground">Aucune.</li>}
            {user.sanctions.map((item, index) => (
              <li key={index} className="border-l-2 border-primary/40 pl-3">
                <p className="font-semibold">{SANCTIONS[item.action] ?? item.action}</p>
                <p className="text-xs text-muted-foreground">{formatDateTime(item.at)}{item.by && ` · ${item.by}`}</p>
                {item.reason && <p className="mt-1 text-muted-foreground">{item.reason}</p>}
              </li>
            ))}
          </ul>
        </Section>

        <Section title="Dernières connexions">
          <ul className="mt-4 divide-y divide-border text-sm">
            {user.login_history.length === 0 && <li className="py-2 text-muted-foreground">Aucune.</li>}
            {user.login_history.map((event, index) => (
              <li key={index} className="flex items-center gap-2 py-2">
                {event.successful ? <CheckCircle2 size={15} className="text-primary" /> : <XCircle size={15} className="text-destructive" />}
                <span>{event.method}</span>
                {event.failure_reason && <span className="text-xs text-destructive">{event.failure_reason}</span>}
                <span className="ml-auto text-xs text-muted-foreground">{event.ip_address} · {formatDateTime(event.at)}</span>
              </li>
            ))}
          </ul>
        </Section>
      </div>
    </>
  )
}
