'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Building2 } from 'lucide-react'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDate } from '@/lib/format'
import type { OrganizationInvitation } from '@/lib/types/user'
import { toast } from '@/lib/toast'

export function InvitationList({ invitations }: { invitations: OrganizationInvitation[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()

  const answer = (invitation: OrganizationInvitation, accept: boolean) => run(async () => {
    await api.post(`/me/invitations/${invitation.id}/${accept ? 'accept' : 'decline'}`)
    toast.success(accept ? 'Invitation acceptée.' : 'Invitation refusée.')
    if (accept && invitation.organization) router.push(`/espace/organisations/${invitation.organization.id}`)
    router.refresh()
  })

  if (invitations.length === 0) {
    return <p className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">Aucune invitation en attente. Quand une organisation vous invite, l’invitation apparaît ici.</p>
  }

  return (
    <div className="flex max-w-3xl flex-col gap-4">
      {error && <Alert tone="error">{error.message}</Alert>}
      {invitations.map((invitation) => (
        <section key={invitation.id} className="flex flex-wrap items-center gap-4 rounded-xl border border-border bg-card p-5">
          <span className="flex size-12 items-center justify-center rounded-lg bg-secondary text-primary"><Building2 size={20} /></span>
          <div className="min-w-0 flex-1">
            <p className="font-bold">{invitation.organization?.name}</p>
            <p className="mt-1 text-sm text-muted-foreground">Rôle proposé : {invitation.role_label}{invitation.invited_by && ` · par ${invitation.invited_by}`}</p>
            <p className="mt-1 text-xs text-muted-foreground">Valable jusqu’au {formatDate(invitation.expires_at)}</p>
          </div>
          <div className="flex gap-2">
            <button type="button" onClick={() => answer(invitation, true)} disabled={pending} className={primaryButton}>Accepter</button>
            <button type="button" onClick={() => answer(invitation, false)} disabled={pending} className="rounded-lg px-4 py-3 text-sm font-semibold text-muted-foreground hover:bg-muted">Refuser</button>
          </div>
        </section>
      ))}
    </div>
  )
}
