import { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";

type WishlistValue = {
  items: WishlistItem[];
  ids: string[];
  has: (id: string) => boolean;
  toggle: (id: string, details?: WishlistItemDetails) => void;
  remove: (id: string) => void;
};

export type WishlistItemDetails = {
  variationId?: number | undefined;
  variantSummary?: string | undefined;
  variation?: Record<string, string> | undefined;
  image?: string | undefined;
  unitPrice?: number | undefined;
  inStock?: boolean | undefined;
};

export type WishlistItem = WishlistItemDetails & {
  productId: string;
};

const STORAGE_KEY = "darzellij.wishlist.v1";
const WishlistContext = createContext<WishlistValue | null>(null);

export function WishlistProvider({ children }: { children: React.ReactNode }) {
  const [items, setItems] = useState<WishlistItem[]>([]);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    try {
      const raw = window.localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const stored = JSON.parse(raw) as unknown;
        if (Array.isArray(stored)) {
          // Keep wishlists created by the earlier ID-only implementation.
          setItems(
            stored
              .map((item): WishlistItem | null => {
                if (typeof item === "string" || typeof item === "number") {
                  return { productId: String(item) };
                }
                if (item && typeof item === "object" && "productId" in item) {
                  return { ...(item as WishlistItem), productId: String(item.productId) };
                }
                return null;
              })
              .filter((item): item is WishlistItem => item !== null),
          );
        }
      }
    } catch {
      /* ignore */
    }
    setReady(true);
  }, []);

  useEffect(() => {
    if (!ready) return;
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    } catch {
      /* ignore */
    }
  }, [items, ready]);

  const toggle = useCallback((id: string, details: WishlistItemDetails = {}) => {
    setItems((previous) =>
      previous.some((item) => item.productId === id)
        ? previous.filter((item) => item.productId !== id)
        : [...previous, { productId: id, ...details }],
    );
  }, []);

  const remove = useCallback((id: string) => {
    setItems((previous) => previous.filter((item) => item.productId !== id));
  }, []);

  const ids = useMemo(() => items.map((item) => item.productId), [items]);

  const value = useMemo<WishlistValue>(
    () => ({ items, ids, has: (id: string) => ids.includes(id), toggle, remove }),
    [items, ids, toggle, remove],
  );

  return <WishlistContext.Provider value={value}>{children}</WishlistContext.Provider>;
}

export function useWishlist() {
  const ctx = useContext(WishlistContext);
  if (!ctx) throw new Error("useWishlist must be used inside WishlistProvider");
  return ctx;
}
