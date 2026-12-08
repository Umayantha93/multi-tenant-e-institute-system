"use client";

import { createContext, useContext, useEffect, useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import { api, saveToken, token } from "@/lib/api";
import type { User } from "@/lib/types";

type AuthValue = {
  user: User | null;
  ready: boolean;
  login: (email: string, password: string) => Promise<User>;
  logout: () => Promise<void>;
  refresh: () => Promise<void>;
};

const AuthContext = createContext<AuthValue | null>(null);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [ready, setReady] = useState(false);

  async function refresh(): Promise<void> {
    if (!token()) {
      setUser(null);
      return;
    }

    const result = await api<User | { data: User }>("/me");
    setUser("data" in result ? result.data : result);
  }

  useEffect(() => {
    refresh()
      .catch(() => {
        saveToken(null);
        setUser(null);
      })
      .finally(() => setReady(true));
  }, []);

  const value = useMemo<AuthValue>(
    () => ({
      user,
      ready,
      refresh,
      async login(email: string, password: string) {
        const result = await api<{ token: string; user: User }>("/login", {
          method: "POST",
          body: JSON.stringify({ email, password }),
        });
        saveToken(result.token);
        setUser(result.user);

        return result.user;
      },
      async logout() {
        await api("/logout", { method: "POST" }).catch(() => undefined);
        saveToken(null);
        setUser(null);
      },
    }),
    [user, ready],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthValue {
  const value = useContext(AuthContext);

  if (!value) {
    throw new Error("useAuth must be used inside AuthProvider");
  }

  return value;
}

export function homeFor(user: User): string {
  return user.role === "super_admin" ? "/platform" : "/desk";
}

export function useRequireUser(roles?: string) {
  const auth = useAuth();
  const router = useRouter();
  const allowed = roles?.split(",");

  useEffect(() => {
    if (!auth.ready) {
      return;
    }

    if (!auth.user) {
      router.replace("/");
      return;
    }

    if (allowed && !allowed.includes(auth.user.role)) {
      router.replace(homeFor(auth.user));
    }
  }, [auth.ready, auth.user, router, roles]);

  return auth;
}
