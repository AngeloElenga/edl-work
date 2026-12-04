import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { LEGAL_DOCS } from '@/lib/legal'

type Props = { params: Promise<{ doc: string }> }

export function generateStaticParams() {
  return Object.keys(LEGAL_DOCS).map((doc) => ({ doc }))
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  return { title: LEGAL_DOCS[(await params).doc]?.title ?? 'Document introuvable' }
}

export default async function LegalPage({ params }: Props) {
  const doc = LEGAL_DOCS[(await params).doc]
  if (!doc) notFound()

  return (
    <article className="container-site max-w-3xl py-12">
      <h1 className="text-3xl font-bold tracking-tight">{doc.title}</h1>
      <p className="mt-2 text-sm text-muted-foreground">Version {doc.version}</p>
      <div className="mt-8 space-y-8">
        {doc.sections.map((section) => (
          <section key={section.heading}>
            <h2 className="text-lg font-semibold">{section.heading}</h2>
            {section.paragraphs.map((paragraph) => <p key={paragraph.slice(0, 40)} className="mt-2 leading-relaxed text-foreground/85">{paragraph}</p>)}
          </section>
        ))}
      </div>
    </article>
  )
}
