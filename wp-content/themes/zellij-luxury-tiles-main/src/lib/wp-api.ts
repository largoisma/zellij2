declare global {
  interface Window {
    ZellijWP?: {
      restUrl?: string;
      assetBase?: string;
      homeUrl?: string;
      sitePath?: string;
    };
  }
}

export function siteUrl(path: string): string {
  if (/^(?:https?:)?\/\//.test(path) || /^(?:mailto|tel):/.test(path) || path.startsWith("#")) {
    return path;
  }
  const home = window.ZellijWP?.homeUrl || "/";
  const sitePath = (window.ZellijWP?.sitePath || "").replace(/\/$/, "");
  const normalizedPath = `/${path.replace(/^\//, "")}`;

  // WordPress may return an internal menu link relative to the host, which
  // already includes the installation subdirectory. Do not prepend homeUrl a
  // second time when the site is installed below the domain root.
  if (
    sitePath &&
    sitePath !== "/" &&
    (normalizedPath === sitePath || normalizedPath.startsWith(`${sitePath}/`))
  ) {
    try {
      return `${new URL(home).origin}${normalizedPath}`;
    } catch {
      return normalizedPath;
    }
  }

  return `${home.replace(/\/$/, "")}${normalizedPath}`;
}

function apiUrl(path: string): string {
  const base = window.ZellijWP?.restUrl || "/wp-json/zellij/v1/";
  return `${base.replace(/\/$/, "")}/${path.replace(/^\//, "")}`;
}

export async function apiRequest<T>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch(apiUrl(path), {
    credentials: "same-origin",
    headers: {
      Accept: "application/json",
      ...(init?.body ? { "Content-Type": "application/json" } : {}),
      ...init?.headers,
    },
    ...init,
  });

  if (!response.ok) {
    const payload = await response.json().catch(() => null);
    throw new Error(payload?.message || `Request failed (${response.status})`);
  }

  return response.json() as Promise<T>;
}

export function apiGet<T>(path: string): Promise<T> {
  return apiRequest<T>(path);
}

export function apiPost<T>(path: string, body: unknown): Promise<T> {
  return apiRequest<T>(path, {
    method: "POST",
    body: JSON.stringify(body),
  });
}
