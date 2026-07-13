// src/lib/admin-api.ts

const API_BASE = window.aiAuditConfig?.pluginUrl ? `${window.aiAuditConfig.pluginUrl}api` : (import.meta.env.VITE_API_BASE_URL || '/api');

export async function checkAdminSession(): Promise<boolean> {
    try {
        const res = await fetch(`${API_BASE}/admin-auth.php`, {
            method: "GET",
        });
        if (!res.ok) return false;
        const data = await res.json();
        return data.logged_in === true;
    } catch {
        return false;
    }
}

export async function loginAdmin(username: string, password: string): Promise<boolean> {
    try {
        const res = await fetch(`${API_BASE}/admin-auth.php`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ username, password })
        });
        if (!res.ok) return false;
        const data = await res.json();
        return data.status === 'success';
    } catch {
        return false;
    }
}

export interface AdminJob {
    id: string;
    url: string;
    email: string | null;
    status: "queued" | "running" | "complete" | "error";
    error_message: string | null;
    created_at: string;
    lead_data?: string | null;
    pagespeed_score: number | null;
    h1_count: number | null;
    meta_title_exists: number | null;
    meta_description_exists: number | null;
    ai_analysis: string | null;
}

export async function fetchAdminJobs(): Promise<AdminJob[]> {
    try {
        const res = await fetch(`${API_BASE}/admin-jobs.php`, {
            method: "GET",
        });
        if (!res.ok) throw new Error("Not authorized");
        const data = await res.json();
        if (data.status === 'success') {
            return data.data;
        }
        return [];
    } catch {
        throw new Error("Failed to fetch jobs");
    }
}

export interface AdminAnalytics {
    overview: {
        total_users: number;
        total_audits: number;
        total_tokens: number;
    };
    daily_signups: { date: string; count: number }[];
    users: { email: string; total_audits: number; last_seen: string; phone: string; job_title: string; }[];
}

export async function fetchAdminAnalytics(): Promise<AdminAnalytics | null> {
    try {
        const res = await fetch(`${API_BASE}/admin-analytics.php`, { method: "GET" });
        if (!res.ok) return null;
        const data = await res.json();
        return data.status === 'success' ? data.data : null;
    } catch {
        return null;
    }
}

export async function getAIPrompt(): Promise<Record<string, string>> {
    try {
        const res = await fetch(`${API_BASE}/admin-prompts.php`, { method: "GET" });
        if (!res.ok) return {};
        const data = await res.json();
        return data.status === 'success' ? data.data : {};
    } catch {
        return {};
    }
}

export async function updateAIPrompt(prompts: Record<string, string>): Promise<boolean> {
    try {
        const res = await fetch(`${API_BASE}/admin-prompts.php`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ prompts })
        });
        if (!res.ok) return false;
        const data = await res.json();
        return data.status === 'success';
    } catch {
        return false;
    }
}

export async function fetchAdminSecrets(): Promise<Record<string, string>> {
    try {
        const res = await fetch(`${API_BASE}/admin-secrets.php`, { method: "GET" });
        if (!res.ok) return {};
        const data = await res.json();
        return data.status === 'success' ? data.data : {};
    } catch {
        return {};
    }
}

export async function updateAdminSecrets(secrets: Record<string, string>): Promise<boolean> {
    try {
        const res = await fetch(`${API_BASE}/admin-secrets.php`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(secrets)
        });
        if (!res.ok) return false;
        const data = await res.json();
        return data.status === 'success';
    } catch {
        return false;
    }
}

export interface AdminDbData {
    columns: string[];
    rows: any[];
}

export async function fetchAdminDb(table: string): Promise<AdminDbData | null> {
    try {
        const res = await fetch(`${API_BASE}/admin-db.php?table=${table}`, { method: "GET" });
        if (!res.ok) return null;
        const data = await res.json();
        return data.status === 'success' ? data.data : null;
    } catch {
        return null;
    }
}
