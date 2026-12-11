export interface StudentUserSummary {
    id: number;
    login_id: string | null;
    phone: string;
    email: string | null;
    is_active: boolean;
    must_change_password: boolean;
}

export interface StudentEnrollmentRecord {
    id: number;
    academic_session_id: number;
    school_class_id: number;
    section_id: number | null;
    class_roll: number | null;
    status: string;
    enrollment_date: string | null;
    source_type: string;
    remarks?: string | null;
    academic_session?: { id: number; name: string; name_bn?: string | null } | null;
    school_class?: { id: number; name: string; name_bn?: string | null } | null;
    section?: { id: number; name: string; name_bn?: string | null } | null;
}

export interface StudentGuardianRecord {
    id: number;
    user_id: number | null;
    name: string;
    name_bn?: string | null;
    phone: string;
    email?: string | null;
    occupation?: string | null;
    nid_number?: string | null;
    address?: string | null;
    pivot?: {
        relationship: string;
        is_primary: boolean;
        is_verified: boolean;
        verified_at?: string | null;
    };
}

export interface StudentDocumentRecord {
    id: number;
    title: string;
    document_type?: string | null;
    mime_type?: string | null;
    file_size?: number;
    download_url?: string;
    uploaded_by?: { id: number; name: string; name_bn?: string | null } | null;
    created_at?: string | null;
}

export interface StudentStatusHistoryRecord {
    id: number;
    from_status: string | null;
    to_status: string;
    reason: string | null;
    transfer_date: string | null;
    destination_school: string | null;
    created_at: string;
    changed_by?: { id: number; name: string; name_bn?: string | null } | null;
}

export interface StudentRecord {
    id: number;
    user_id: number | null;
    student_id_code: string;
    admission_roll: string | null;
    form_number: string | null;
    name: string;
    name_bn: string | null;
    birth_registration_no: string | null;
    date_of_birth: string | null;
    gender: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    blood_group: string | null;
    admission_date: string | null;
    status: string;
    photo_url: string | null;

    father_name: string | null;
    father_name_bn: string | null;
    father_occupation: string | null;
    father_nid: string | null;
    father_phone: string | null;
    father_alt_phone: string | null;
    father_village: string | null;
    father_post_office: string | null;
    father_upazila: string | null;
    father_district: string | null;

    mother_name: string | null;
    mother_name_bn: string | null;
    mother_occupation: string | null;
    mother_nid: string | null;
    mother_phone: string | null;
    mother_alt_phone: string | null;
    mother_village: string | null;
    mother_post_office: string | null;
    mother_upazila: string | null;
    mother_district: string | null;

    previous_school: string | null;
    previous_result: string | null;
    tc_number_date: string | null;
    student_signature: string | null;
    guardian_signature: string | null;

    restricted_notes?: string | null;
    user?: StudentUserSummary | null;
    active_enrollment?: StudentEnrollmentRecord | null;
    enrollments?: StudentEnrollmentRecord[];
    guardians?: StudentGuardianRecord[];
    documents?: StudentDocumentRecord[];
    status_histories?: StudentStatusHistoryRecord[];
    created_at?: string;
}

export interface StudentAttendanceItem {
    id: number;
    attendance_date: string;
    status_code: string;
    remarks: string | null;
    status?: { id: number; code: string; name: string; name_bn?: string | null; counts_as_present: boolean } | null;
    academic_session?: { id: number; name: string; name_bn?: string | null } | null;
    school_class?: { id: number; name: string; name_bn?: string | null } | null;
    section?: { id: number; name: string; name_bn?: string | null } | null;
    corrections?: Array<{
        id: number;
        from_status_code: string;
        to_status_code: string;
        reason: string;
        created_at: string;
        corrected_by?: { id: number; name: string; name_bn?: string | null } | null;
    }>;
}

export interface StudentInvoiceRecord {
    id: number;
    invoice_number: string;
    issue_date: string;
    due_date: string | null;
    subtotal: string;
    discount_total: string;
    total_payable: string;
    amount_paid: string;
    balance_due: string;
    status: string;
    academic_session?: { id: number; name: string; name_bn?: string | null } | null;
    items?: Array<{
        id: number;
        description: string;
        base_amount: string;
        discount_amount: string;
        payable_amount: string;
        fee_type?: { id: number; name: string; name_bn?: string | null } | null;
        applied_scheme?: { id: number; name: string; name_bn?: string | null } | null;
    }>;
}

export interface StudentPaymentRecord {
    id: number;
    payment_reference: string;
    amount: string;
    paid_at: string;
    reference_no: string | null;
    remarks: string | null;
    status: string;
    payment_method?: { id: number; name: string; name_bn?: string | null } | null;
    receipt?: { id: number; receipt_number: string; issued_at: string; status: string } | null;
    received_by?: { id: number; name: string; name_bn?: string | null } | null;
    allocations?: Array<{
        id: number;
        allocated_amount: string;
        invoice?: { id: number; invoice_number: string } | null;
    }>;
}

export interface StudentExamResultRecord {
    id: number;
    exam_id: number;
    exam_roll: string | null;
    total_marks_obtained: string;
    total_full_marks: string;
    percentage: string;
    gpa: string;
    letter_grade: string;
    result_status: string;
    merit_position: number | null;
    section_merit_position: number | null;
    exam?: {
        id: number;
        name: string;
        name_bn?: string | null;
        status: string;
        academic_session?: { id: number; name: string; name_bn?: string | null } | null;
        school_class?: { id: number; name: string; name_bn?: string | null } | null;
        exam_type?: { id: number; name: string; name_bn?: string | null } | null;
    } | null;
    enrollment?: { section?: { id: number; name: string; name_bn?: string | null } | null } | null;
    subject_results?: Array<{
        id: number;
        is_optional: boolean;
        is_absent: boolean;
        marks_obtained: string;
        full_marks: string;
        letter_grade: string;
        grade_point: string;
        is_passed: boolean;
        subject?: { id: number; name: string; name_bn?: string | null; code?: string | null } | null;
    }>;
}

export interface StudentFullProfileResponse {
    student: StudentRecord;
    admission_application: {
        id: number;
        application_no: string;
        status: string;
        submitted_at: string | null;
        approved_at: string | null;
    } | null;
    enrollments: StudentEnrollmentRecord[];
    promotions: Array<{
        id: number;
        decision: string;
        is_manual_override: boolean;
        override_reason: string | null;
        batch?: {
            executed_at: string | null;
            source_session?: { name: string; name_bn?: string | null } | null;
            destination_session?: { name: string; name_bn?: string | null } | null;
            source_class?: { name: string; name_bn?: string | null } | null;
            destination_class?: { name: string; name_bn?: string | null } | null;
        } | null;
        from_enrollment?: { class_roll: number | null; school_class?: { name: string; name_bn?: string | null } | null } | null;
        to_enrollment?: { class_roll: number | null; school_class?: { name: string; name_bn?: string | null } | null } | null;
    }>;
    status_histories: StudentStatusHistoryRecord[];
    attendance: {
        summary: {
            student_id: number;
            total_days: number;
            counted_present: number;
            attendance_percentage: number;
            breakdown: Record<string, number>;
        };
        records: StudentAttendanceItem[];
    };
    finance: {
        summary: {
            total_billed: string;
            total_discount: string;
            total_paid: string;
            total_due: string;
        };
        fee_schemes: Array<{
            id: number;
            start_date: string;
            end_date: string | null;
            reason: string | null;
            status: string;
            fee_scheme?: { id: number; name: string; name_bn?: string | null; code: string } | null;
            academic_session?: { id: number; name: string; name_bn?: string | null } | null;
        }>;
        fee_assignments: Array<{
            id: number;
            period_key: string;
            description: string | null;
            base_amount: string;
            override_amount: string | null;
            due_date: string | null;
            status: string;
            fee_type?: { id: number; name: string; name_bn?: string | null } | null;
            academic_session?: { id: number; name: string; name_bn?: string | null } | null;
        }>;
        invoices: StudentInvoiceRecord[];
        payments: StudentPaymentRecord[];
    };
    results: StudentExamResultRecord[];
    homework: Array<{
        id: number;
        title: string;
        title_bn?: string | null;
        assigned_date: string;
        due_date: string;
        subject?: { name: string; name_bn?: string | null } | null;
        school_class?: { name: string; name_bn?: string | null } | null;
        teacher?: { name: string; name_bn?: string | null } | null;
        completions?: Array<{ status: string; teacher_feedback: string | null; reviewed_at: string | null }>;
    }>;
    library_issues: Array<{
        id: number;
        issue_date: string;
        due_date: string;
        return_date: string | null;
        fine_amount: string;
        status: string;
        remarks: string | null;
        book?: { id: number; title: string; title_bn?: string | null; author: string; isbn_or_code: string } | null;
    }>;
    certificates: Array<{
        id: number;
        certificate_number: string;
        issue_date: string;
        status: string;
        template?: { id: number; code: string; name: string; name_bn?: string | null } | null;
    }>;
    documents: StudentDocumentRecord[];
    audit_logs: Array<{
        id: number;
        event: string;
        title: string;
        title_bn: string;
        detail: string | null;
        detail_bn: string | null;
        actor_label: string;
        actor_label_bn: string;
        tone: 'neutral' | 'success' | 'warning' | 'danger' | 'info';
        reason: string | null;
        created_at: string;
    }>;
}
