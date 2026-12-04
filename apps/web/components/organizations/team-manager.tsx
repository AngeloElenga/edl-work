'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Crown, LogOut, Trash2, UserPlus, X } from 'lucide-react'
import { Avatar } from '@/components/espace/avatar'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field } from '@/components/ui/field'
import { Input, Select } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useSession } from '@/components/providers/session-provider'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDate } from '@/lib/format'
import { MEMBER_ROLES, roleAtLeast } from '@/lib/organizations'
import type { OrganizationDetail, OrganizationInvitation, OrganizationMember } from '@/lib/types/user'

type Pending = { kind: 'remove' | 'transfer'; member: OrganizationMember } | { kind: 'leave' } | null

export function TeamManager({ organization, members, invitations }: { organization: OrganizationDetail; members: OrganizationMember[]; invitations: OrganizationInvitation[] }) {
  const router = useRouter()
  const { user } = useSession()
  const invite = useAction()
  const action = useAction()
  const [identifier, setIdentifier] = React.useState('')
  const [role, setRole] = React.useState('recruiter')
  const [sent, setSent] = React.useState<string | null>(null)
  const [pending, setPending] = React.useState<Pending>(null)

  const base = `/organizations/${organization.id}`
  const admin = roleAtLeast(organization.my_role, 'admin')
  const owner = organization.my_role === 'owner'

  const sendInvitation = (event: React.FormEvent) => {
    event.preventDefault()
    invite.run(async () => {
      const body = await api.post<{ message?: string }>(`${base}/invitations`, { identifier, role })
      setSent(body.message ?? 'Invitation envoyée.')
      setIdentifier('')
      router.refresh()
    })
  }

  const changeRole = (member: OrganizationMember, value: string) => action.run(async () => {
    await api.put(`${base}/members/${member.user_id}`, { role: value })
    router.refresh()
  })

  const cancelInvitation = (invitation: OrganizationInvitation) => action.run(async () => {
    await api.delete(`${base}/invitations/${invitation.id}`)
    router.refresh()
  })

  const confirm = () => action.run(async () => {
    if (!pending) return
    if (pending.kind === 'remove') await api.delete(`${base}/members/${pending.member.user_id}`)
    if (pending.kind === 'transfer') await api.post(`${base}/transfer-ownership`, { user_id: pending.member.user_id })
    if (pending.kind === 'leave') {
      await api.delete(`${base}/membership`)
      setPending(null)
      router.push('/espace')
      router.refresh()
      return
    }
    setPending(null)
    router.refresh()
  })

  return (
    <div className="grid items-start gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(300px,1fr)]">
      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Membres ({members.length})</h2>
        {action.error && !pending && <Alert tone="error" className="mt-4">{action.error.message}</Alert>}
        <ul className="mt-4 divide-y divide-border">
          {members.map((member) => {
            const isMe = member.edl_id === user?.edl_id
            return (
              <li key={member.user_id} className="flex flex-wrap items-center gap-3 py-3">
                <Avatar name={member.full_name} url={member.avatar_url} className="size-10 rounded-full border-0 text-xs" />
                <div className="min-w-0 flex-1">
                  <p className="text-sm font-semibold">{member.full_name}{isMe && <span className="text-muted-foreground"> (vous)</span>}</p>
                  <p className="text-xs text-muted-foreground"><span className="font-mono">{member.edl_id}</span> · depuis le {formatDate(member.joined_at)}</p>
                </div>
                {member.role === 'owner' || !admin || isMe ? (
                  <span className="inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-1 text-xs font-semibold text-primary">{member.role === 'owner' && <Crown size={12} />}{member.role_label}</span>
                ) : (
                  <div className="flex items-center gap-1">
                    <select value={member.role} onChange={(e) => changeRole(member, e.target.value)} disabled={action.pending} aria-label={`Rôle de ${member.full_name}`} className="h-9 rounded-lg border border-border bg-card px-2 text-sm">
                      {MEMBER_ROLES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                    </select>
                    {owner && <button type="button" onClick={() => setPending({ kind: 'transfer', member })} title="Transférer la propriété" aria-label="Transférer la propriété" className="rounded-lg p-2 text-muted-foreground hover:bg-muted hover:text-primary"><Crown size={16} /></button>}
                    <button type="button" onClick={() => setPending({ kind: 'remove', member })} title="Retirer" aria-label={`Retirer ${member.full_name}`} className="rounded-lg p-2 text-muted-foreground hover:bg-destructive/5 hover:text-destructive"><Trash2 size={16} /></button>
                  </div>
                )}
              </li>
            )
          })}
        </ul>
        {!owner && (
          <button type="button" onClick={() => setPending({ kind: 'leave' })} className="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-destructive hover:underline"><LogOut size={15} />Quitter l’organisation</button>
        )}
      </section>

      {admin && (
        <div className="flex flex-col gap-5">
          <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
            <h2 className="text-lg font-bold">Inviter quelqu’un</h2>
            <p className="mt-1 text-sm text-muted-foreground">Par téléphone ou e-mail. S’il n’a pas encore de compte, il pourra le créer avec cette coordonnée.</p>
            <form onSubmit={sendInvitation} className="mt-4 space-y-3" noValidate>
              <Field label="Téléphone ou e-mail" htmlFor="identifier" error={invite.error?.field('identifier')}>
                <Input id="identifier" value={identifier} onChange={(e) => { setSent(null); setIdentifier(e.target.value) }} placeholder="0812345678" />
              </Field>
              <Field label="Rôle" htmlFor="role" hint={MEMBER_ROLES.find((item) => item.value === role)?.text}>
                <Select id="role" value={role} onChange={(e) => setRole(e.target.value)}>
                  {MEMBER_ROLES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                </Select>
              </Field>
              {invite.error && !invite.error.field('identifier') && <Alert tone="error">{invite.error.message}</Alert>}
              {sent && <Alert tone="success">{sent}</Alert>}
              <button type="submit" disabled={invite.pending || !identifier} className={primaryButton}>{invite.pending ? <Spinner /> : <UserPlus size={16} />} Envoyer l’invitation</button>
            </form>
          </section>

          <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
            <h2 className="text-lg font-bold">Invitations en attente</h2>
            <ul className="mt-3 divide-y divide-border">
              {invitations.length === 0 && <li className="py-2 text-sm text-muted-foreground">Aucune.</li>}
              {invitations.map((invitation) => (
                <li key={invitation.id} className="flex items-center gap-2 py-3 text-sm">
                  <div className="min-w-0 flex-1">
                    <p className="font-semibold">{invitation.destination}</p>
                    <p className="text-xs text-muted-foreground">{invitation.role_label} · jusqu’au {formatDate(invitation.expires_at)}</p>
                  </div>
                  <button type="button" onClick={() => cancelInvitation(invitation)} disabled={action.pending} aria-label="Annuler l’invitation" className="rounded-lg p-2 text-muted-foreground hover:bg-muted hover:text-destructive"><X size={16} /></button>
                </li>
              ))}
            </ul>
          </section>
        </div>
      )}

      <ConfirmDialog
        open={pending !== null}
        title={pending?.kind === 'transfer' ? 'Transférer la propriété ?' : pending?.kind === 'leave' ? 'Quitter l’organisation ?' : 'Retirer ce membre ?'}
        confirmLabel={pending?.kind === 'transfer' ? 'Transférer' : pending?.kind === 'leave' ? 'Quitter' : 'Retirer'}
        pending={action.pending}
        error={action.error}
        onConfirm={confirm}
        onClose={() => setPending(null)}
      >
        {pending?.kind === 'transfer' && <>{pending.member.full_name} deviendra propriétaire. Vous resterez administrateur.</>}
        {pending?.kind === 'remove' && <>{pending.member.full_name} n’aura plus accès à l’organisation.</>}
        {pending?.kind === 'leave' && <>Vous n’aurez plus accès à « {organization.name} ». Il faudra une nouvelle invitation pour revenir.</>}
      </ConfirmDialog>
    </div>
  )
}
