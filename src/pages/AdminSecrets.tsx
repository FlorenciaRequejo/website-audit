import { useEffect, useState } from "react";
import AdminLayout from "@/components/AdminLayout";
import { fetchAdminSecrets, updateAdminSecrets } from "@/lib/admin-api";
import { Key, Save, Loader2 } from "lucide-react";

export default function AdminSecrets() {
    const [secrets, setSecrets] = useState({ OPENAI_API_KEY: "", GOOGLE_PAGESPEED_API_KEY: "" });
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [msg, setMsg] = useState("");

    useEffect(() => {
        const init = async () => {
            const data = await fetchAdminSecrets();
            setSecrets({
                OPENAI_API_KEY: data.OPENAI_API_KEY || "",
                GOOGLE_PAGESPEED_API_KEY: data.GOOGLE_PAGESPEED_API_KEY || ""
            });
            setLoading(false);
        };
        init();
    }, []);

    const handleSave = async () => {
        setSaving(true);
        setMsg("");
        const ok = await updateAdminSecrets(secrets);
        if (ok) {
            setMsg("Tokens updated successfully!");
            setTimeout(() => setMsg(""), 3000);
        } else {
            setMsg("Error saving tokens.");
        }
        setSaving(false);
    };

    return (
        <AdminLayout>
            <div className="mb-8">
                <h1 className="text-2xl font-bold font-display text-foreground flex items-center gap-2">
                    <Key className="w-6 h-6 text-primary" /> API Secrets
                </h1>
                <p className="text-muted-foreground mt-1">Manage global configuration keys securely.</p>
            </div>

            <div className="bg-card border border-border rounded-xl shadow-sm overflow-hidden max-w-3xl p-6">
                {loading ? (
                    <div className="flex justify-center p-8"><Loader2 className="w-6 h-6 animate-spin" /></div>
                ) : (
                    <div className="space-y-6">
                        <div>
                            <label className="block text-sm font-medium mb-2">OpenAI API Key <span className="text-xs font-normal text-muted-foreground ml-2">(Used for UX Analysis)</span></label>
                            <input
                                type="password"
                                value={secrets.OPENAI_API_KEY}
                                onChange={e => setSecrets(s => ({ ...s, OPENAI_API_KEY: e.target.value }))}
                                className="w-full bg-background border border-input rounded-md px-4 py-2 text-sm focus:ring-1 focus:ring-primary font-mono"
                                placeholder="sk-..."
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium mb-2">Google PageSpeed API Key <span className="text-xs font-normal text-muted-foreground ml-2">(Used for Performance Score)</span></label>
                            <input
                                type="password"
                                value={secrets.GOOGLE_PAGESPEED_API_KEY}
                                onChange={e => setSecrets(s => ({ ...s, GOOGLE_PAGESPEED_API_KEY: e.target.value }))}
                                className="w-full bg-background border border-input rounded-md px-4 py-2 text-sm focus:ring-1 focus:ring-primary font-mono"
                                placeholder="AIzaSy..."
                            />
                        </div>
                        <div className="flex items-center justify-between pt-4">
                            <span className="text-sm font-medium text-success">{msg}</span>
                            <button onClick={handleSave} disabled={saving} className="gradient-primary text-primary-foreground px-6 py-2 rounded-md font-semibold text-sm flex items-center gap-2 transition-all hover:brightness-110 active:scale-95">
                                {saving ? <Loader2 className="w-4 h-4 animate-spin" /> : <Save className="w-4 h-4" />} Save Secrets
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </AdminLayout>
    );
}
