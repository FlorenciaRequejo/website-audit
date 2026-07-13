import { useEffect, useState } from "react";
import { fetchAdminJobs, fetchAdminAnalytics, type AdminJob, type AdminAnalytics } from "@/lib/admin-api";
import AdminLayout from "@/components/AdminLayout";
import { CheckCircle, Clock, Loader2, XCircle, Users, Activity, Zap } from "lucide-react";

export default function AdminDashboard() {
    const [jobs, setJobs] = useState<AdminJob[]>([]);
    const [analytics, setAnalytics] = useState<AdminAnalytics | null>(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const init = async () => {
            try {
                const [jobsData, analyticsData] = await Promise.all([
                    fetchAdminJobs(),
                    fetchAdminAnalytics()
                ]);
                setJobs(jobsData);
                setAnalytics(analyticsData);
            } catch (err) {
                console.error(err);
            } finally {
                setLoading(false);
            }
        };
        init();
    }, []);

    return (
        <AdminLayout>
            <div className="mb-8">
                <h1 className="text-2xl font-bold font-display text-foreground">Overview</h1>
                <p className="text-muted-foreground mt-1">Manage audits and view system performance.</p>
            </div>

            {analytics && (
                <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <StatCard title="Total Users" value={analytics.overview.total_users} icon={Users} color="text-blue-500" bg="bg-blue-500/10" />
                    <StatCard title="Audits Processed" value={analytics.overview.total_audits} icon={Activity} color="text-green-500" bg="bg-green-500/10" />
                    <StatCard title="ChatGPT Tokens" value={analytics.overview.total_tokens.toLocaleString()} icon={Zap} color="text-purple-500" bg="bg-purple-500/10" />
                </div>
            )}

            {/* The table from before */}
            <div className="bg-card border border-border rounded-xl shadow-sm overflow-hidden">
                <div className="px-6 py-4 border-b border-border flex justify-between items-center bg-muted/30">
                    <h3 className="font-semibold text-foreground">Recent Audit Activity</h3>
                    <span className="bg-primary/10 text-primary px-3 py-1 rounded-full text-xs font-semibold">
                        {jobs.length} Total
                    </span>
                </div>
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-border">
                        <thead className="bg-muted/10">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Date</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">URL</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Score</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Lead Insights</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Status</th>
                                <th className="px-6 py-3 text-right text-xs font-semibold text-muted-foreground uppercase">Tokens</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border relative">
                            {loading ? (
                                <tr><td colSpan={6} className="py-8"><Loader2 className="w-5 h-5 animate-spin mx-auto text-primary" /></td></tr>
                            ) : jobs.length === 0 ? (
                                <tr><td colSpan={6} className="p-8 text-center text-muted-foreground">No jobs found in the database.</td></tr>
                            ) : (
                                jobs.map((job) => {
                                    let leadInfo = "No data";
                                    if (job.lead_data) {
                                        try {
                                            const parsed = JSON.parse(job.lead_data);
                                            leadInfo = Object.entries(parsed).map(([k, v]) => `• ${v}`).join("\n");
                                        } catch {
                                            leadInfo = job.lead_data;
                                        }
                                    }

                                    return (
                                        <tr key={job.id} className="hover:bg-muted/30 transition-colors">
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-foreground">
                                                {new Date(job.created_at).toLocaleString()}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <a href={`/audit/${job.id}?historic=1`} target="_blank" className="text-primary hover:underline" title={job.url}>
                                                    {job.url.length > 40 ? job.url.substring(0, 40) + "..." : job.url}
                                                </a>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-foreground">
                                                {job.pagespeed_score !== null ? (
                                                    <span className={`font-bold ${job.pagespeed_score >= 90 ? 'text-success' : job.pagespeed_score >= 50 ? 'text-warning' : 'text-destructive'}`}>
                                                        {job.pagespeed_score}
                                                    </span>
                                                ) : (
                                                    <span className="text-muted-foreground">-</span>
                                                )}
                                            </td>
                                            <td className="px-6 py-4 text-sm text-foreground max-w-[200px]">
                                                {job.lead_data ? (
                                                    <div className="text-xs bg-muted/50 p-2 rounded-lg whitespace-pre-wrap leading-relaxed shadow-inner border border-border/50 text-muted-foreground">
                                                        {leadInfo}
                                                    </div>
                                                ) : (
                                                    <span className="text-muted-foreground italic tracking-tight opacity-50 px-2 pl-3">No leads</span>
                                                )}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm">
                                                <StatusBadge status={job.status} />
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-right text-sm text-muted-foreground">
                                                {job.status === 'complete' ? (
                                                    <span className="flex items-center justify-end gap-1"><Zap className="w-3 h-3 text-yellow-500" /> API Used</span>
                                                ) : '-'}
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </AdminLayout>
    );
}

function StatCard({ title, value, icon: Icon, color, bg }: any) {
    return (
        <div className="bg-card border border-border rounded-xl p-6 shadow-sm flex items-center gap-4">
            <div className={`w-12 h-12 rounded-xl flex items-center justify-center ${bg} ${color}`}>
                <Icon className="w-6 h-6" />
            </div>
            <div>
                <p className="text-sm font-medium text-muted-foreground">{title}</p>
                <p className="text-2xl font-bold font-display text-foreground">{value}</p>
            </div>
        </div>
    );
}

function StatusBadge({ status }: { status: AdminJob["status"] }) {
    const config = {
        queued: { label: "Queued", icon: <Clock className="w-3 h-3" />, className: "bg-muted text-muted-foreground" },
        running: { label: "Running", icon: <Loader2 className="w-3 h-3 animate-spin" />, className: "bg-info/10 text-info" },
        complete: { label: "Complete", icon: <CheckCircle className="w-3 h-3" />, className: "bg-success/10 text-success" },
        error: { label: "Error", icon: <XCircle className="w-3 h-3" />, className: "bg-destructive/10 text-destructive" },
    }[status];

    return (
        <span className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold ${config.className}`}>
            {config.icon}
            {config.label}
        </span>
    );
}
