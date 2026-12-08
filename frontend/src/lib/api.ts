export class ApiError extends Error {
  status: number;
  errors?: Record<string, string[]>;

  constructor(message: string, status: number, errors?: Record<string, string[]>) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export function fieldError(error: unknown, key: string): string | undefined {
  if (error instanceof ApiError) {
    return error.errors?.[key]?.[0];
  }

  return undefined;
}

const TOKEN_KEY = "einstitute.token";

export function token(): string | null {
  if (typeof window === "undefined") {
    return null;
  }

  return localStorage.getItem(TOKEN_KEY);
}

export function saveToken(value: string | null): void {
  if (value) {
    localStorage.setItem(TOKEN_KEY, value);
  } else {
    localStorage.removeItem(TOKEN_KEY);
  }
}

export async function api<T>(path: string, options: RequestInit = {}): Promise<T> {
  const headers = new Headers(options.headers);
  headers.set("Accept", "application/json");

  if (options.body && !headers.has("Content-Type")) {
    headers.set("Content-Type", "application/json");
  }

  const current = token();

  if (current) {
    headers.set("Authorization", `Bearer ${current}`);
  }

  const response = await fetch(`${process.env.NEXT_PUBLIC_API_URL}${path}`, {
    ...options,
    headers,
  });

  if (response.status === 204) {
    return undefined as T;
  }

  const payload = await response.json().catch(() => ({}));

  if (!response.ok) {
    if (response.status === 401 && !path.endsWith("/login")) {
      saveToken(null);
      if (typeof window !== "undefined" && window.location.pathname !== "/") {
        window.location.href = "/";
      }
    }

    throw new ApiError(payload.message ?? "Something went wrong.", response.status, payload.errors);
  }

  return payload as T;
}

export function rows<T>(value: T[] | { data: T[] } | undefined): T[] {
  if (!value) {
    return [];
  }

  return Array.isArray(value) ? value : value.data ?? [];
}
