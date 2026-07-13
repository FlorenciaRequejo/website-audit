import { useState, useEffect, useRef } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import { submitAudit } from "@/lib/audit-api";
import { Globe, ArrowRight, Zap, Shield, BarChart3, Sparkles } from "lucide-react";

const Index = () => {
  const [searchParams] = useSearchParams();
  const urlParam = searchParams.get("url") || "";
  const emailParam = searchParams.get("email") || "";
  const phoneParam = searchParams.get("phone") || "";
  const jobTitleParam = searchParams.get("jobTitle") || "";

  const [url, setUrl] = useState(urlParam);
  const [email, setEmail] = useState(emailParam);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const navigate = useNavigate();
  const hasAttemptedRef = useRef(false);

  useEffect(() => {
    if (urlParam && emailParam && !hasAttemptedRef.current) {
      hasAttemptedRef.current = true;
      handleAutoSubmit(urlParam, emailParam);
    }
  }, [urlParam, emailParam]);

  const handleAutoSubmit = async (u: string, e: string) => {
    setError(null);

    if (!u) {
      setError("Please enter a URL");
      return;
    }

    if (!e || !/^\S+@\S+\.\S+$/.test(e)) {
      setError("Please enter a valid email address");
      return;
    }

    setIsSubmitting(true);
    try {
      const result = await submitAudit(u, e, phoneParam, jobTitleParam);

      if (result.status === "error") {
        setError(result.error_message || "Failed to start audit");
        setIsSubmitting(false);
        return;
      }

      if (result.jobId) {
        navigate(`/audit/${result.jobId}`);
      }
    } catch (err) {
      setError("An unexpected error occurred. Please try again.");
      setIsSubmitting(false);
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isSubmitting) return;
    hasAttemptedRef.current = true;
    handleAutoSubmit(url.trim(), email.trim());
  };

  return (
    <div className="min-h-screen bg-background">
      {/* Hero Section */}
      <div className="relative overflow-hidden">
        <div className="absolute inset-0 gradient-dark opacity-[0.03] pointer-events-none" />
        <div className="container mx-auto px-4 py-16 md:py-24 relative z-10">
          <div className="max-w-3xl mx-auto text-center animate-slide-up">
            <div className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-primary/10 text-primary text-sm font-medium mb-8">
              <Zap className="w-4 h-4" />
              Website Audit Engine
            </div>

            <h1 className="text-4xl md:text-6xl font-extrabold font-display tracking-tight text-foreground mb-6">
              Analyze your website
              <span className="block bg-gradient-to-r from-primary to-accent bg-clip-text text-transparent">
                in seconds
              </span>
            </h1>

            <p className="text-lg md:text-xl text-muted-foreground mb-12 max-w-2xl mx-auto">
              Get instant PageSpeed scores, SEO analysis, and AI-powered UX/UI insights.
              No signup required.
            </p>

            {/* Submit Form */}
            <form onSubmit={handleSubmit} className="max-w-2xl mx-auto">
              <div className="flex flex-col sm:flex-row gap-3">
                <div className="flex-1 relative">
                  <Globe className="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-muted-foreground" />
                  <input
                    type="text"
                    value={url}
                    onChange={(e) => setUrl(e.target.value)}
                    placeholder="Enter website URL (e.g., example.com)"
                    className="w-full pl-12 pr-4 py-4 rounded-xl border border-input bg-card text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all text-base"
                    disabled={isSubmitting}
                  />
                </div>
                <button
                  type="submit"
                  disabled={isSubmitting}
                  className="gradient-primary text-primary-foreground px-8 py-4 rounded-xl font-semibold text-base flex items-center justify-center gap-2 hover:brightness-110 hover:shadow-glow hover:scale-[1.02] active:scale-[0.98] transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100 disabled:hover:brightness-100 shadow-glow cursor-pointer"
                >
                  {isSubmitting ? (
                    <>
                      <div className="w-5 h-5 border-2 border-primary-foreground/30 border-t-primary-foreground rounded-full animate-spin" />
                      Analyzing...
                    </>
                  ) : (
                    <>
                      Audit Now
                      <ArrowRight className="w-5 h-5" />
                    </>
                  )}
                </button>
              </div>

              {/* Required email */}
              <div className="mt-3">
                <input
                  type="email"
                  required
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="Enter your email address"
                  className="w-full px-4 py-3 rounded-xl border border-input bg-card text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all text-sm"
                  disabled={isSubmitting}
                />
              </div>

              {error && (
                <div className="mt-4 px-4 py-3 rounded-lg bg-destructive/10 text-destructive text-sm font-medium">
                  {error}
                </div>
              )}
            </form>
          </div>
        </div>
      </div>

      {/* Features */}
      <div className="container mx-auto px-4 py-16 border-t border-border">
        <div className="grid md:grid-cols-3 gap-8 max-w-4xl mx-auto">
          <FeatureCard
            icon={<BarChart3 className="w-6 h-6" />}
            title="PageSpeed Score"
            description="Google Lighthouse performance score with mobile-first analysis"
          />
          <FeatureCard
            icon={<Globe className="w-6 h-6" />}
            title="SEO Essentials"
            description="Meta tags, H1 structure, canonical URLs, and Open Graph validation"
          />
          <FeatureCard
            icon={<Sparkles className="w-6 h-6" />}
            title="AI UX/UI Analysis"
            description="AI-powered analysis of your site's structure, hierarchy, and usability"
          />
        </div>
      </div>
    </div>
  );
};

function FeatureCard({
  icon,
  title,
  description,
}: {
  icon: React.ReactNode;
  title: string;
  description: string;
}) {
  return (
    <div className="flex flex-col items-center text-center p-6 rounded-2xl bg-card border border-border hover:shadow-md hover:border-primary/20 transition-all duration-200">
      <div className="w-12 h-12 rounded-xl gradient-primary flex items-center justify-center text-primary-foreground mb-4">
        {icon}
      </div>
      <h3 className="font-semibold text-foreground text-lg mb-2">{title}</h3>
      <p className="text-muted-foreground text-sm">{description}</p>
    </div>
  );
}

export default Index;
