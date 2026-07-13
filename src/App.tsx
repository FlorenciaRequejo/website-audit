import { Toaster } from "@/components/ui/toaster";
import { Toaster as Sonner } from "@/components/ui/sonner";
import { TooltipProvider } from "@/components/ui/tooltip";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { BrowserRouter, MemoryRouter, Routes, Route } from "react-router-dom";
import Index from "./pages/Index";
import AuditResult from "./pages/AuditResult";
import AdminLogin from "./pages/AdminLogin";
import AdminDashboard from "./pages/AdminDashboard";
import AdminAI from "./pages/AdminAI";
import AdminUsers from "./pages/AdminUsers";
import AdminDatabase from "./pages/AdminDatabase";
import AdminSecrets from "./pages/AdminSecrets";
import AdminLogs from "./pages/AdminLogs";
import NotFound from "./pages/NotFound";

const queryClient = new QueryClient();

const App = () => (
  <QueryClientProvider client={queryClient}>
    <TooltipProvider>
      <Toaster />
      <Sonner />
      {window.aiAuditConfig?.isShortcode ? (
        <MemoryRouter initialEntries={["/"]}>
          <Routes>
            <Route path="*" element={<Index />} />
          </Routes>
        </MemoryRouter>
      ) : (
        <BrowserRouter>
          <Routes>
          <Route path="/" element={<Index />} />
          <Route path="/audit/:jobId" element={<AuditResult />} />
          <Route path="/admin/login" element={<AdminLogin />} />
          <Route path="/admin/dashboard" element={<AdminDashboard />} />
          <Route path="/admin/ai" element={<AdminAI />} />
          <Route path="/admin/users" element={<AdminUsers />} />
          <Route path="/admin/database" element={<AdminDatabase />} />
          <Route path="/admin/secrets" element={<AdminSecrets />} />
          <Route path="/admin/logs" element={<AdminLogs />} />
          <Route path="/admin" element={<AdminDashboard />} />
          <Route path="*" element={<NotFound />} />
          </Routes>
        </BrowserRouter>
      )}
    </TooltipProvider>
  </QueryClientProvider>
);

export default App;
