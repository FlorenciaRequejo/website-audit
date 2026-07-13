import { useEffect, useState } from "react";
import AdminLayout from "@/components/AdminLayout";
import { getAIPrompt, updateAIPrompt } from "@/lib/admin-api";
import { Zap, Save, Loader2 } from "lucide-react";

const CATEGORIES = [
    { id: 'seo', title: 'SEO Basics' },
    { id: 'ux', title: 'UX/UI Navigation' },
    { id: 'content', title: 'Content & Copy' },
    { id: 'conversion', title: 'Conversion & Trust' }
];

export default function AdminAI() {
    const [prompts, setPrompts] = useState<Record<string, string>>({ seo: '', ux: '', content: '', conversion: '' });
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [msg, setMsg] = useState("");

    useEffect(() => {
        const fetchPrompts = async () => {
            const dbPrompts = await getAIPrompt();
            setPrompts({
                seo: dbPrompts.seo || 'Analyze the HTML for SEO basics...',
                ux: dbPrompts.ux || 'Analyze the HTML for UX/UI...',
                content: dbPrompts.content || 'Analyze the HTML for Content...',
                conversion: dbPrompts.conversion || 'Analyze the HTML for Conversion...'
            });
            setLoading(false);
        };
        fetchPrompts();
    }, []);

    const handleSave = async () => {
        setSaving(true);
        setMsg("");
        const success = await updateAIPrompt(prompts);
        if (success) {
            setMsg("Prompts updated successfully!");
            setTimeout(() => setMsg(""), 3000);
        } else {
            setMsg("Failed to update prompts.");
        }
        setSaving(false);
    };

    return (
        <AdminLayout>
            <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                <div>
                    <h1 className="text-2xl font-bold font-display text-foreground flex items-center gap-2">
                        <Zap className="w-6 h-6 text-primary" /> Multi-dimensional AI Prompt
                    </h1>
                    <p className="text-muted-foreground mt-1">Configure the exact instructions the AI crawler follows for each scoring category.</p>
                </div>
                <div className="flex items-center gap-4">
                    <span className={`text-sm font-medium ${msg.includes('Failed') ? 'text-destructive' : 'text-success'}`}>{msg}</span>
                    <button onClick={handleSave} disabled={saving || loading} className="gradient-primary text-primary-foreground px-6 py-2 rounded-md font-semibold text-sm flex items-center gap-2 h-10 transition-all hover:brightness-110 active:scale-95">
                        {saving ? <Loader2 className="w-4 h-4 animate-spin" /> : <Save className="w-4 h-4" />} Save Prompts
                    </button>
                </div>
            </div>

            <div className="grid md:grid-cols-2 gap-6 w-full">
                {loading ? (
                    <div className="col-span-2 flex justify-center py-20"><Loader2 className="w-8 h-8 animate-spin text-primary" /></div>
                ) : CATEGORIES.map(cat => (
                    <div key={cat.id} className="bg-card border border-border rounded-xl shadow-sm overflow-hidden flex flex-col">
                        <div className="px-5 py-3 border-b border-border bg-muted/20 font-semibold text-foreground flex items-center justify-between">
                            <span>{cat.title}</span>
                            <span className="text-[10px] uppercase bg-primary/10 text-primary px-2 py-0.5 rounded-full tracking-wider font-bold">{cat.id}</span>
                        </div>
                        <div className="p-4 flex-1 flex flex-col">
                            <p className="text-xs text-muted-foreground mb-3 leading-relaxed">Instruct the AI on exactly what to look for and how to score this dimension (0-100). The output is strictly formatted as JSON internally.</p>
                            <textarea
                                value={prompts[cat.id]}
                                onChange={e => setPrompts(p => ({ ...p, [cat.id]: e.target.value }))}
                                className="w-full h-48 bg-background border border-input rounded-md px-4 py-3 text-sm focus:ring-1 focus:ring-primary font-mono leading-relaxed text-foreground resize-none"
                                placeholder="Analyze the structure focusing on..."
                                spellCheck={false}
                            />
                        </div>
                    </div>
                ))}
            </div>
        </AdminLayout>
    );
}
