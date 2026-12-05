import type { Metadata, Viewport } from 'next'
import { GeistMono } from 'geist/font/mono'
import { GeistSans } from 'geist/font/sans'
import { SessionProvider } from '@/components/providers/session-provider'
import { ThemeScript } from '@/components/theme/theme-script'
import { Toaster } from '@/components/ui/toaster'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import './globals.css'

export const metadata: Metadata = {
  title: { default: 'EDL Work | Connecter les compétences aux opportunités', template: '%s | EDL Work' },
  description: 'Emploi, formation et services professionnels en République démocratique du Congo.',
}

export const viewport: Viewport = {
  themeColor: [
    { media: '(prefers-color-scheme: light)', color: '#f5f8fc' },
    { media: '(prefers-color-scheme: dark)', color: '#0b1424' },
  ],
}

export default async function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  const [user, features] = await Promise.all([getCurrentUser(), getFeatures()])

  return (
    <html lang="fr" className="bg-background" data-scroll-behavior="smooth" suppressHydrationWarning>
      <head><ThemeScript /></head>
      <body className={`${GeistSans.variable} ${GeistMono.variable} font-sans antialiased`}>
        <SessionProvider user={user} features={features}>
          {children}
          <Toaster />
        </SessionProvider>
      </body>
    </html>
  )
}
