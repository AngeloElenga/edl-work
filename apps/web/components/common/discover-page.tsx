import Link from 'next/link'
import { ArrowRight, BookOpen } from 'lucide-react'
import { DISCOVER, PREVIEW_COURSES, type DiscoverKind } from '@/lib/discover'

export function DiscoverPage({ kind }: { kind: DiscoverKind }) {
  const config = DISCOVER[kind]
  const Icon = config.icon

  return (
    <>
      <section className="bg-secondary py-16">
        <div className="container-site">
          <span className="flex size-12 items-center justify-center rounded-xl bg-card text-primary"><Icon size={23} /></span>
          <p className="mt-6 text-xs font-bold tracking-[.15em] text-primary">{config.label}</p>
          <h1 className="mt-3 max-w-3xl text-balance text-4xl font-bold tracking-tight sm:text-5xl">{config.title}</h1>
          <p className="mt-4 max-w-2xl text-lg leading-7 text-muted-foreground">{config.description}</p>
        </div>
      </section>
      <section className="container-site py-14">
        {kind === 'formations' ? (
          <>
            <h2 className="text-2xl font-bold">Aperçu des formations</h2>
            <p className="mt-2 text-sm text-muted-foreground">Le catalogue ouvrira prochainement ; les inscriptions ne sont pas encore possibles.</p>
            <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
              {PREVIEW_COURSES.map((course) => (
                <article key={course.title} className="rounded-xl border border-border bg-card p-6">
                  <BookOpen className="text-primary" />
                  <p className="mt-5 text-xs font-bold tracking-wider text-primary">{course.category}</p>
                  <h3 className="mt-2 text-lg font-bold">{course.title}</h3>
                  <p className="mt-2 text-sm leading-6 text-muted-foreground">{course.detail}</p>
                  <p className="mt-5 text-xs text-muted-foreground">Exemple · {course.duration}</p>
                </article>
              ))}
            </div>
          </>
        ) : (
          <div className="rounded-xl border border-border bg-card p-8">
            <h2 className="text-xl font-bold">Une nouvelle expérience se prépare</h2>
            <p className="mt-3 max-w-2xl leading-7 text-muted-foreground">Cette fonctionnalité arrive bientôt sur la plateforme. Votre compte actuel y donnera accès directement.</p>
            {kind !== 'emplois' && <Link href="/emplois" className="mt-5 inline-flex items-center gap-2 text-sm font-bold text-primary">Explorer les emplois <ArrowRight size={16} /></Link>}
          </div>
        )}
      </section>
    </>
  )
}
