import { apiRequest, initializeCsrf } from './client'
import type { AuthUserResponse, ChangePasswordInput, LoginInput, MessageResponse, ProfileInput, RegisterInput, ResetPasswordInput, SignedVerification } from './auth-types'

// Proposed endpoints only; callers must initialize CSRF before the first mutation.
const send = <T>(path: string, body: object, method = 'POST') => apiRequest<T>(path, { method, body: JSON.stringify(body) })
export const authApi = {
  csrf: initializeCsrf,
  register: (body: RegisterInput) => send<AuthUserResponse>('/auth/register', body),
  login: (body: LoginInput) => send<AuthUserResponse>('/auth/login', body),
  logout: () => send<void>('/auth/logout', {}),
  me: () => apiRequest<AuthUserResponse>('/auth/me'),
  updateProfile: (body: ProfileInput) => send<AuthUserResponse>('/auth/me', body, 'PATCH'),
  selectCompany: (companyId: string) => send<AuthUserResponse>('/auth/active-company', { company_id: companyId }, 'PATCH'),
  forgotPassword: (email: string) => send<MessageResponse>('/auth/forgot-password', { email }),
  resetPassword: (body: ResetPasswordInput) => send<MessageResponse>('/auth/reset-password', body),
  changePassword: (body: ChangePasswordInput) => send<void>('/auth/password', body, 'PATCH'),
  resendVerification: () => send<MessageResponse>('/auth/email/verification-notification', {}),
  verifyEmail: ({ id, hash, expires, signature }: SignedVerification) => {
    const query = new URLSearchParams({ expires: String(expires), signature })
    return apiRequest<AuthUserResponse>(`/auth/email/verify/${encodeURIComponent(id)}/${encodeURIComponent(hash)}?${query}`)
  },
  logoutOtherSessions: (currentPassword: string) => send<void>('/auth/sessions/others', { current_password: currentPassword }, 'DELETE'),
}
