import { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";
import { apiGet, apiPost } from "@/lib/wp-api";

export type CartLine = {
  key: string;
  productId: string;
  variationId?: number | undefined;
  variation?: Record<string, string> | undefined;
  slug: string;
  name: string;
  image: string;
  imageAlt?: string | undefined;
  unit: string;
  unitPrice: number;
  lineTotal: number;
  quantity: number;
  variantSummary: string;
  isSample: boolean;
  squareMetres?: number | undefined;
  pricePerSqm?: number | undefined;
  wcCartKey: string;
};

type NewCartLine = Omit<CartLine, "key" | "wcCartKey" | "lineTotal" | "imageAlt">;

type WooCartItem = {
  cart_key: string;
  product_id: number;
  variation_id?: number;
  slug: string;
  name: string;
  image: string;
  image_alt?: string;
  unit: string;
  unit_price: number;
  line_total: number;
  quantity: number;
  variation_summary?: string;
  is_sample?: boolean;
  square_metres?: number | null;
  price_per_sqm?: number | null;
};

type WooCartResponse = {
  count: number;
  subtotal: number;
  items: WooCartItem[];
};

type CartContextValue = {
  lines: CartLine[];
  count: number;
  subtotal: number;
  add: (line: NewCartLine) => Promise<void>;
  setQuantity: (key: string, quantity: number) => Promise<void>;
  remove: (key: string) => Promise<void>;
  clear: () => Promise<void>;
  refresh: () => Promise<void>;
  ready: boolean;
  drawerOpen: boolean;
  openDrawer: () => void;
  closeDrawer: () => void;
  isUpdating: (key: string) => boolean;
};

type CartSnapshot = Pick<CartContextValue, "lines" | "count" | "subtotal">;

const EMPTY_CART: CartSnapshot = { lines: [], count: 0, subtotal: 0 };
const CartContext = createContext<CartContextValue | null>(null);

function normalizeCart(response: WooCartResponse): CartSnapshot {
  const lines = (response.items ?? []).map<CartLine>((item) => ({
    key: item.cart_key,
    wcCartKey: item.cart_key,
    productId: String(item.product_id),
    variationId: Number(item.variation_id ?? 0) || undefined,
    slug: item.slug,
    name: item.name,
    image: item.image,
    imageAlt: item.image_alt || item.name,
    unit: item.unit,
    unitPrice: Number(item.unit_price ?? 0),
    lineTotal: Number(item.line_total ?? 0),
    quantity: Number(item.quantity ?? 0),
    variantSummary: item.variation_summary ?? "",
    isSample: Boolean(item.is_sample),
    squareMetres: item.square_metres == null ? undefined : Number(item.square_metres),
    pricePerSqm: item.price_per_sqm == null ? undefined : Number(item.price_per_sqm),
  }));

  return {
    lines,
    count: Number(response.count ?? 0),
    subtotal: Number(response.subtotal ?? 0),
  };
}

export function CartProvider({ children }: { children: React.ReactNode }) {
  const [cart, setCart] = useState<CartSnapshot>(EMPTY_CART);
  const [ready, setReady] = useState(false);
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [updatingKeys, setUpdatingKeys] = useState<string[]>([]);
  const openDrawer = useCallback(() => setDrawerOpen(true), []);
  const closeDrawer = useCallback(() => setDrawerOpen(false), []);

  const refresh = useCallback(async () => {
    const response = await apiGet<WooCartResponse>("cart");
    setCart(normalizeCart(response));
  }, []);

  useEffect(() => {
    let active = true;
    apiGet<WooCartResponse>("cart")
      .then((response) => {
        if (active) setCart(normalizeCart(response));
      })
      .catch(() => undefined)
      .finally(() => {
        if (active) setReady(true);
      });
    return () => {
      active = false;
    };
  }, []);

  const add = useCallback(async (line: NewCartLine) => {
    const response = await apiPost<WooCartResponse>("cart/add", {
      product_id: line.productId,
      quantity: line.quantity,
      square_metres: line.squareMetres,
      is_sample: line.isSample,
      variation_id: line.variationId,
      variation: line.variation,
      variant_summary: line.variantSummary,
    });
    setCart(normalizeCart(response));
    setDrawerOpen(true);
  }, []);

  const setQuantity = useCallback(async (key: string, quantity: number) => {
    const nextQuantity = Math.max(0, quantity);
    setUpdatingKeys((keys) => (keys.includes(key) ? keys : [...keys, key]));
    try {
      const response = await apiPost<WooCartResponse>("cart/update", {
        cart_key: key,
        quantity: nextQuantity,
      });
      setCart(normalizeCart(response));
    } finally {
      setUpdatingKeys((keys) => keys.filter((item) => item !== key));
    }
  }, []);

  const remove = useCallback(async (key: string) => {
    setUpdatingKeys((keys) => (keys.includes(key) ? keys : [...keys, key]));
    try {
      const response = await apiPost<WooCartResponse>("cart/remove", { cart_key: key });
      setCart(normalizeCart(response));
    } finally {
      setUpdatingKeys((keys) => keys.filter((item) => item !== key));
    }
  }, []);

  const clear = useCallback(async () => {
    const response = await apiPost<WooCartResponse>("cart/clear", {});
    setCart(normalizeCart(response));
  }, []);

  const value = useMemo<CartContextValue>(
    () => ({
      ...cart,
      add,
      setQuantity,
      remove,
      clear,
      refresh,
      ready,
      drawerOpen,
      openDrawer,
      closeDrawer,
      isUpdating: (key: string) => updatingKeys.includes(key),
    }),
    [
      cart,
      add,
      setQuantity,
      remove,
      clear,
      refresh,
      ready,
      drawerOpen,
      openDrawer,
      closeDrawer,
      updatingKeys,
    ],
  );

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart() {
  const ctx = useContext(CartContext);
  if (!ctx) throw new Error("useCart must be used inside CartProvider");
  return ctx;
}
