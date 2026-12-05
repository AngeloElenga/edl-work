import { Award, BadgeCheck, ShieldAlert, ShieldCheck } from 'lucide-react'
import { formatDate } from '@/lib/format'
import type { Certificate } from '@/lib/types/trainings'

/** Attestation telle qu'elle s'imprime et se vérifie. `qr` : SVG du QR de vérification. */
export function CertificateView({ certificate, qr }: { certificate: Certificate; qr?: string | null }) {
  return (
    <div className="space-y-4">
      <div className={`flex items-start gap-3 rounded-xl border p-4 print:hidden ${certificate.valid ? 'border-emerald-600/25 bg-emerald-50 text-emerald-900 dark:bg-emerald-500/10 dark:text-emerald-200' : 'border-destructive/25 bg-destructive/5 text-destructive'}`}>
        {certificate.valid ? <ShieldCheck className="mt-0.5 shrink-0" /> : <ShieldAlert className="mt-0.5 shrink-0" />}
        <div className="text-sm">
          <p className="font-bold">{certificate.valid ? 'Attestation authentique et valide.' : 'Attestation révoquée par l’organisme.'}</p>
          {!certificate.valid && (
            <p>Révoquée le {formatDate(certificate.revoked_at)}{certificate.revoke_reason ? ` : ${certificate.revoke_reason}` : '.'}</p>
          )}
        </div>
      </div>

      <article className="relative overflow-hidden rounded-2xl border-2 border-primary/30 bg-card p-8 text-center sm:p-12 print:border-black">
        <Award className="mx-auto text-primary" size={44} strokeWidth={1.5} />
        <p className="mt-4 text-xs font-bold tracking-[.2em] text-primary">{certificate.type_label.toUpperCase()}</p>
        <p className="mt-8 text-sm text-muted-foreground">Décernée à</p>
        <p className="mt-1 text-3xl font-bold tracking-tight">{certificate.holder_name}</p>
        <p className="mt-6 text-sm text-muted-foreground">pour la formation</p>
        <p className="mt-1 text-xl font-semibold">« {certificate.course_title} »</p>
        {certificate.result && <p className="mt-3 font-medium">{certificate.result}</p>}
        <p className="mt-6 inline-flex items-center gap-1 text-sm">
          délivrée par <span className="font-semibold">{certificate.issuer.name}</span>
          {certificate.issuer.verified && <BadgeCheck size={16} className="text-primary" aria-label="Organisation vérifiée" />}
        </p>
        <p className="mt-1 text-sm text-muted-foreground">le {formatDate(certificate.issued_at)}</p>
        <div className="mt-8 flex flex-col items-center gap-2">
          {qr && <div className="rounded-lg bg-white p-2" role="img" aria-label="QR code de vérification" dangerouslySetInnerHTML={{ __html: qr }} />}
          <p className="font-mono text-sm font-semibold tracking-wider">{certificate.code}</p>
          <p className="text-xs text-muted-foreground">Vérifiable en ligne sur la page « Vérifier une attestation »</p>
        </div>
        {!certificate.valid && <p className="absolute right-[-3rem] top-8 rotate-45 bg-destructive px-16 py-1 text-xs font-bold text-white">RÉVOQUÉE</p>}
      </article>
      <p className="text-xs leading-5 text-muted-foreground">{certificate.notice}</p>
    </div>
  )
}
