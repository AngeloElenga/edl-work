import { Download, ExternalLink } from 'lucide-react'
import { linkButton } from '@/components/espace/ui'
import { videoEmbedUrl } from '@/lib/trainings'
import type { Lesson } from '@/lib/types/trainings'

/** Contenu d'une leçon (hors quiz) : texte, vidéo intégrée, document, ressource externe. */
export function LessonContent({ lesson, fileBase = '/bff' }: { lesson: Lesson; fileBase?: string }) {
  const embed = videoEmbedUrl(lesson.video_url)

  return (
    <div className="space-y-6">
      {lesson.type === 'video' && lesson.video_url && (
        embed ? (
          <div className="aspect-video overflow-hidden rounded-xl bg-black">
            <iframe
              src={embed}
              title={lesson.title}
              className="size-full"
              allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
              allowFullScreen
              referrerPolicy="strict-origin-when-cross-origin"
              loading="lazy"
            />
          </div>
        ) : (
          <a href={lesson.video_url} target="_blank" rel="noopener noreferrer" className={linkButton}><ExternalLink size={16} />Regarder la vidéo</a>
        )
      )}

      {lesson.content && <div className="whitespace-pre-line text-[15px] leading-8">{lesson.content}</div>}

      {lesson.type === 'link' && lesson.external_url && (
        <a href={lesson.external_url} target="_blank" rel="noopener noreferrer" className={linkButton}><ExternalLink size={16} />Ouvrir la ressource</a>
      )}

      {lesson.file?.url && (
        <a href={`${fileBase}${lesson.file.url}`} className={linkButton}><Download size={16} />Télécharger « {lesson.file.name} »</a>
      )}

      {lesson.type === 'video' && <p className="text-xs text-muted-foreground">Vidéo hébergée par un service externe : elle consomme des données mobiles.</p>}
    </div>
  )
}
