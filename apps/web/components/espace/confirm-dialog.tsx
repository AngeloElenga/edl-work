'use client'

import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Spinner } from '@/components/ui/spinner'
import type { ApiError } from '@/lib/api/client'

/** Confirmation d'une action irréversible (suppression…). */
export function ConfirmDialog({ open, title, children, confirmLabel = 'Supprimer', pending, error, onConfirm, onClose }: {
  open: boolean
  title: string
  children: React.ReactNode
  confirmLabel?: string
  pending: boolean
  error: ApiError | null
  onConfirm: () => void
  onClose: () => void
}) {
  return (
    <Dialog open={open} onClose={onClose} title={title}>
      <div className="text-sm leading-relaxed">{children}</div>
      {error && <Alert tone="error" className="mt-4">{error.message}</Alert>}
      <div className="mt-6 flex justify-end gap-2">
        <Button variant="outline" size="xl" onClick={onClose}>Annuler</Button>
        <Button variant="destructive" size="xl" onClick={onConfirm} disabled={pending}>{pending && <Spinner />} {confirmLabel}</Button>
      </div>
    </Dialog>
  )
}
