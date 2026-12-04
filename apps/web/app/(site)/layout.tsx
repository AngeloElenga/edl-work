import { Footer } from '@/components/layout/site-footer'
import { Header } from '@/components/layout/site-header'

export default function SiteLayout({ children }: { children: React.ReactNode }) {
  return (
    <>
      <Header />
      <main className="min-h-[60vh]">{children}</main>
      <Footer />
    </>
  )
}
