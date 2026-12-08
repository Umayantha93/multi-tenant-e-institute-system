const DAY_LABELS: Record<string, string> = {
  mon: "Mon",
  tue: "Tue",
  wed: "Wed",
  thu: "Thu",
  fri: "Fri",
  sat: "Sat",
  sun: "Sun",
};

export function lkr(value: string | number | null | undefined): string {
  const amount = Number(value ?? 0);

  return `LKR ${new Intl.NumberFormat("en-LK", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(Number.isFinite(amount) ? amount : 0)}`;
}

export function phone(value?: string | null): string {
  if (!value) {
    return "—";
  }

  const digits = value.replace(/\D/g, "");
  const local = digits.startsWith("94") ? `0${digits.slice(2)}` : digits;

  if (local.length === 10) {
    return `${local.slice(0, 3)} ${local.slice(3, 6)} ${local.slice(6)}`;
  }

  return value;
}

export function days(list: string[] = []): string {
  return list.map((day) => DAY_LABELS[day] ?? day).join(" · ");
}

export function clock(value?: string | null): string {
  if (!value) {
    return "";
  }

  const [hourText, minute] = value.split(":");
  const hour = Number(hourText);
  const suffix = hour >= 12 ? "PM" : "AM";
  const twelve = hour % 12 || 12;

  return `${twelve}:${minute} ${suffix}`;
}

export function schedule(daysList: string[], start?: string | null, end?: string | null): string {
  const range = end ? `${clock(start)}–${clock(end)}` : clock(start);

  return `${days(daysList)} · ${range}`;
}

export function classFormat(value?: string | null): string {
  if (value === "hall") {
    return "Hall class";
  }

  if (value === "group") {
    return "Group class";
  }

  return "Class";
}

export function titleCase(value?: string | null): string {
  if (!value) {
    return "—";
  }

  return value.replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase());
}

export function todayInput(): string {
  return new Date().toISOString().slice(0, 10);
}

export function monthStartInput(): string {
  const now = new Date();

  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-01`;
}
