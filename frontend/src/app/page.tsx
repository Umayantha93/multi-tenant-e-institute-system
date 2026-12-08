"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { Button, Field, Notice, TextInput } from "@/components/ui";
import { ApiError } from "@/lib/api";
import { homeFor, useAuth } from "@/lib/auth";

const DEMOS = [
  ["Platform", "platform@einstitute.test"],
  ["BrightMind owner", "owner@brightmind.test"],
  ["Cashier", "cashier@brightmind.test"],
  ["Teacher", "nimasha@brightmind.test"],
  ["Horizon owner", "owner@horizon.test"],
];

export default function LoginPage() {
  const { login } = useAuth();
  const router = useRouter();
  const [email, setEmail] = useState("owner@brightmind.test");
  const [password, setPassword] = useState("password");
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    setPending(true);
    setError(null);

    try {
      const user = await login(email, password);
      router.push(homeFor(user));
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : "Could not sign in.");
    } finally {
      setPending(false);
    }
  }

  return (
    <div className="grid min-h-screen lg:grid-cols-2">
      <section className="flex flex-col justify-between bg-mist px-8 py-10 text-palm-deep lg:px-14">
        <p className="text-xs uppercase tracking-[0.22em] text-palm">Sri Lankan tuition institutes</p>
        <div>
          <h1 className="max-w-xl font-serif text-5xl leading-tight font-medium lg:text-6xl">The desk that replaces the paper register.</h1>
          <p className="mt-6 max-w-md text-lg text-palm-deep/75">QR attendance, class cards, teacher shares, and a clear commission for the platform. Built for the way institutes in Colombo, Kandy, and Galle actually run.</p>
        </div>
        <p className="text-sm text-palm">eInstitute</p>
      </section>
      <section className="flex items-center px-6 py-12 lg:px-16">
        <form onSubmit={submit} className="w-full max-w-md space-y-5">
          <div>
            <p className="text-xs uppercase tracking-[0.18em] text-brass">Sign in</p>
            <h2 className="font-serif text-4xl">Open the desk</h2>
          </div>
          {error ? <Notice>{error}</Notice> : null}
          <Field label="Email">
            <TextInput type="email" value={email} onChange={(event) => setEmail(event.target.value)} required />
          </Field>
          <Field label="Password">
            <TextInput type="password" value={password} onChange={(event) => setPassword(event.target.value)} required />
          </Field>
          <Button type="submit" disabled={pending} className="w-full">
            {pending ? "Signing in…" : "Sign in"}
          </Button>
          <div className="space-y-2 pt-2">
            <p className="text-sm text-ink/60">Demo password for every account is <span className="text-ink">password</span>.</p>
            <div className="flex flex-wrap gap-2">
              {DEMOS.map(([label, value]) => (
                <button
                  key={value}
                  type="button"
                  className="rounded-full border border-line bg-card px-3 py-1 text-sm hover:border-palm"
                  onClick={() => {
                    setEmail(value);
                    setPassword("password");
                  }}
                >
                  {label}
                </button>
              ))}
            </div>
          </div>
        </form>
      </section>
    </div>
  );
}
