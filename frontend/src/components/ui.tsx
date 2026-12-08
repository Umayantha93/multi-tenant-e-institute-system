import type { ButtonHTMLAttributes, InputHTMLAttributes, ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes } from "react";

export function Button({
  variant = "primary",
  className = "",
  ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: "primary" | "ghost" | "brass" | "danger" }) {
  const styles = {
    primary: "bg-mist text-palm-deep hover:bg-[#b7e2f7]",
    ghost: "border border-line bg-card text-ink hover:border-ink/30",
    brass: "bg-brass text-ink hover:bg-[#8f7034]",
    danger: "bg-clay text-card hover:bg-[#732f27]",
  }[variant];

  return (
    <button
      className={`inline-flex items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50 ${styles} ${className}`}
      {...props}
    />
  );
}

export function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
  return (
    <label className="block">
      <span className="mb-1.5 block text-sm text-ink/70">{label}</span>
      {children}
      {error ? <span className="mt-1 block text-sm text-clay">{error}</span> : null}
    </label>
  );
}

const control = "w-full rounded-lg border border-line bg-card px-3 py-2.5 text-ink outline-none focus:border-palm";

export function TextInput({ className = "", ...props }: InputHTMLAttributes<HTMLInputElement>) {
  return <input className={`${control} ${className}`} {...props} />;
}

export function Select({ className = "", ...props }: SelectHTMLAttributes<HTMLSelectElement>) {
  return <select className={`${control} ${className}`} {...props} />;
}

export function TextArea({ className = "", ...props }: TextareaHTMLAttributes<HTMLTextAreaElement>) {
  return <textarea className={`${control} min-h-28 ${className}`} {...props} />;
}

export function Card({ children, className = "" }: { children: ReactNode; className?: string }) {
  return <section className={`rounded-2xl border border-line bg-card p-5 shadow-[0_1px_0_rgba(28,25,20,0.04)] ${className}`}>{children}</section>;
}

export function Badge({ children, tone = "moss" }: { children: ReactNode; tone?: "moss" | "brass" | "clay" | "line" }) {
  const styles = {
    moss: "bg-moss text-palm-deep",
    brass: "bg-[#f4ead2] text-[#6d5420]",
    clay: "bg-[#f8e6e2] text-clay",
    line: "bg-paper text-ink/70",
  }[tone];

  return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${styles}`}>{children}</span>;
}

export function PageHeader({ eyebrow, title, action }: { eyebrow?: string; title: string; action?: ReactNode }) {
  return (
    <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        {eyebrow ? <p className="text-xs uppercase tracking-[0.18em] text-brass">{eyebrow}</p> : null}
        <h1 className="font-serif text-4xl font-medium tracking-tight">{title}</h1>
      </div>
      {action}
    </div>
  );
}

export function Stat({ label, value, hint }: { label: string; value: string; hint?: string }) {
  return (
    <Card>
      <p className="text-sm text-ink/60">{label}</p>
      <p className="mt-2 font-serif text-3xl">{value}</p>
      {hint ? <p className="mt-1 text-sm text-ink/50">{hint}</p> : null}
    </Card>
  );
}

export function Notice({ children }: { children: ReactNode }) {
  return <p className="rounded-xl border border-clay/30 bg-[#f8e6e2] px-4 py-3 text-sm text-clay">{children}</p>;
}

export function Empty({ children }: { children: ReactNode }) {
  return <p className="rounded-2xl border border-dashed border-line px-4 py-10 text-center text-ink/60">{children}</p>;
}
