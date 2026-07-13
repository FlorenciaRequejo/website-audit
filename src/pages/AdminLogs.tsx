import { useEffect, useState } from "react";
import AdminLayout from "@/components/AdminLayout";
import { fetchAdminJobs, type AdminJob } from "@/lib/admin-api";
import { Terminal, AlertCircle, CheckCircle2, Loader2, RefreshCw } from "lucide-react";

export default function AdminLogs() {
    const [jobs, setJobs] = useState<AdminJob[]>([]);
    const [loading, setLoading] = useState(true);
    const [filter, setFilter] = useState<"all" | "error" | "complete">("all");

    const loadData = async () => {
        setLoading(true);
        const data = await fetchAdminJobs();
        setJobs(data);
        setLoading(false);
    };

    useEffect(() => { loadData(); }, []);

    const filtered = jobs.filter(j => filter === "all" || j.status === filter);
    const errors = jobs.filter(j => j.status === "error").length;
    const successes = jobs.filter(j => j.status === "complete").length;

    return (
        <AdminLayout>
            <div className="flex items-end justify-between mb-8">
                <div>
                    <h1 className="text-2xl font-bold font-display text-foreground flex items-center gap-2">
                        <Terminal className="w-6 h-6 text-primary" /> System Logs
                    </h1>
                    <p className="text-muted-foreground mt-1">Audit trail of background job executions.</p>
                </div>
                <button onClick={loadData} disabled={loading} className="p-2 bg-muted rounded-md hover:bg-muted/80 flex items-center gap-2 text-sm font-medium transition-colors">
                    <RefreshCw className={`w-4 h-4 ${loading ? 'animate-spin' : ''}`} /> Refresh
                </button>
            </div>

            <div className="flex flex-wrap gap-4 mb-6">
                <button onClick={() => setFilter('all')} className={`px-4 py-2 rounded-full text-sm font-semibold border transition-colors ${filter === 'all' ? 'bg-primary/10 border-primary text-primary' : 'bg-card border-border text-muted-foreground hover:bg-muted'}`}>All Logs ({jobs.length})</button>
                <button onClick={() => setFilter('complete')} className={`px-4 py-2 rounded-full text-sm font-semibold border transition-colors ${filter === 'complete' ? 'bg-success/10 border-success text-success' : 'bg-card border-border text-muted-foreground hover:bg-muted'}`}>Success ({successes})</button>
                <button onClick={() => setFilter('error')} className={`px-4 py-2 rounded-full text-sm font-semibold border transition-colors ${filter === 'error' ? 'bg-destructive/10 border-destructive text-destructive' : 'bg-card border-border text-muted-foreground hover:bg-muted'}`}>Errors ({errors})</button>
            </div>

            <div className="bg-card border border-border rounded-xl shadow-sm overflow-hidden min-h-[50vh]">
                {loading ? (
                    <div className="flex justify-center p-12"><Loader2 className="w-6 h-6 animate-spin text-primary" /></div>
                ) : filtered.length === 0 ? (
                    <div className="p-12 text-center text-muted-foreground">No logs found for this filter.</div>
                ) : (
                    <div className="divide-y divide-border">
                        {filtered.map(job => (
                            <div key={job.id} className="p-4 md:p-6 flex flex-col gap-2 hover:bg-muted/30 transition-colors">
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-3">
                                        {job.status === 'error' ? <AlertCircle className="w-5 h-5 text-destructive" /> : <CheckCircle2 className="w-5 h-5 text-success" />}
                                        <span className="font-mono text-sm font-bold opacity-75 hidden md:inline">{job.id.split('-')[0]}</span>
                                        <span className="text-sm text-muted-foreground">{new Date(job.created_at).toLocaleString()}</span>
                                    </div>
                                    <span className={`text-xs font-bold uppercase px-2 py-0.5 rounded-full ${job.status === 'error' ? 'bg-destructive/20 text-destructive' : 'bg-success/20 text-success'}`}>{job.status}</span>
                                </div>
                                <div className="pl-0 md:pl-8 flex flex-col gap-1 mt-2">
                                    <span className="text-sm text-foreground flex items-center gap-2">Target: <a href={job.url} target="_blank" className="text-primary hover:underline font-medium truncate max-w-[200px] md:max-w-md">{job.url}</a></span>
                                    <span className="text-xs text-muted-foreground mt-1 block">Requested by: {job.email || 'Anonymous'}</span>
                                    {job.error_message && (
                                        <div className="mt-3 bg-destructive/10 text-destructive text-xs font-mono p-3 rounded-md border border-destructive/20 break-words whitespace-pre-wrap">
                                            {job.error_message}
                                        </div>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </AdminLayout>
    );
}
