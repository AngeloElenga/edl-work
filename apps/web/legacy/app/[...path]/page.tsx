import { AuthPage } from '@/components/auth-page'
import { DiscoverPage, JobDetail, JobsPage, NotFoundPage } from '@/components/public-pages'
import { AdminRoute } from '@/components/admin-route'
import { CandidateRoute } from '@/components/candidate-route'
import { RecruiterRoute } from '@/components/recruiter-route'
import { OnboardingPreview } from '@/components/onboarding-preview'
import { AuthExtraPage } from '@/components/auth-extra-pages'
import { ApplicationPreview } from '@/components/application-preview'

type Props = { params: Promise<{ path: string[] }>; searchParams: Promise<{ q?: string; location?: string; status?: string }> }
export default async function RoutePage({ params, searchParams }: Props) { const { path } = await params; const search = await searchParams; const [root, child] = path;
  if (root === 'jobs') return child ? path[2] === 'apply' && path.length === 3 ? <ApplicationPreview slug={child}/> : path.length === 2 ? <JobDetail slug={child}/> : <NotFoundPage/> : <JobsPage q={search.q} location={search.location}/>;
  if (root === 'login' || root === 'register' || root === 'forgot-password') return <AuthPage type={root}/>;
  if (root === 'reset-password' || root === 'verify-email') return <AuthExtraPage type={root}/>;
  if (root === 'onboarding') return <OnboardingPreview/>;
  if (root === 'candidate') return <CandidateRoute path={path.slice(1)} status={search.status} />;
  if (root === 'recruiter') return <RecruiterRoute path={path.slice(1)} status={search.status} />;
  if (root === 'admin') return <AdminRoute path={path.slice(1)} q={search.q} status={search.status} />;
  if (root === 'skills' || root === 'services' || root === 'identity' || root === 'about' || root === 'pricing' || root === 'contact') return <DiscoverPage kind={root}/>;
  return <NotFoundPage/>;
}
