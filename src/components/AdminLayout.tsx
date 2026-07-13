import { useEffect, useState } from "react";
import { useNavigate, useLocation, Link } from "react-router-dom";
import { checkAdminSession } from "@/lib/admin-api";
import {
    LayoutDashboard, Users, Mail, Database, HardDrive,
    Key, Zap, Terminal, BarChart2, LogOut, Loader2
} from "lucide-react";

export default function AdminLayout({ children }: { children: React.ReactNode }) {
    const [loading, setLoading] = useState(true);
    const navigate = useNavigate();
    const location = useLocation();

    useEffect(() => {
        const init = async () => {
            const loggedIn = await checkAdminSession();
            if (!loggedIn) {
                navigate("/admin/login");
                return;
            }
            setLoading(false);
        };
        init();
    }, [navigate]);

    if (loading) {
        return (
            <div className="min-h-screen bg-background flex flex-col gap-4 items-center justify-center">
                <Loader2 className="w-8 h-8 text-primary animate-spin" />
                <p className="text-muted-foreground animate-pulse">Loading secure area...</p>
            </div>
        );
    }

    const handleLogout = () => {
        document.cookie = "PHPSESSID=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
        window.location.href = "/";
    };

    const navItems = [
        { name: "Overview", icon: LayoutDashboard, path: "/admin/dashboard", pro: false },
        { name: "AI Prompt", icon: Zap, path: "/admin/ai", pro: false },
        { name: "Users Stats", icon: Users, path: "/admin/users", pro: false },
        { name: "Database", icon: Database, path: "/admin/database", pro: false },
        { name: "Error Logs", icon: Terminal, path: "/admin/logs", pro: false },
        { name: "API Secrets", icon: Key, path: "/admin/secrets", pro: false },
    ];

    return (
        <div className="min-h-screen bg-background flex">
            {/* Sidebar */}
            <aside className="w-64 border-r border-border bg-card flex flex-col fixed h-full z-10 transition-transform hidden md:flex">
                <div className="p-6">
                    <Link to="/" className="flex items-center gap-2">
                        <Zap className="w-6 h-6 text-primary" />
                        <span className="font-display font-bold text-lg">Audit Engine</span>
                    </Link>
                </div>

                <nav className="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
                    {navItems.map((item) => {
                        const isActive = location.pathname === item.path;
                        const isClickable = item.path !== "#";
                        return (
                            <Link
                                key={item.name}
                                to={isClickable ? item.path : "#"}
                                className={`flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition-colors ${isActive
                                    ? "bg-primary/10 text-primary"
                                    : isClickable ? "text-muted-foreground hover:bg-muted hover:text-foreground" : "text-muted-foreground/50 cursor-not-allowed"
                                    }`}
                            >
                                <div className="flex items-center gap-3">
                                    <item.icon className={`w-5 h-5 ${isActive ? "text-primary" : "text-muted-foreground"}`} />
                                    {item.name}
                                </div>
                                {item.pro && (
                                    <span className="bg-primary/20 text-primary text-[10px] uppercase font-bold px-1.5 py-0.5 rounded">
                                        Pro
                                    </span>
                                )}
                            </Link>
                        );
                    })}
                </nav>

                <div className="p-4 border-t border-border mt-auto">
                    <button
                        onClick={handleLogout}
                        className="flex items-center w-full gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-muted-foreground hover:bg-destructive/10 hover:text-destructive transition-colors"
                    >
                        <LogOut className="w-5 h-5" />
                        Sign out
                    </button>
                </div>
            </aside>

            {/* Main content */}
            <main className="flex-1 md:ml-64 p-4 md:p-8 animate-slide-up bg-background/50">
                {children}
            </main>
        </div>
    );
}
