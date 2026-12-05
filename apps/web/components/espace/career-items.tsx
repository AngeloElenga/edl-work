import { BadgeCheck, BriefcaseBusiness, GraduationCap } from 'lucide-react'
import { period } from '@/lib/profile'
import type { Education, Experience } from '@/lib/types/profile'
import { placeLabel } from '@/lib/geo'

export function ExperienceItem({ experience, children }: { experience: Experience; children?: React.ReactNode }) {
  const place = [experience.company_name, placeLabel({ commune: experience.commune, city: experience.city }) || experience.location].filter(Boolean).join(' · ')
  return (
    <div className="flex gap-4">
      <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"><BriefcaseBusiness size={19} /></span>
      <div className="min-w-0 flex-1">
        <h3 className="flex items-center gap-1.5 text-sm font-bold">{experience.position}{experience.verified && <BadgeCheck size={15} className="text-primary" aria-label="Vérifiée" />}</h3>
        <p className="mt-1 text-sm text-muted-foreground">{place}</p>
        <p className="mt-1 text-xs text-muted-foreground">{period(experience.start_date, experience.end_date, experience.is_current)}{experience.employment_type_label && ` · ${experience.employment_type_label}`}</p>
        {experience.description && <p className="mt-3 whitespace-pre-line text-sm leading-6 text-muted-foreground">{experience.description}</p>}
      </div>
      {children}
    </div>
  )
}

export function EducationItem({ education, children }: { education: Education; children?: React.ReactNode }) {
  return (
    <div className="flex gap-4">
      <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"><GraduationCap size={20} /></span>
      <div className="min-w-0 flex-1">
        <h3 className="flex items-center gap-1.5 text-sm font-bold">{education.diploma}{education.verified && <BadgeCheck size={15} className="text-primary" aria-label="Vérifié" />}</h3>
        <p className="mt-1 text-sm text-muted-foreground">{[education.institution, education.field_of_study].filter(Boolean).join(' · ')}</p>
        <p className="mt-1 text-xs text-muted-foreground">{period(education.start_date, education.end_date, education.is_current)}{education.level_label && ` · ${education.level_label}`}</p>
        {education.description && <p className="mt-3 whitespace-pre-line text-sm leading-6 text-muted-foreground">{education.description}</p>}
      </div>
      {children}
    </div>
  )
}
