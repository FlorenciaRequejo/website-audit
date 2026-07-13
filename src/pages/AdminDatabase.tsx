import { useEffect, useState } from "react";
import AdminLayout from "@/components/AdminLayout";
import { fetchAdminDb, type AdminDbData } from "@/lib/admin-api";
import { Database, Loader2 } from "lucide-react";

const TABLES = ['audit_jobs', 'audit_results', 'prompts'];

export default function AdminDatabase() {
    const [activeTable, setActiveTable] = useState(TABLES[0]);
    const [data, setData] = useState<AdminDbData | null>(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const init = async () => {
            setLoading(true);
            const dbData = await fetchAdminDb(activeTable);
            setData(dbData);
            setLoading(false);
        };
        init();
    }, [activeTable]);

    return (
        <AdminLayout>
            <div className="mb-8">
                <h1 className="text-2xl font-bold font-display text-foreground flex items-center gap-2">
                    <Database className="w-6 h-6 text-primary" /> Database Explorer
                </h1>
                <p className="text-muted-foreground mt-1">Direct read-only access to all application tables.</p>
            </div>

            <div className="bg-card border border-border rounded-xl shadow-sm flex flex-col h-[75vh] w-full overflow-hidden max-w-full border-box relative">
                {/* Tabs */}
                <div className="flex px-4 border-b border-border bg-muted/10 overflow-x-auto">
                    {TABLES.map(table => (
                        <button
                            key={table}
                            onClick={() => setActiveTable(table)}
                            className={`px-4 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap ${activeTable === table
                                ? "border-primary text-foreground"
                                : "border-transparent text-muted-foreground hover:text-foreground"
                                }`}
                        >
                            {table}
                        </button>
                    ))}
                </div>

                {/* Content */}
                <div className="p-0 flex-1 overflow-auto min-w-0 bg-background/50 relative">
                    {loading ? (
                        <div className="absolute inset-0 flex items-center justify-center bg-background/50 backdrop-blur-[1px] z-10">
                            <Loader2 className="w-8 h-8 animate-spin text-primary" />
                        </div>
                    ) : null}

                    {data && data.columns.length > 0 ? (
                        <table className="min-w-full divide-y divide-border">
                            <thead className="bg-muted/30 sticky top-0 z-10 backdrop-blur-sm">
                                <tr>
                                    {data.columns.map((col: string) => (
                                        <th key={col} className="px-6 py-3 text-left text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                                            {col}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {data.rows.length === 0 ? (
                                    <tr>
                                        <td colSpan={data.columns.length} className="px-6 py-8 text-center text-muted-foreground text-sm">
                                            Table is empty.
                                        </td>
                                    </tr>
                                ) : (
                                    data.rows.map((row: any, i: number) => (
                                        <tr key={i} className="hover:bg-muted/30 transition-colors">
                                            {data.columns.map((col: string) => {
                                                const cellData = row[col];
                                                let displayData = String(cellData ?? 'NULL');
                                                if (displayData.length > 50) displayData = displayData.substring(0, 50) + '...';
                                                if (cellData === null) displayData = 'NULL';

                                                return (
                                                    <td key={col} className={`px-6 py-4 whitespace-nowrap text-sm ${cellData === null ? 'text-muted-foreground italic' : 'text-foreground'}`}>
                                                        {displayData}
                                                    </td>
                                                );
                                            })}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    ) : (
                        <div className="p-8 text-center text-muted-foreground">No columns found.</div>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
