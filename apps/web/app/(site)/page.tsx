import Image from 'next/image'
import Link from 'next/link'
import { ArrowRight, BadgeCheck, BookOpen, BriefcaseBusiness, ChevronRight, CircleUserRound, MapPin, Search, Sparkles, UsersRound, Wrench } from 'lucide-react'
import { JobCard } from '@/components/jobs/job-card'
import { PREVIEW_COURSES } from '@/lib/discover'
import { CourseCard } from '@/components/trainings/course-card'
import type { CourseCard as CourseCardType } from '@/lib/types/trainings'
import { serverApi, serverData } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import { CitySelect } from '@/components/jobs/job-filters'
import type { City, Job } from '@/lib/types/jobs'

const pillars = [
  { icon: BriefcaseBusiness, title: 'Trouvez un emploi', text: 'Des opportunités qui correspondent à vos ambitions.', href: '/emplois' },
  { icon: BookOpen, title: 'Développez vos compétences', text: 'Apprenez et avancez à votre rythme.', href: '/formations' },
  { icon: Wrench, title: 'Proposez vos services', text: 'Donnez de la visibilité à votre savoir-faire.', href: '/services' },
  { icon: CircleUserRound, title: 'Valorisez votre profil', text: 'Votre parcours mérite de se démarquer.', href: '/identite' },
]

const steps = [
  { icon: CircleUserRound, title: 'Créez votre profil', text: 'Présentez votre parcours, vos compétences et vos ambitions.' },
  { icon: Search, title: 'Explorez les opportunités', text: 'Découvrez des emplois, formations et services adaptés à vos besoins.' },
  { icon: UsersRound, title: 'Connectez-vous', text: 'Rencontrez les personnes qui feront avancer vos projets.' },
]

export default async function HomePage() {
  const [features, user] = await Promise.all([getFeatures(), getCurrentUser()])
  const [latest, cities] = features.jobs
    ? await Promise.all([
        serverApi<Paginated<Job>>('/jobs?per_page=3', { auth: false, revalidate: 60 }),
        serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
      ])
    : [null, null]
  const courses = features.trainings ? await serverApi<Paginated<CourseCardType>>('/courses?per_page=3', { auth: false, revalidate: 120 }) : null

  return (
    <>
      <section className="overflow-hidden bg-hero">
        <div className="container-site grid grid-cols-1 items-center gap-10 pt-12 lg:grid-cols-[1.05fr_.95fr] lg:gap-16 lg:pt-16">
          <div className="pb-12 lg:pb-20">
            <div className="inline-flex items-center gap-2 rounded-full border border-primary/15 bg-card px-3 py-1.5 text-xs font-bold tracking-wide text-primary"><Sparkles size={14} /> VOTRE AVENIR, NOTRE PRIORITÉ</div>
            <h1 className="mt-6 max-w-2xl text-balance text-4xl font-bold leading-[1.1] tracking-[-.045em] sm:text-5xl xl:text-[62px]">Votre avenir professionnel <span className="text-primary">commence ici.</span></h1>
            <p className="mt-5 max-w-xl text-base leading-7 text-muted-foreground sm:text-lg">Trouvez des opportunités, développez vos compétences et valorisez votre parcours professionnel.</p>
            <form action="/emplois" className="mt-8 flex flex-col gap-2 rounded-xl border border-border bg-card p-2 shadow-xl shadow-primary/5 sm:flex-row">
              <label className="flex min-w-0 flex-1 items-center gap-2 px-3">
                <Search className="shrink-0 text-primary" size={20} />
                <span className="sr-only">Métier ou compétence</span>
                <input name="q" placeholder="Métier, compétence..." className="h-12 w-full min-w-0 bg-transparent text-sm outline-none placeholder:text-muted-foreground" />
              </label>
              <label className="flex min-w-0 items-center gap-2 border-t border-border px-3 sm:w-44 sm:border-l sm:border-t-0">
                <MapPin className="shrink-0 text-primary" size={19} />
                <span className="sr-only">Ville</span>
                <CitySelect name="city_id" cities={cities ?? []} className="h-12 w-full bg-transparent text-sm text-muted-foreground outline-none" />
              </label>
              <button className="flex h-12 items-center justify-center gap-2 rounded-lg bg-primary px-6 text-sm font-bold text-primary-foreground hover:opacity-90">Rechercher <ArrowRight size={16} /></button>
            </form>
            <p className="mt-5 text-sm text-muted-foreground">
              {user ? (
                <Link href="/espace" className="font-semibold text-primary hover:underline">Accéder à mon espace <ArrowRight className="inline" size={14} /></Link>
              ) : (
                <>
                  <Link href="/inscription" className="font-semibold text-primary hover:underline">Créer mon espace candidat <ArrowRight className="inline" size={14} /></Link>
                  <span className="mx-2 text-muted-foreground">·</span> Vous recrutez ? <Link href="/inscription" className="font-semibold text-primary hover:underline">Espace recruteur <ArrowRight className="inline" size={14} /></Link>
                </>
              )}
            </p>
          </div>
          <div className="relative mx-auto w-full max-w-xl self-end">
            <div className="relative h-[380px] overflow-hidden rounded-t-[2rem] bg-secondary sm:h-[480px] lg:h-[520px]">
              <Image src="/edl-hero.png" alt="Professionnelle dans un espace de travail moderne" fill priority className="object-cover object-center" sizes="(max-width: 1024px) 100vw, 50vw" />
              <div className="absolute inset-0 bg-gradient-to-t from-[#102747]/30 to-transparent" />
            </div>
            <div className="absolute bottom-8 left-4 rounded-xl border border-border bg-card p-4 shadow-xl sm:-left-8 sm:bottom-12">
              <div className="flex items-center gap-3">
                <span className="flex size-11 items-center justify-center rounded-lg bg-accent text-primary"><BadgeCheck size={22} /></span>
                <div><p className="text-sm font-bold">Un profil qui vous ressemble</p><p className="mt-1 text-xs text-muted-foreground">Valorisez vos talents</p></div>
              </div>
            </div>
            <div className="absolute right-4 top-8 rounded-xl bg-card px-4 py-3 shadow-lg"><p className="text-xs font-semibold text-primary">ENSEMBLE, ALLONS PLUS LOIN</p></div>
          </div>
        </div>
      </section>

      <section className="border-b border-border bg-card">
        <div className="container-site grid grid-cols-1 gap-6 py-8 sm:grid-cols-2 lg:grid-cols-4">
          {pillars.map(({ icon: Icon, title, text, href }) => (
            <Link key={title} href={href} className="group flex items-start gap-3">
              <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-secondary text-primary"><Icon size={21} /></span>
              <span><span className="block text-sm font-bold group-hover:text-primary">{title}</span><span className="mt-1 block text-sm leading-5 text-muted-foreground">{text}</span></span>
            </Link>
          ))}
        </div>
      </section>

      <section className="container-site py-16 sm:py-20">
        <div className="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
          <div>
            <p className="text-xs font-bold tracking-[.15em] text-primary">EMPLOIS</p>
            <h2 className="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Des opportunités pour avancer</h2>
            <p className="mt-3 text-base text-muted-foreground">Les dernières offres publiées par les entreprises.</p>
          </div>
          <Link href="/emplois" className="inline-flex items-center gap-2 text-sm font-bold text-primary hover:underline">Voir tous les emplois <ArrowRight size={17} /></Link>
        </div>
        {latest && latest.data.length > 0 ? (
          <div className="mt-8 grid grid-cols-1 gap-4 md:grid-cols-3">{latest.data.map((job) => <JobCard key={job.id} job={job} />)}</div>
        ) : (
          <div className="mt-8 rounded-xl border border-border bg-card p-10 text-center">
            <p className="font-semibold">Les premières offres arrivent bientôt.</p>
            <p className="mt-2 text-sm text-muted-foreground">Créez votre compte pour être prêt à postuler dès leur publication.</p>
          </div>
        )}
      </section>

      <section className="bg-card py-16 sm:py-20">
        <div className="container-site grid grid-cols-1 items-center gap-12 lg:grid-cols-2">
          <div>
            <p className="text-xs font-bold tracking-[.15em] text-primary">COMMENT ÇA MARCHE</p>
            <h2 className="mt-3 max-w-lg text-balance text-3xl font-bold tracking-tight sm:text-4xl">Un monde d’opportunités, à portée de main.</h2>
            <p className="mt-4 max-w-lg leading-7 text-muted-foreground">Que vous cherchiez votre prochaine opportunité ou le talent idéal, nous vous accompagnons à chaque étape.</p>
            <Link href={user ? '/espace' : '/inscription'} className="mt-7 inline-flex items-center gap-2 rounded-lg bg-primary px-5 py-3.5 text-sm font-bold text-primary-foreground">{user ? 'Accéder à mon espace' : 'Rejoindre la plateforme'} <ArrowRight size={16} /></Link>
          </div>
          <div className="flex flex-col gap-5">
            {steps.map(({ icon: Icon, title, text }) => (
              <div className="flex gap-4 rounded-xl border border-border p-5" key={title}>
                <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"><Icon size={21} /></span>
                <div><h3 className="font-bold">{title}</h3><p className="mt-1 text-sm leading-6 text-muted-foreground">{text}</p></div>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="container-site py-16 sm:py-20">
        <div className="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
          <div>
            <p className="text-xs font-bold tracking-[.15em] text-primary">FORMATIONS</p>
            <h2 className="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Continuez à apprendre</h2>
            <p className="mt-3 text-muted-foreground">De nouvelles compétences pour de nouvelles perspectives.</p>
          </div>
          <Link href="/formations" className="inline-flex items-center gap-2 text-sm font-bold text-primary">Découvrir les formations <ArrowRight size={17} /></Link>
        </div>
        {courses && courses.data.length > 0 ? (
          <div className="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
            {courses.data.map((course) => <CourseCard key={course.id} course={course} />)}
          </div>
        ) : (
        <div className="mt-8 grid grid-cols-1 gap-4 md:grid-cols-3">
          {PREVIEW_COURSES.map((course, i) => (
            <Link href="/formations" key={course.title} className="group overflow-hidden rounded-xl border border-border bg-card">
              <div className="flex h-32 items-end justify-between bg-secondary p-5 text-primary"><BookOpen size={34} strokeWidth={1.5} /><span className="font-mono text-sm">0{i + 1}</span></div>
              <div className="p-5">
                <p className="text-xs font-bold tracking-wider text-primary">{course.category}</p>
                <h3 className="mt-2 text-lg font-bold group-hover:text-primary">{course.title}</h3>
                <p className="mt-2 text-sm leading-6 text-muted-foreground">{course.detail}</p>
                <p className="mt-4 text-xs font-medium text-muted-foreground">Exemple · {course.duration}</p>
              </div>
            </Link>
          ))}
        </div>
        )}
      </section>

      <section className="container-site pb-16">
        <div className="flex flex-col items-start justify-between gap-6 rounded-2xl bg-inverse px-8 py-10 text-inverse-foreground sm:flex-row sm:items-center sm:px-12">
          <div>
            <p className="text-xs font-bold tracking-[.15em] text-inverse-foreground/70">VOTRE PROCHAINE ÉTAPE</p>
            <h2 className="mt-3 text-2xl font-bold sm:text-3xl">Construisons votre avenir ensemble.</h2>
            <p className="mt-2 text-sm leading-6 text-inverse-foreground/70">Talents, entreprises et professionnels : trouvez votre place.</p>
          </div>
          <Link href={user ? '/espace' : '/inscription'} className="inline-flex shrink-0 items-center gap-2 rounded-lg bg-primary px-5 py-3.5 text-sm font-bold text-primary-foreground">{user ? 'Mon espace' : 'Créer mon compte'} <ChevronRight size={17} /></Link>
        </div>
      </section>
    </>
  )
}
