'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'

export function WithdrawApplication({ id, jobTitle }: { id: string; jobTitle: string }) {
  const router = useRouter()
  const [open, setOpen] = React.useState(false)
  const { pending, error, run } = useAction()

  const confirm = () => run(async () => {
    await api.post(`/me/applications/${id}/withdraw`)
    toast.success('Candidature retirée.')
    setOpen(false)
    router.refresh()
  })

  return (
    <>
      <Button variant="destructive" size="xl" onClick={() => setOpen(true)}>Retirer ma candidature</Button>
      <Dialog open={open} onClose={() => setOpen(false)} title="Retirer la candidature ?">
        <p className="text-sm leading-relaxed">Votre candidature pour « {jobTitle} » ne sera plus examinée. Vous ne pourrez pas postuler de nouveau à cette offre.</p>
        {error && <Alert tone="error" className="mt-4">{error.message}</Alert>}
        <div className="mt-6 flex justify-end gap-2">
          <Button variant="outline" size="xl" onClick={() => setOpen(false)}>Annuler</Button>
          <Button variant="destructive" size="xl" onClick={confirm} disabled={pending}>{pending && <Spinner />} Retirer</Button>
        </div>
      </Dialog>
    </>
  )
}
