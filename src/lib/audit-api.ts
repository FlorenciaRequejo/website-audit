// Declarar entorno WP inyectado
declare global {
  interface Window {
    aiAuditConfig?: {
      root: string;
      apiUrl: string;
      nonce: string;
      homeUrl: string;
      pluginUrl?: string;
      returnUrl?: string;
      reviewTitle?: string;
      reviewSubtitle?: string;
      isShortcode?: boolean;
      isShortcode?: boolean;
    };
  }
}

// Helper to get the base API url.
const API_BASE = window.aiAuditConfig?.apiUrl || import.meta.env.VITE_API_BASE_URL || '/api';

const fetchHeaders = () => {
    const headers: Record<string, string> = {
        "Content-Type": "application/json",
    };
    if (window.aiAuditConfig?.nonce) {
        headers["X-WP-Nonce"] = window.aiAuditConfig.nonce;
    }
    return headers;
};

export interface SubmitAuditResponse {
  status: "success" | "error";
  jobId?: string;
  error_code?: string;
  error_message?: string;
}

export interface AuditJob {
  id: string;
  url: string;
  status: "queued" | "running" | "complete" | "error";
  error_code: string | null;
  error_message: string | null;
  created_at: string;
  started_at: string | null;
  finished_at: string | null;
}

export interface AuditResults {
  id: string;
  job_id: string;
  pagespeed_score: number | null;
  h1_count: number | null;
  meta_title_exists: boolean | null;
  meta_description_exists: boolean | null;
  lean_html: string | null;
  ai_analysis: string | null;
  created_at: string;
}

export interface GetAuditResponse {
  status: "success" | "error";
  job?: AuditJob;
  results?: AuditResults | null;
  error_code?: string;
  error_message?: string;
}

export async function submitAudit(url: string, email: string, phone: string = "", jobTitle: string = ""): Promise<SubmitAuditResponse> {
  try {
    const response = await fetch(`${API_BASE}/submit`, {
      method: "POST",
      headers: fetchHeaders(),
      body: JSON.stringify({ url, email, phone, jobTitle }),
    });

    if (!response.ok) {
      let errorMsg = `HTTP ${response.status}`;
      try {
        const errorData = await response.json();
        if (errorData.error_message) errorMsg = errorData.error_message;
      } catch (e) { }

      return {
        status: "error",
        error_code: "UNKNOWN",
        error_message: errorMsg,
      };
    }

    return (await response.json()) as SubmitAuditResponse;
  } catch (error) {
    return {
      status: "error",
      error_code: "UNKNOWN",
      error_message: error instanceof Error ? error.message : "Unknown error",
    };
  }
}

export async function getAuditStatus(jobId: string): Promise<GetAuditResponse> {
  try {
    const response = await fetch(`${API_BASE}/status?jobId=${encodeURIComponent(jobId)}`, {
      method: "GET",
      headers: fetchHeaders(),
    });

    if (!response.ok) {
      let errorMsg = `HTTP ${response.status}`;
      try {
        const errorData = await response.json();
        if (errorData.error_message) errorMsg = errorData.error_message;
      } catch (e) { }

      return {
        status: "error",
        error_code: "UNKNOWN",
        error_message: errorMsg,
      };
    }

    const data = await response.json();

    // El backend PHP devuelve `result`, pero la interfaz espera `results`
    if (data.status === 'success' && data.result) {
      data.results = data.result;
      delete data.result;
    }

    return data as GetAuditResponse;
  } catch (error) {
    return {
      status: "error",
      error_code: "UNKNOWN",
      error_message: error instanceof Error ? error.message : "Unknown error",
    };
  }
}

export async function saveLeadAnswer(jobId: string, question: string, answer: string): Promise<boolean> {
  try {
    const res = await fetch(`${API_BASE}/lead`, {
      method: "POST",
      headers: fetchHeaders(),
      body: JSON.stringify({ jobId, question, answer })
    });
    return res.ok;
  } catch {
    return false;
  }
}

export interface Review {
    name: string;
    text: string;
    rating: number;
}

export async function fetchGoogleReviews(): Promise<Review[]> {
    if (!window.aiAuditConfig) return [];
    try {
        const res = await fetch(`${window.aiAuditConfig.apiUrl}/reviews`, {
            headers: {
                "X-WP-Nonce": window.aiAuditConfig.nonce,
            }
        });
        if (!res.ok) return [];
        const data = await res.json();
        return data.status === 'success' ? data.reviews : [];
    } catch {
        return [];
    }
}
