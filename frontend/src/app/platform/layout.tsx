"use client";

import { Shell } from "@/components/shell";

const ITEMS = [
  { href: "/platform", label: "Overview" },
  { href: "/platform/institutes", label: "Institutes" },
  { href: "/platform/ledger", label: "Ledger" },
  { href: "/platform/settings", label: "Pricing" },
];

export default function PlatformLayout({ children }: { children: React.ReactNode }) {
  return (
    <Shell area="Platform" roles="super_admin" items={ITEMS}>
      {children}
    </Shell>
  );
}
