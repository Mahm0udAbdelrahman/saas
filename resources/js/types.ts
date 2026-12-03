export type Role = 'owner' | 'teacher' | 'assistant'

export interface User {
  id: number
  name: string
  phone: string
  role: Role
  active: boolean
}

export interface Center {
  id: string
  name: string
}

export interface ScheduleSlot {
  day: 'sat' | 'sun' | 'mon' | 'tue' | 'wed' | 'thu' | 'fri'
  time: string
}

export interface Group {
  id: number
  name: string
  grade: string | null
  teacher_id: number | null
  teacher: { id: number; name: string } | null
  monthly_fee: string
  schedule: ScheduleSlot[] | null
  active: boolean
  students_count?: number
  students?: Student[]
}

export interface Student {
  id: number
  code: string
  name: string
  phone: string | null
  parent_phone: string
  grade: string | null
  notes: string | null
  active: boolean
  groups?: { id: number; name: string }[]
}

export interface Paginated<T> {
  data: T[]
  current_page: number
  last_page: number
  total: number
}

export const ROLE_LABELS: Record<Role, string> = {
  owner: 'صاحب السنتر',
  teacher: 'مدرس',
  assistant: 'مساعد',
}

export const DAY_LABELS: Record<ScheduleSlot['day'], string> = {
  sat: 'السبت', sun: 'الأحد', mon: 'الاثنين', tue: 'الثلاثاء', wed: 'الأربعاء', thu: 'الخميس', fri: 'الجمعة',
}
