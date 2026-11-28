export type Role = 'professional' | 'technical' | 'jury'
export const roleLabels: Record<Role, string> = {
    professional: 'Asesor profesional',
    technical: 'Asesor técnico',
    jury: 'Terna examinadora',
}
export interface Teacher { id: number; name: string; email?: string }
export interface User extends Teacher { role: 'admin' | 'teacher' }
export interface Header {
    student: string
    account: string
    career: string
    topic: string
    city: string
    defense_date: string | null
    professional_id: number | null
    technical_id: number | null
    jury_id: number | null
}
export interface RecordDetails extends Header {
    id: number
    professional: Teacher
    technical: Teacher
    jury: Teacher | null
}
export interface Session {
    id: number
    role: Role
    held_on: string
    starts_at: string
    ends_at: string
    review: string
    observations: string | null
}
export interface Evaluation {
    revision: number
    scores: (number | null)[]
    subtotal: number
    finalized_at: string | null
}
export interface Criterion { label: string; min: number; max: number; cell: string }
export interface Rubric { code: string; criteria: Criterion[] }
export const displayDate = (date: string | null) => date ? date.slice(0, 10).split('-').reverse().join('/') : 'Por programar'
