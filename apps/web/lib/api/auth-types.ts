import type { ApiResource } from './recruiter-types'

// Proposed Laravel responses; the backend and UI are not connected yet.
export type AccountStatus = 'active' | 'suspended' | 'deactivated'
export type AccountType = 'candidate' | 'recruiter' | 'trainer' | 'service_provider'
export type RoleKey = 'super_admin' | 'admin' | 'recruitment_manager' | 'recruiter' | 'candidate' | 'trainer' | 'service_provider'
export type OrganizationRole = 'recruitment_manager' | 'recruiter'
export type CompanyMembership = { company_id: string; company_name: string; role: OrganizationRole }
export type AuthUser = {
  id: string
  first_name: string
  last_name: string
  email: string
  phone: string | null
  status: AccountStatus
  email_verified_at: string | null
  roles: RoleKey[]
  permissions: string[]
  active_company_id: string | null
  memberships: CompanyMembership[]
  created_at: string
  updated_at: string
}
export type RegisterInput = { first_name: string; last_name: string; email: string; phone?: string | null; password: string; password_confirmation: string; account_type: AccountType; terms_accepted: true }
export type LoginInput = { email: string; password: string; remember?: boolean }
export type ProfileInput = Partial<Pick<AuthUser, 'first_name' | 'last_name' | 'phone'>>
export type ResetPasswordInput = { email: string; token: string; password: string; password_confirmation: string }
export type ChangePasswordInput = { current_password: string; password: string; password_confirmation: string }
export type SignedVerification = { id: string; hash: string; expires: number; signature: string }
export type AuthUserResponse = ApiResource<AuthUser>
export type MessageResponse = { data: { message: string } }
