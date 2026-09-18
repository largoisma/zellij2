import { useEffect, useState, type RefObject } from "react";
import { useQuery } from "@tanstack/react-query";
import { LoaderCircle } from "lucide-react";

import { Input } from "@/components/ui/input";
import { formatPrice } from "@/lib/store";
import { apiRequest, siteUrl } from "@/lib/wp-api";
import { cn } from "@/lib/utils";

type SearchProduct = {
  id: string;
  slug: string;
  name: string;
  url: string;
  image_url: string;
  image_alt: string;
  price: number;
  price_prefix: string;
  currency: string;
  unit: string;
  category: string;
};

type SearchResponse = {
  query: string;
  products: SearchProduct[];
  has_more: boolean;
};

function priceUnit(unit: string) {
  const normalized = unit.trim().replace(/^per\s+/i, "/ ");
  return normalized && !/^per item$/i.test(unit.trim()) ? normalized : "";
}

export function LiveProductSearch({
  id,
  value,
  onChange,
  placeholder,
  inputRef,
  onEscape,
  onNavigate,
  className,
  resultsClassName,
}: {
  id: string;
  value: string;
  onChange: (value: string) => void;
  placeholder: string;
  inputRef?: RefObject<HTMLInputElement | null> | undefined;
  onEscape: () => void;
  onNavigate: () => void;
  className?: string | undefined;
  resultsClassName?: string | undefined;
}) {
  const normalized = value.trim();
  const [debounced, setDebounced] = useState("");
  const [resultsOpen, setResultsOpen] = useState(false);
  const [activeIndex, setActiveIndex] = useState(-1);

  useEffect(() => {
    setActiveIndex(-1);
    if (normalized.length < 2) {
      setDebounced("");
      setResultsOpen(false);
      return;
    }
    setResultsOpen(true);
    const timer = window.setTimeout(() => setDebounced(normalized), 300);
    return () => window.clearTimeout(timer);
  }, [normalized]);

  const { data, isFetching } = useQuery({
    queryKey: ["live-product-search", debounced.toLocaleLowerCase()],
    queryFn: ({ signal }) =>
      apiRequest<SearchResponse>(`search-products?q=${encodeURIComponent(debounced)}`, { signal }),
    enabled: debounced.length >= 2,
    staleTime: 2 * 60_000,
  });

  const products = debounced === normalized ? (data?.products ?? []) : [];
  const searching = normalized.length >= 2 && (debounced !== normalized || isFetching);
  const listId = `${id}-results`;

  return (
    <div
      className={cn("relative min-w-0 flex-1", className)}
      onBlur={(event) => {
        if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
          setResultsOpen(false);
          setActiveIndex(-1);
        }
      }}
    >
      <Input
        ref={inputRef}
        id={id}
        value={value}
        onChange={(event) => onChange(event.target.value)}
        onFocus={() => normalized.length >= 2 && setResultsOpen(true)}
        onKeyDown={(event) => {
          if (event.key === "Escape") {
            event.preventDefault();
            event.stopPropagation();
            setResultsOpen(false);
            setActiveIndex(-1);
            onEscape();
            return;
          }
          if (event.key === "ArrowDown" && products.length) {
            event.preventDefault();
            setResultsOpen(true);
            setActiveIndex((current) => Math.min(products.length - 1, current + 1));
            return;
          }
          if (event.key === "ArrowUp" && products.length) {
            event.preventDefault();
            setResultsOpen(true);
            setActiveIndex((current) => Math.max(0, current - 1));
            return;
          }
          if (event.key === "Enter" && activeIndex >= 0 && products[activeIndex]) {
            event.preventDefault();
            onNavigate();
            window.location.assign(siteUrl(products[activeIndex].url));
          }
        }}
        placeholder={placeholder}
        aria-label="Search products"
        role="combobox"
        aria-autocomplete="list"
        aria-expanded={resultsOpen && normalized.length >= 2}
        aria-controls={listId}
        aria-activedescendant={activeIndex >= 0 ? `${id}-result-${activeIndex}` : undefined}
      />

      {resultsOpen && normalized.length >= 2 ? (
        <div
          id={listId}
          role="listbox"
          aria-label="Product suggestions"
          className={cn(
            "absolute left-0 right-0 top-full z-[120] mt-2 max-h-[min(32rem,70vh)] overflow-y-auto rounded-sm border border-border bg-card shadow-xl",
            resultsClassName,
          )}
        >
          {searching ? (
            <div className="flex items-center gap-2 px-4 py-4 text-sm text-muted-foreground">
              <LoaderCircle className="h-4 w-4 animate-spin" aria-hidden="true" />
              Searching…
            </div>
          ) : products.length ? (
            <>
              {products.map((product, index) => (
                <a
                  key={product.id}
                  id={`${id}-result-${index}`}
                  href={siteUrl(product.url)}
                  role="option"
                  aria-selected={activeIndex === index}
                  onMouseEnter={() => setActiveIndex(index)}
                  onClick={onNavigate}
                  className={cn(
                    "flex min-h-20 items-center gap-3 border-b border-border px-3 py-2.5 text-left transition-colors last:border-b-0 hover:bg-secondary focus:bg-secondary focus:outline-none",
                    activeIndex === index && "bg-secondary",
                  )}
                >
                  <img
                    src={product.image_url}
                    alt={product.image_alt}
                    width={64}
                    height={64}
                    loading="eager"
                    className="h-16 w-16 shrink-0 rounded-sm bg-secondary object-cover"
                  />
                  <span className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-medium">{product.name}</span>
                    {product.category ? (
                      <span className="mt-0.5 block truncate text-xs text-muted-foreground">
                        {product.category}
                      </span>
                    ) : null}
                    <span className="mt-1 block text-sm">
                      {product.price_prefix}
                      {formatPrice(product.price, product.currency)}{" "}
                      {priceUnit(product.unit) ? (
                        <span className="text-xs text-muted-foreground">
                          {priceUnit(product.unit)}
                        </span>
                      ) : null}
                    </span>
                  </span>
                </a>
              ))}
              {data?.has_more ? (
                <a
                  href={siteUrl(`/shop/?q=${encodeURIComponent(normalized)}`)}
                  onClick={onNavigate}
                  className="block px-4 py-3 text-center text-sm font-medium text-primary transition-colors hover:bg-secondary focus:bg-secondary focus:outline-none"
                >
                  View all results for “{normalized}”
                </a>
              ) : null}
            </>
          ) : (
            <p className="px-4 py-5 text-sm text-muted-foreground">No products found</p>
          )}
        </div>
      ) : null}
    </div>
  );
}
