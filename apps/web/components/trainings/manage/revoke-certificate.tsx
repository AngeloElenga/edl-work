'use client'

import { ReasonAction } from '@/components/admin/reason-action'

export function RevokeCertificate({ code }: { code: string }) {
  return (
    <ReasonAction
      label="Révoquer l’attestation"
      title="Révoquer l’attestation"
      description="La vérification publique indiquera « révoquée » avec ce motif. L’apprenant est prévenu."
      endpoint={`/manage/certificates/${code}/revoke`}
      minLength={5}
      tone="danger"
    />
  )
}
