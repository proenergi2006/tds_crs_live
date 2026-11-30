export type ActivityLogName = 'transition' | 'change' | 'auth' | 'access'

export interface ActivityLogUserRef {
  id: number
  name: string
}

export interface ActivityLogSubject {
  type: string
  type_label: string
  id: number | null
  label: string | null
}

export interface ActivityLogItem {
  id: number
  created_at: string
  log_name: ActivityLogName
  event: string
  description: string
  subject: ActivityLogSubject | null
  causer: ActivityLogUserRef | null
  role: { id: number; name: string } | null
  impersonator: ActivityLogUserRef | null
  from_state: string | null
  to_state: string | null
  ip_address: string | null
  user_agent: string | null
}

export interface ActivityLogDetail extends ActivityLogItem {
  properties: Record<string, unknown>
  batch_uuid: string | null
}

export interface ActivityLogFilterOptions {
  log_names: { value: 'change' | 'auth'; label: string }[]
  events: { value: string; label: string; log_name: ActivityLogName }[]
  subject_types: { value: string; label: string }[]
  causers: ActivityLogUserRef[]
}
