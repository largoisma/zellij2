const appBase =
  (typeof window !== "undefined" ? window.ZellijWP?.assetBase : undefined) ||
  import.meta.env.BASE_URL.replace(/\/$/, "");

export function assetUrl(value: string | null | undefined, fallback: string): string {
  const source = value || fallback;

  if (/^(?:https?:)?\/\//.test(source) || /^(?:data|blob):/.test(source)) {
    return source;
  }

  return `${appBase}/${source.replace(/^\/+/, "")}`;
}
