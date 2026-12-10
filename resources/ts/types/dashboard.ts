import type { AuditActivityItem } from '@/types/api';

export interface TeacherArrivalItem {
    id: number;
    name: string;
    name_bn?: string | null;
    phone: string;
    employee_code?: string | null;
    designation?: string | null;
    designation_bn?: string | null;
    scheduled_periods_today: number;
    status: 'unmarked' | 'absent' | 'leave' | 'present' | 'late' | string;
    check_in_time?: string | null;
    remarks?: string | null;
}

export interface ClassAttendanceSummary {
    id: number;
    name: string;
    name_bn?: string | null;
    code: string;
    capacity?: number | null;
    enrolled: number;
    marked: number;
    present: number;
    late: number;
    absent: number;
    leave: number;
    unmarked: number;
    attendance_rate: number | null;
}

export interface AbsentStudentItem {
    id: number;
    student_id: number;
    student_id_code: string;
    name: string;
    name_bn?: string | null;
    class_name?: string | null;
    class_name_bn?: string | null;
    section_name?: string | null;
    section_name_bn?: string | null;
    status_code: string;
    remarks?: string | null;
}

export interface RecentPaymentItem {
    id: number;
    payment_reference: string;
    amount: string;
    paid_at: string | null;
    student: {
        id: number;
        student_id_code: string;
        name: string;
        name_bn?: string | null;
    } | null;
    payment_method: {
        name: string;
        name_bn?: string | null;
    } | null;
    receipt: {
        id: number;
        receipt_number: string;
    } | null;
}

export interface DueInvoiceItem {
    id: number;
    invoice_number: string;
    balance_due: string;
    total_payable: string;
    due_date: string | null;
    status: string;
    is_overdue: boolean;
    student: {
        id: number;
        student_id_code: string;
        name: string;
        name_bn?: string | null;
    } | null;
}

export interface MonthlyCollectionPoint {
    month: string;
    total: string;
    count?: number;
}

export interface AdminMetrics {
    today_date: string;
    school_day: {
        day_of_week: number;
        name: string;
        name_bn?: string | null;
        is_working_day: boolean;
    };
    capabilities: {
        can_view_attendance: boolean;
        can_view_finance: boolean;
        can_view_admissions: boolean;
        can_view_students: boolean;
        can_view_audit: boolean;
    };
    current_session?: { id?: number; name: string; name_bn?: string | null } | null;
    active_students: number;
    pending_admissions: number;
    admissions_breakdown: {
        submitted: number;
        under_review: number;
        approved_this_month: number;
    };
    active_teachers: number;
    today_attendance: {
        present: number;
        total: number;
        active_students: number;
        present_only: number;
        late: number;
        absent: number;
        leave: number;
        unmarked: number;
        attendance_rate: number | null;
        coverage_rate: number;
    };
    recent_absentees: AbsentStudentItem[];
    teacher_attendance: {
        total: number;
        arrived: number;
        present: number;
        late: number;
        absent: number;
        leave: number;
        unmarked: number;
        not_arrived_count: number;
        not_arrived_list: TeacherArrivalItem[];
        arrived_list: TeacherArrivalItem[];
    };
    other_staff_attendance: {
        total: number;
        arrived: number;
    };
    class_breakdown: ClassAttendanceSummary[];
    month_fee_collected: string;
    total_outstanding_due: string;
    finance: {
        today_collected: string;
        today_payment_count: number;
        month_collected: string;
        month_payment_count: number;
        prev_month_collected: string;
        mom_change_pct: number | null;
        month_billed_total: string;
        month_discount_total: string;
        total_outstanding_due: string;
        open_invoice_count: number;
        overdue_due_amount: string;
        overdue_invoice_count: number;
        recent_payments: RecentPaymentItem[];
        top_due_invoices: DueInvoiceItem[];
    } | null;
    monthly_collection_series: MonthlyCollectionPoint[];
    published_notices: number;
    upcoming_events: Array<{
        id: number;
        title: string;
        title_bn?: string | null;
        event_type: string;
        start_date: string | null;
        end_date: string | null;
    }>;
    upcoming_exams: Array<{
        id: number;
        name: string;
        name_bn?: string | null;
        status: string;
        start_date: string | null;
        end_date: string | null;
        school_class: { id: number; name: string; name_bn?: string | null } | null;
    }>;
    operational_alerts: {
        marks_pending_verification: number;
        active_exams_count: number;
        issued_library_books: number;
        overdue_library_books: number;
        unread_contact_messages: number;
    };
    recent_activities: AuditActivityItem[];
}

export interface DashboardPayload {
    roles: string[];
    portals: { teacher: boolean; student: boolean; guardian: boolean };
    notices: Array<{
        id: number;
        title: string;
        title_bn?: string | null;
        category: string;
        published_at?: string | null;
    }>;
    admin_metrics: AdminMetrics | null;
}
