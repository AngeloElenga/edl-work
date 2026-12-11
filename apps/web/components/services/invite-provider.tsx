'use client'

import * as React from 'react'
import Link from 'next/link'
import { Send } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Select } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { Alert } from '@/components/ui/alert'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'
import type { ManagedMission } from '@/lib/types/services'

/** Invite ce prestataire à proposer un devis sur l'une de mes missions ouvertes. */
export function InviteProvider({ edlId, name }: { edlId: string; name: string }) {
  const [open, setOpen] = React.useState(false)
  const [missions, setMissions] = React.useState<ManagedMission[] | null>(null)
  const [selected, setSelected] = React.useState('')
  const { pending, error, run } = useAction()

  const openDialog = () => {
    setOpen(true)
    if (missions === null) {
      api.get<{ data: ManagedMission[] }>('/me/missions?state=active').then((body) => {
        const usable = body.data.filter((mission) => mission.status === 'open' || mission.status === 'draft')
        setMissions(usable)
        setSelected(usable[0]?.id ?? '')
      }).catch(() => setMissions([]))
    }
  }

  const invite = () => run(async () => {
    const body = await api.post<{ message?: string }>(`/manage/missions/${selected}/invitations`, { edl_id: edlId })
    toast.success(body.message ?? 'Invitation envoyée.')
    setOpen(false)
  })

  return (
    <>
      <Button size="xl" className="w-full" onClick={openDialog}><Send size={16} />Inviter à une mission</Button>
      <Dialog open={open} onClose={() => setOpen(false)} title={`Inviter ${name}`}>
        {missions === null ? (
          <p className="flex items-center gap-2 text-sm text-muted-foreground"><Spinner /> Chargement de vos missions…</p>
        ) : missions.length === 0 ? (
          <div className="space-y-4 text-sm">
            <p>Vous n’avez pas de mission ouverte. Publiez votre besoin, puis invitez ce prestataire à proposer un devis.</p>
            <Link href="/espace/missions/nouvelle" className="font-semibold text-primary">Publier une mission</Link>
          </div>
        ) : (
          <div className="space-y-4">
            <Field label="Mission" htmlFor="invite-mission">
              <Select id="invite-mission" value={selected} onChange={(e) => setSelected(e.target.value)}>
                {missions.map((mission) => <option key={mission.id} value={mission.id}>{mission.title}{mission.status === 'draft' ? ' (brouillon)' : ''}</option>)}
              </Select>
            </Field>
            <p className="text-xs text-muted-foreground">Le prestataire est prévenu dès que la mission est publiée. Une mission « sur invitation » n’est visible que des prestataires invités.</p>
            {error && <Alert tone="error">{error.message}</Alert>}
            <div className="flex justify-end gap-2">
              <Button variant="outline" size="xl" onClick={() => setOpen(false)}>Annuler</Button>
              <Button size="xl" onClick={invite} disabled={pending || !selected}>{pending && <Spinner />} Envoyer l’invitation</Button>
            </div>
          </div>
        )}
      </Dialog>
    </>
  )
}
