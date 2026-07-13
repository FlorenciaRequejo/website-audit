import { useEffect, useState } from "react";
import AdminLayout from "@/components/AdminLayout";
import { fetchAdminAnalytics, type AdminAnalytics } from "@/lib/admin-api";
import { Loader2 } from "lucide-react";
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer } from "recharts";

export default function AdminUsers() {
    const [analytics, setAnalytics] = useState<AdminAnalytics | null>(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const init = async () => {
            const data = await fetchAdminAnalytics();
            setAnalytics(data);
            setLoading(false);
        };
        init();
    }, []);

    return (
        <AdminLayout>
            <div className="mb-8">
                <h1 className="text-2xl font-bold font-display text-foreground">Users</h1>
                <p className="text-muted-foreground mt-1">Manage users and view signups over time.</p>
            </div>

            {loading ? (
                <div className="flex justify-center py-20">
                    <Loader2 className="w-8 h-8 animate-spin text-primary" />
                </div>
            ) : analytics ? (
                <>
                    <div className="bg-card border border-border rounded-xl shadow-sm mb-8 overflow-hidden">
                        <div className="px-6 py-5 border-b border-border flex justify-between items-center bg-muted/30">
                            <h3 className="font-semibold text-foreground">Signups</h3>
                            <span className="text-xs text-muted-foreground font-medium bg-background border border-border px-3 py-1.5 rounded-md">Last 7 days</span>
                        </div>
                        <div className="p-6 h-[300px] w-full">
                            {analytics.daily_signups.length > 0 ? (
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart data={analytics.daily_signups} margin={{ top: 10, right: 10, left: -20, bottom: 0 }}>
                                        <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#33333333" />
                                        <XAxis
                                            dataKey="date"
                                            axisLine={false}
                                            tickLine={false}
                                            tickFormatter={(val) => new Date(val).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}
                                            tick={{ fontSize: 12, fill: '#888888' }}
                                            dy={10}
                                        />
                                        <YAxis
                                            axisLine={false}
                                            tickLine={false}
                                            tick={{ fontSize: 12, fill: '#888888' }}
                                            allowDecimals={false}
                                        />
                                        <Tooltip
                                            cursor={{ fill: 'rgba(0,0,0,0.05)' }}
                                            contentStyle={{ borderRadius: '8px', border: '1px solid #eaeaea', boxShadow: '0 4px 12px rgba(0,0,0,0.1)' }}
                                        />
                                        <Bar dataKey="count" fill="#8b5cf6" radius={[4, 4, 0, 0]} maxBarSize={40} />
                                    </BarChart>
                                </ResponsiveContainer>
                            ) : (
                                <div className="w-full h-full flex items-center justify-center text-muted-foreground">No data available for the last 7 days.</div>
                            )}
                        </div>
                    </div>

                    <div className="bg-card border border-border rounded-xl shadow-sm overflow-hidden">
                        <div className="px-6 py-5 border-b border-border flex justify-between items-center bg-muted/30">
                            <div>
                                <h3 className="font-semibold text-foreground">Users List</h3>
                                <p className="text-xs text-muted-foreground mt-1">View and manage individual users.</p>
                            </div>
                            <span className="bg-primary/10 text-primary px-3 py-1 rounded-full text-xs font-semibold">
                                {analytics.users.length} Unique Emails
                            </span>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-border">
                                <thead className="bg-muted/10">
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Email</th>
                                        <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Phone</th>
                                        <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Job Title</th>
                                        <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Total Audits</th>
                                        <th className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase">Last Seen</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {analytics.users.map((u) => (
                                        <tr key={u.email} className="hover:bg-muted/30 transition-colors">
                                            <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-foreground flex items-center gap-3">
                                                <div className="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold">
                                                    {u.email[0].toUpperCase()}
                                                </div>
                                                {u.email}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-foreground">
                                                {u.phone}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-foreground">
                                                {u.job_title}
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-foreground">
                                                <span className="inline-flex items-center justify-center bg-muted font-bold px-2 py-1 rounded text-xs border border-border">
                                                    {u.total_audits}
                                                </span>
                                            </td>
                                            <td className="px-6 py-4 whitespace-nowrap text-sm text-muted-foreground">
                                                {new Date(u.last_seen).toLocaleString()}
                                            </td>
                                        </tr>
                                    ))}
                                    {analytics.users.length === 0 && (
                                        <tr><td colSpan={3} className="p-8 text-center text-muted-foreground">No emails collected yet.</td></tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </>
            ) : (
                <div className="text-center py-20 text-destructive">Failed to load analytics data.</div>
            )}
        </AdminLayout>
    );
}
