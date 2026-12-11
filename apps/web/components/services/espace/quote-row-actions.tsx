'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { Button } from '@/components/ui/button'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'
import type { Quote } from '@/lib/types/services'

/** Actions du prestataire sur un de ses devis : modifier, retirer, ouvrir le contrat. */
export function QuoteRowActions({ quote }: { quote: Quote }) {
  const router = useRouter()
  const [confirm, setConfirm] = React.useState(false)
  const { pending, error, run } = useAction()

  const withdraw = () => run(async () => {
    await api.post(`/quotes/${quote.id}/withdraw`)
    setConfirm(false)
    toast.success('Devis retiré.')
    router.refresh()
  })

  return (
    <div className="flex flex-wrap items-center gap-2">
      {quote.contract_id && <Link href={`/espace/contrats/${quote.contract_id}`} className="rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-primary-foreground">Voir le contrat</Link>}
      {quote.status === 'submitted' && quote.mission && (
        <>
          <Link href={`/services/missions/${quote.mission.id}/devis`} className="rounded-lg border border-border px-3 py-2 text-sm font-semibold hover:bg-muted">Modifier</Link>
          <Button variant="destructive" size="lg" onClick={() => setConfirm(true)}>Retirer</Button>
        </>
      )}
      <ConfirmDialog open={confirm} title="Retirer ce devis ?" confirmLabel="Retirer le devis" pending={pending} error={error} onConfirm={withdraw} onClose={() => setConfirm(false)}>
        Le client ne verra plus votre proposition. Vous pourrez en envoyer une nouvelle tant que la mission reçoit des devis.
      </ConfirmDialog>
    </div>
  )
}
