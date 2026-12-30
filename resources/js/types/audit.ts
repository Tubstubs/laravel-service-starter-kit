/** One row of the Audit Trail, as AuditTrailService::row() sends it. */
export type AuditRow = {
    id: number;
    at: string | null;
    /** Null when the app made the change itself. */
    user: string | null;
    event: string;
    module: string | null;
    type: string;
    record: string;
    record_key: string;
    fields: string[];
    /** The viewer may not see what changed, only that it did. */
    is_private: boolean;
    reason: string | null;
};

export type AuditEntry = AuditRow & {
    changes: { label: string; old: string | null; new: string | null }[];
    has_old: boolean;
    has_new: boolean;
    ip_address: string | null;
};
