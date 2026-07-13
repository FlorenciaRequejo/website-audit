import { useEffect, useState, useRef } from "react";
import { useParams, Link, useSearchParams } from "react-router-dom";
import { getAuditStatus, type AuditJob, type AuditResults } from "@/lib/audit-api";
import {
  CheckCircle,
  XCircle,
  Clock,
  Loader2,
  ArrowLeft,
  BarChart3,
  FileText,
  Globe,
  AlertTriangle,
  Sparkles,
  TrendingUp,
  TrendingDown,
  Star,
} from "lucide-react";

import { saveLeadAnswer, fetchGoogleReviews, type Review } from "@/lib/audit-api";

const POLL_INTERVAL = 3000;

interface UxAnalysis {
  score: number;
  summary: string;
  categories: {
    content_hierarchy: { score: number; feedback: string };
    navigation_structure: { score: number; feedback: string };
    content_quality: { score: number; feedback: string };
    accessibility: { score: number; feedback: string };
  };
  top_issues: string[];
  top_strengths: string[];
}

const AuditResultPage = () => {
  const { jobId } = useParams<{ jobId: string }>();
  const [searchParams] = useSearchParams();
  const isHistoric = searchParams.get("historic") === "1";

  const [job, setJob] = useState<AuditJob | null>(null);
  const [results, setResults] = useState<AuditResults | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loaderFinished, setLoaderFinished] = useState(isHistoric);

  useEffect(() => {
    if (!jobId) return;

    let active = true;
    let timeoutId: ReturnType<typeof setTimeout>;

    const poll = async () => {
      try {
        const data = await getAuditStatus(jobId);
        if (!active) return;

        if (data.status === "error") {
          setError(data.error_message || "Failed to fetch audit status");
          return;
        }

        if (data.job) setJob(data.job);
        if (data.results) setResults(data.results);

        if (data.job && (data.job.status === "queued" || data.job.status === "running")) {
          timeoutId = setTimeout(poll, POLL_INTERVAL);
        }
      } catch {
        if (active) setError("Connection error. Please refresh the page.");
      }
    };

    poll();
    return () => { active = false; clearTimeout(timeoutId); };
  }, [jobId]);

  const isLoading = !job && !error;
  
  // Is it still processing OR is it complete but the 60s loader hasn't finished yet?
  const isProcessing = job && (job.status === "queued" || job.status === "running" || (job.status === "complete" && !loaderFinished));

  return (
    <div className="min-h-screen bg-background">
      <div className="container mx-auto px-4 py-8 max-w-3xl">
        <a
          href={window.aiAuditConfig?.returnUrl || "http://aidigital.test/"}
          className="inline-flex items-center gap-2 text-muted-foreground hover:text-foreground transition-colors mb-8 text-sm font-medium"
        >
          <ArrowLeft className="w-4 h-4" />
          New Audit
        </a>

        {error && !job && <ErrorDisplay message={error} />}

        {isLoading && (
          <div className="flex flex-col items-center justify-center py-20">
            <Loader2 className="w-8 h-8 text-primary animate-spin mb-4" />
            <p className="text-muted-foreground">Checking audit status...</p>
          </div>
        )}

        {isProcessing && (
          <InteractiveLoader
            jobId={job.id}
            url={job.url}
            onComplete={() => setLoaderFinished(true)}
            isBackendDone={job.status === "complete"}
          />
        )}

        {job && job.status === "error" && (
          <div className="animate-slide-up space-y-6">
            <UrlHeader url={job.url} status={job.status} />
            <ErrorDisplay
              message={job.error_message || "An error occurred during the audit"}
              errorCode={job.error_code || undefined}
            />
          </div>
        )}

        {job && job.status === "complete" && results && loaderFinished && (
          <div className="animate-slide-up space-y-6">
            <UrlHeader url={job.url} status={job.status} />
            <ResultsDisplay results={results} />
          </div>
        )}

        {job && job.status === "complete" && !results && loaderFinished && (
          <div className="animate-slide-up space-y-6">
            <UrlHeader url={job.url} status={job.status} />
            <div className="bg-card border border-border rounded-2xl p-8 text-center">
              <p className="text-muted-foreground">Audit complete but no results found.</p>
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

const PROGRESS_STEPS = [
  "Validating URL & Security Target",
  "Google PageSpeed & Core Web Vitals",
  "SEO Structure & Meta Tags",
  "AI Analysis: UX/UI & Navigation",
  "AI Analysis: Content & Scannability",
  "AI Analysis: Conversion & Trust",
];

const TESTIMONIALS = [
  { name: "Ronald Thompson", text: "I've noticed that I can concentrate better and stay focused for longer since I started using this." },
  { name: "Mia Wilson", text: "I was really impressed! Discovering the depth of these audits was exciting and gave me a huge boost of confidence." },
  { name: "David Chen", text: "Lightning fast and super actionable. The conversion trust metrics alone helped our agency increase sales by 12%." }
];

function InteractiveLoader({ url, jobId, onComplete, isBackendDone }: { url?: string; jobId: string; onComplete?: () => void; isBackendDone?: boolean }) {
  const [elapsed, setElapsed] = useState(0);
  const [currentTestimonial, setCurrentTestimonial] = useState(0);
  const [testimonials, setTestimonials] = useState<Review[]>([]);
  const testimonialsRef = useRef<Review[]>([]);

  // Modal tracking
  const [showQuestion, setShowQuestion] = useState(0);
  const showQuestionRef = useRef(0);
  const q1Ref = useRef(false);
  const q2Ref = useRef(false);
  const q3Ref = useRef(false);
  const [skipTimer, setSkipTimer] = useState(10);

  useEffect(() => {
    fetchGoogleReviews().then(reviews => {
        if (reviews && reviews.length > 0) {
            setTestimonials(reviews);
            testimonialsRef.current = reviews;
        }
    });

    const testInterval = setInterval(() => {
      setCurrentTestimonial(p => {
          if (testimonialsRef.current.length === 0) return 0;
          return (p + 1) % testimonialsRef.current.length;
      });
    }, 4500);
    return () => clearInterval(testInterval);
  }, []);

  useEffect(() => {
    if (showQuestion === 0) return;
    setSkipTimer(10);
    
    const interval = setInterval(() => {
      setSkipTimer(prev => {
        if (prev <= 1) {
          setShowQuestion(0);
          showQuestionRef.current = 0;
          if (showQuestion === 1) q1Ref.current = true;
          else if (showQuestion === 2) q2Ref.current = true;
          else if (showQuestion === 3) q3Ref.current = true;
          return 0;
        }
        return prev - 1;
      });
    }, 1000);
    
    return () => clearInterval(interval);
  }, [showQuestion]);

  useEffect(() => {
    let active = true;
    let lastTick = Date.now();

    const barInterval = setInterval(() => {
      const now = Date.now();
      const delta = now - lastTick;
      lastTick = now;

      if (!active) return;
      if (showQuestionRef.current > 0) return; // Freeze time while modal is open

      setElapsed(prev => {
        const next = Math.min(prev + delta, 60000); // Cap at 60 seconds

        // Question 1 at exactly 12 seconds
        if (next >= 12000 && !q1Ref.current && showQuestionRef.current === 0) {
          setShowQuestion(1); showQuestionRef.current = 1;
        }
        // Question 2 at exactly 24 seconds
        else if (next >= 24000 && !q2Ref.current && showQuestionRef.current === 0) {
          setShowQuestion(2); showQuestionRef.current = 2;
        }
        // Question 3 at exactly 36 seconds
        else if (next >= 36000 && !q3Ref.current && showQuestionRef.current === 0) {
          setShowQuestion(3); showQuestionRef.current = 3;
        }

        if (next >= 60000) {
          clearInterval(barInterval);
          if (onComplete && active) onComplete();
        }
        return next;
      });
    }, 50);

    return () => {
      active = false;
      clearInterval(barInterval);
    };
  }, []);

  const handleAnswer = async (qNumber: number, question: string, answer: string) => {
    setShowQuestion(0);
    showQuestionRef.current = 0;

    if (qNumber === 1) q1Ref.current = true;
    else if (qNumber === 2) q2Ref.current = true;
    else if (qNumber === 3) q3Ref.current = true;

    saveLeadAnswer(jobId, question, answer).catch(console.error);
  };

  const getQuestionText = () => {
    if (showQuestion === 1) return "When was the last time you updated your website?";
    if (showQuestion === 2) return "What is the primary goal of your site?";
    if (showQuestion === 3) return "How do you primarily get traffic right now?";
    return "";
  };

  const getQuestionOptions = () => {
    if (showQuestion === 1) return ["This month", "Past 6 months", "Over a year ago", "I don't remember"];
    if (showQuestion === 2) return ["Get more clients/leads", "Sell products (E-commerce)", "Brand awareness", "Provide information"];
    if (showQuestion === 3) return ["SEO / Organic Search", "Social Media", "Paid Ads", "Word of mouth / Direct"];
    return [];
  };

  // Math to perfectly distribute the 60 seconds across the 6 bars (10,000ms each)
  const currentStep = Math.min(Math.floor(elapsed / 10000), 5);

  return (
    <div className="flex flex-col items-center justify-center py-6 animate-slide-up max-w-lg mx-auto w-full">
      <h2 className="text-3xl font-extrabold font-display text-foreground mb-10 text-center tracking-tight">Calculating your <span className="text-primary">Performance Score...</span></h2>

      <div className="w-full space-y-6 mb-12">
        {PROGRESS_STEPS.map((stepName, i) => {
          let p = 0;
          if (i < currentStep) p = 100;
          else if (i === currentStep) p = Math.floor(((elapsed % 10000) / 10000) * 100);
          else p = 0;

          const isCompleted = p === 100;
          const isCurrent = i === currentStep && elapsed < 60000;
          const isPending = i > currentStep;

          return (
            <div key={i} className={`transition-all duration-500 flex flex-col ${isPending ? 'opacity-30' : 'opacity-100'}`}>
              <div className="flex justify-between items-end mb-2">
                <span className="text-sm font-semibold text-foreground tracking-wide">{stepName}</span>
                {isCompleted ? (
                  <CheckCircle className="w-5 h-5 text-success animate-scale-in shrink-0" />
                ) : isCurrent ? (
                  <span className="text-xs font-mono text-primary font-bold">{p}%</span>
                ) : (
                  <span className="text-xs font-mono text-muted-foreground">-</span>
                )}
              </div>
              <div className="w-full h-2.5 bg-muted rounded-full overflow-hidden shrink-0">
                <div
                  className="h-full bg-primary transition-all duration-100 linear rounded-full"
                  style={{ width: `${p}%` }}
                />
              </div>
            </div>
          );
        })}
      </div>

      <div className="text-center w-full px-8 py-8 bg-card/60 backdrop-blur-md border border-border rounded-3xl shadow-sm relative overflow-hidden animate-slide-up" style={{ animationDelay: "1s", animationFillMode: "both" }}>
        <div className="mb-6 space-y-1">
          <span className="text-2xl font-black font-display text-success block">{window.aiAuditConfig?.reviewTitle || "Over 30 million pages"}</span>
          <span className="text-md text-foreground font-medium tracking-wide">{window.aiAuditConfig?.reviewSubtitle || "have been audited by our engine"}</span>
        </div>
        {testimonials.length > 0 && testimonials[currentTestimonial] && (
        <div className="text-left bg-background p-5 rounded-2xl border border-border inline-block w-full shadow-sm transition-all duration-500 ease-in-out">
          <div className="flex justify-between items-center mb-3">
            <div className="flex gap-1">
              {Array.from({ length: testimonials[currentTestimonial].rating || 5 }).map((_, x) => <Star key={x} className="w-4 h-4 text-yellow-500 fill-yellow-500" />)}
            </div>
            <span className="text-sm font-bold text-foreground">{testimonials[currentTestimonial].name}</span>
          </div>
          <p className="text-sm text-muted-foreground leading-relaxed overflow-hidden text-ellipsis line-clamp-2" style={{ maxHeight: '3.1rem', display: '-webkit-box', WebkitLineClamp: 2, WebkitBoxOrient: 'vertical' }}>{testimonials[currentTestimonial].text}</p>
        </div>
        )}
      </div>

      {showQuestion > 0 && (
        <div className="fixed inset-0 bg-background/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 transition-all animate-in fade-in duration-300">
          <div className="bg-card border border-border rounded-[2rem] p-8 max-w-sm w-full shadow-2xl animate-scale-in text-center">
            <h3 className="text-xl font-bold font-display tracking-tight text-foreground mb-6">
              {getQuestionText()}
            </h3>

            <div className={`grid gap-3 ${showQuestion === 1 ? 'grid-cols-2' : 'grid-cols-1'}`}>
              {getQuestionOptions().map(ans => (
                <button
                  key={ans}
                  onClick={() => handleAnswer(showQuestion, getQuestionText(), ans)}
                  className="bg-muted hover:bg-primary/10 hover:text-primary hover:shadow-sm hover:border-primary/20 border border-transparent text-foreground font-semibold py-3.5 px-2 rounded-xl transition-all duration-200 text-sm active:scale-95"
                >{ans}</button>
              ))}
            </div>
            <button
              onClick={() => {
                setShowQuestion(0);
                showQuestionRef.current = 0;
                if (showQuestion === 1) q1Ref.current = true;
                else if (showQuestion === 2) q2Ref.current = true;
                else if (showQuestion === 3) q3Ref.current = true;
              }}
              className="mt-6 text-xs text-muted-foreground hover:text-foreground font-medium flex flex-col items-center gap-1 border-none bg-transparent mx-auto"
            >
              <span className="underline underline-offset-4">Skip question</span>
              <span className="text-[10px] opacity-70">Auto-skipping in {skipTimer}s...</span>
            </button>
          </div>
        </div>
      )}
    </div>
  );
}

function UrlHeader({ url, status }: { url: string; status: AuditJob["status"] }) {
  return (
    <div className="bg-card border border-border rounded-2xl p-6">
      <div className="flex items-start justify-between gap-4">
        <div className="min-w-0 flex-1">
          <p className="text-sm text-muted-foreground mb-1">Auditing</p>
          <p className="font-mono text-sm text-foreground truncate">{url}</p>
        </div>
        <StatusBadge status={status} />
      </div>
    </div>
  );
}

function StatusBadge({ status }: { status: AuditJob["status"] }) {
  const config = {
    queued: { label: "Queued", icon: <Clock className="w-4 h-4" />, className: "bg-muted text-muted-foreground" },
    running: { label: "Running", icon: <Loader2 className="w-4 h-4 animate-spin" />, className: "bg-info/10 text-info" },
    complete: { label: "Complete", icon: <CheckCircle className="w-4 h-4" />, className: "bg-success/10 text-success" },
    error: { label: "Error", icon: <XCircle className="w-4 h-4" />, className: "bg-destructive/10 text-destructive" },
  }[status];

  return (
    <span className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold ${config.className}`}>
      {config.icon}
      {config.label}
    </span>
  );
}

function ErrorDisplay({ message, errorCode }: { message: string; errorCode?: string }) {
  const friendlyMessages: Record<string, string> = {
    FETCH_TIMEOUT: "The website took too long to respond. It may be down or blocking requests.",
    PAGESPEED_FAILED: "Google PageSpeed Insights could not analyze this URL.",
    INVALID_URL: "The provided URL is not valid. Please check and try again.",
    RATE_LIMIT: "Too many requests. Please wait a moment and try again.",
  };

  return (
    <div className="bg-destructive/5 border border-destructive/20 rounded-2xl p-6">
      <div className="flex items-start gap-3">
        <AlertTriangle className="w-5 h-5 text-destructive mt-0.5 shrink-0" />
        <div>
          <p className="font-semibold text-destructive mb-1">Audit Failed</p>
          <p className="text-sm text-foreground">
            {errorCode && friendlyMessages[errorCode] ? friendlyMessages[errorCode] : message}
          </p>
          {errorCode && <p className="text-xs text-muted-foreground mt-2 font-mono">Error code: {errorCode}</p>}
        </div>
      </div>
    </div>
  );
}

function ResultsDisplay({ results }: { results: AuditResults }) {
  let leanData: Record<string, unknown> | null = null;
  try {
    if (results.lean_html) leanData = JSON.parse(results.lean_html);
  } catch { }

  let aiData: any = null;
  try {
    if (results.ai_analysis) {
      let raw = results.ai_analysis.trim();
      if (raw.startsWith("```")) {
        raw = raw.replace(/^```(?:json)?\n?/, "").replace(/\n?```$/, "");
      }
      aiData = JSON.parse(raw);
    }
  } catch (e) {
    console.error("Failed to parse AI analysis:", e);
  }

  let overallScore = null;
  if (aiData && typeof aiData.seo?.score === 'number' && typeof aiData.ux?.score === 'number' && typeof aiData.content?.score === 'number' && typeof aiData.conversion?.score === 'number') {
    let totalScore = aiData.seo.score + aiData.ux.score + aiData.content.score + aiData.conversion.score;
    let factors = 4;
    
    if (typeof results.pagespeed_score === 'number' && results.pagespeed_score !== null) {
      totalScore += results.pagespeed_score;
      factors = 5;
    }
    
    overallScore = Math.round(totalScore / factors);
  }

  return (
    <div className="space-y-4">
      {/* 1. Overall Score Hero (Swapped from Performance) */}
      {aiData && overallScore !== null && (
        <AiScoreCard
          score={overallScore}
          title="Overall Result"
          subtitle="website score snapshot"
          description="Balanced view across SEO, UX, messaging, content and conversion."
          isOverall
        />
      )}

      {/* 2. SEO Essentials */}
      <div className="bg-card border border-border rounded-2xl p-6 mt-4">
        <div className="flex items-center gap-3 mb-4">
          <FileText className="w-5 h-5 text-primary" />
          <h2 className="font-semibold text-foreground text-lg">SEO Essentials</h2>
        </div>
        <div className="space-y-3">
          <CheckRow label="Meta Title" passed={results.meta_title_exists === true} detail={leanData?.title as string} />
          <CheckRow label="Meta Description" passed={results.meta_description_exists === true} detail={leanData?.metaDescription as string} />
          <CheckRow label="H1 Tags" passed={(results.h1_count || 0) === 1} detail={`${results.h1_count || 0} found${(results.h1_count || 0) !== 1 ? " (ideally 1)" : ""}`} />
          {leanData && (
            <>
              <CheckRow label="Canonical Tag" passed={leanData.hasCanonical === true} />
              <CheckRow label="Viewport Meta" passed={leanData.hasViewport === true} />
              <CheckRow label="Open Graph Tags" passed={leanData.hasOgTags === true} />
              <CheckRow label="Robots Meta" passed={leanData.hasRobotsMeta === true} />
            </>
          )}
        </div>
      </div>

      {/* 3. AI Analysis Breakdown + Performance */}
      <div className="pt-6 pb-2 flex items-center gap-3">
        <Sparkles className="w-6 h-6 text-primary" />
        <h2 className="text-xl font-bold font-display text-foreground">AI Expert Analysis</h2>
      </div>

      {aiData && aiData.seo && aiData.ux && aiData.content && aiData.conversion ? (
        <div className="space-y-4">
          <AiScoreCard
            score={aiData.seo.score}
            title="SEO"
            subtitle="basics & on-page"
            description={aiData.seo.feedback}
          />
          <AiScoreCard
            score={aiData.ux.score}
            title="UX / UI"
            subtitle="navigation & clarity"
            description={aiData.ux.feedback}
          />
          <AiScoreCard
            score={aiData.content.score}
            title="Content & Copy"
            subtitle="message & scannability"
            description={aiData.content.feedback}
          />
          <AiScoreCard
            score={aiData.conversion.score}
            title="Conversion & Trust"
            subtitle="CTAs & reassurance"
            description={aiData.conversion.feedback}
          />
          
          {/* Performance (Swapped from Top) rendered as identical UI container */}
          <div className={`bg-card border border-border rounded-2xl p-6 flex flex-col md:flex-row items-center gap-6 transition-all hover:bg-muted/10`}>
            <ScoreCircle score={results.pagespeed_score} />
            <div className="space-y-1 flex-1 text-center md:text-left">
              <div className="flex flex-col md:flex-row md:items-baseline gap-1 md:gap-2">
                <h3 className="text-lg font-bold text-foreground">Performance</h3>
                <span className="text-sm text-muted-foreground lowercase tracking-wide font-medium">google pagespeed (mobile)</span>
              </div>
              <p className="text-sm text-muted-foreground leading-relaxed pt-1">
                 {results.pagespeed_score === null ? 'Score unavailable — PageSpeed API may have failed during fetch.' : 'Lighthouse performance analysis assessing mobile-first visual load speeds and core web vitals.'}
              </p>
            </div>
          </div>
        </div>
      ) : results.ai_analysis ? (
        <div className="bg-card border border-border rounded-2xl p-6">
          <p className="text-sm text-muted-foreground whitespace-pre-wrap">{results.ai_analysis}</p>
        </div>
      ) : (
        <div className="bg-card border border-border rounded-2xl p-6">
          <p className="text-sm text-muted-foreground">AI analysis unavailable for this audit.</p>
        </div>
      )}

      {/* 4. Contact HubSpot CTAs */}
      <div className="mt-12 pt-8 border-t border-border text-center space-y-4 animate-slide-up bg-muted/30 p-10 rounded-[2rem]">
        <h3 className="text-2xl font-bold font-display text-foreground tracking-tight">Looking to improve these results?</h3>
        <p className="text-muted-foreground text-base max-w-md mx-auto">Want to understand what these numbers mean and how to improve them?</p>
        <div className="flex flex-col sm:flex-row items-center justify-center gap-4 pt-4">
          <a href="https://idigital.co.nz/contact-us/" target="_blank" rel="noopener noreferrer" className="bg-background border border-border text-foreground hover:bg-muted font-bold py-3.5 px-8 rounded-xl transition-all shadow-sm w-full sm:w-auto text-sm">Talk with an expert &rarr;</a>
          <a href="https://meetings-ap1.hubspot.com/edey" target="_blank" rel="noopener noreferrer" className="gradient-primary text-primary-foreground hover:brightness-110 font-bold py-3.5 px-8 rounded-xl transition-all shadow-glow w-full sm:w-auto text-sm">Book a meeting &rarr;</a>
        </div>
      </div>
    </div>
  );
}

function AiScoreCard({ score, title, subtitle, description, isOverall = false }: { score: number | null, title: string, subtitle: string, description: string, isOverall?: boolean }) {
  if (score === null) return null;
  const color = score >= 90 ? "text-success border-success" : score >= 50 ? "text-warning border-warning" : "text-destructive border-destructive";
  const pulse = isOverall ? "shadow-glow ring-2 ring-primary/20" : "";

  return (
    <div className={`bg-card border ${isOverall ? 'border-primary/50' : 'border-border'} rounded-2xl p-6 flex flex-col md:flex-row items-center gap-6 ${pulse} transition-all hover:bg-muted/10`}>
      <div className={`w-20 h-20 rounded-full border-4 ${color} flex items-center justify-center shrink-0`}>
        <span className="text-2xl font-bold font-mono">{score}</span>
      </div>
      <div className="space-y-1 flex-1 text-center md:text-left">
        <div className="flex flex-col md:flex-row md:items-baseline gap-1 md:gap-2">
          <h3 className="text-lg font-bold text-foreground">{title}</h3>
          <span className="text-sm text-muted-foreground lowercase tracking-wide font-medium">{subtitle}</span>
        </div>
        <p className="text-sm text-muted-foreground leading-relaxed pt-1">{description}</p>
      </div>
    </div>
  );
}

function ScoreCircle({ score }: { score: number | null }) {
  if (score === null) {
    return (
      <div className="w-20 h-20 rounded-full border-4 border-muted flex items-center justify-center shrink-0">
        <span className="text-muted-foreground text-sm font-mono">N/A</span>
      </div>
    );
  }
  const color = score >= 90 ? "text-success border-success" : score >= 50 ? "text-warning border-warning" : "text-destructive border-destructive";
  return (
    <div className={`w-20 h-20 rounded-full border-4 ${color} flex items-center justify-center shrink-0`}>
      <span className="text-2xl font-bold font-mono">{score}</span>
    </div>
  );
}

function CheckRow({ label, passed, detail }: { label: string; passed: boolean; detail?: string }) {
  return (
    <div className="flex items-start gap-3 py-2 border-b border-border last:border-0">
      {passed ? <CheckCircle className="w-5 h-5 text-success shrink-0 mt-0.5" /> : <XCircle className="w-5 h-5 text-destructive shrink-0 mt-0.5" />}
      <div className="min-w-0 flex-1">
        <p className="text-sm font-medium text-foreground">{label}</p>
        {detail && <p className="text-xs text-muted-foreground truncate mt-0.5">{detail}</p>}
      </div>
    </div>
  );
}

export default AuditResultPage;
