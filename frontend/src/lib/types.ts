export type Role = "super_admin" | "owner" | "admin" | "cashier" | "teacher";

export type Tenant = {
  id: number;
  name: string;
  slug: string;
  email?: string | null;
  phone?: string | null;
  city?: string | null;
  address?: string | null;
  brand_color: string;
  status: "active" | "suspended";
  onboarding_fee: string;
  onboarding_paid_at?: string | null;
  onboarding_method?: string | null;
  onboarding_reference?: string | null;
  students_count?: number;
  owner?: User | null;
  created_at?: string;
};

export type User = {
  id: number;
  name: string;
  email: string;
  phone?: string | null;
  role: Role;
  status: string;
  payout_basis?: "percentage" | "fixed" | null;
  payout_rate?: string | null;
  tenant?: Tenant | null;
  classes_count?: number;
  classes?: ClassBatch[];
};

export type Student = {
  id: number;
  admission_number: string;
  full_name: string;
  phone?: string | null;
  parent_name: string;
  parent_phone: string;
  grade: string;
  school?: string | null;
  address?: string | null;
  status: string;
  notes?: string | null;
  portal_url: string;
  enrollments?: Enrollment[];
};

export type ClassBatch = {
  id: number;
  name: string;
  subject: string;
  grade: string;
  format?: "hall" | "group";
  fee_amount: string;
  fee_cadence: "monthly" | "per_session";
  teacher_percent?: string;
  institute_percent?: string;
  schedule_days: string[];
  start_time: string;
  end_time?: string | null;
  location?: string | null;
  status: string;
  teacher?: User | null;
  enrollments?: Enrollment[];
  enrollments_count?: number;
};

export type Enrollment = {
  id: number;
  status: string;
  qr_token: string;
  discount_type: string;
  discount_value: string;
  enrolled_on?: string;
  expected_fee?: string | null;
  student?: Student;
  class?: {
    id: number;
    name: string;
    subject: string;
    grade: string;
    fee_amount: string;
    fee_cadence: string;
    schedule_days: string[];
    start_time: string;
    end_time?: string | null;
    location?: string | null;
  };
};

export type FeePayment = {
  id: number;
  fee_kind: string;
  amount: string;
  method: string;
  reference?: string | null;
  notes?: string | null;
  paid_on: string;
  student?: Student;
  class?: ClassBatch | null;
  commission?: { commission_amount: string; percent: string } | null;
  share?: {
    teacher_percent: string;
    teacher_amount: string;
    institute_percent: string;
    institute_amount: string;
    platform_percent: string;
    platform_amount: string;
    institute_net: string;
  } | null;
};

export type Page<T> = {
  data: T[];
  meta?: {
    current_page: number;
    last_page: number;
    total: number;
  };
};

export type Dashboard = {
  role: Role;
  institute: Tenant;
  students: number;
  classes: number;
  today_attendance: number;
  income_today: string;
  income_month: string;
  arrears: string;
  attendance_rate: number;
  teacher_share_month?: string | null;
  institute_net_month?: string | null;
  commission_month?: string | null;
  today_classes: ClassBatch[];
  recent_payments: FeePayment[];
};

export type ArrearsRow = {
  student_id: number;
  student_name: string;
  admission_number: string;
  parent_phone: string;
  class_id: number;
  class_name: string;
  expected: string;
  paid: string;
  balance: string;
};

export type Report = {
  label: string;
  attendance_rate: number;
  income: string;
  expected: string;
  arrears: string;
  students: number;
  new_students: number;
  teacher_share?: string | null;
  institute_net?: string | null;
  commission?: string | null;
  income_by_method: { method: string; amount: string }[];
  arrears_list: ArrearsRow[];
  classes: {
    id: number;
    name: string;
    grade?: string;
    format?: string | null;
    teacher?: string | null;
    teacher_percent?: string;
    institute_percent?: string;
    students: number;
    attendance_rate: number;
    collected: string;
    teacher_amount?: string;
    institute_net?: string;
    platform_amount?: string;
  }[];
};
