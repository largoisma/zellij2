import { useEffect, useRef, useState } from "react";
import { Link, useNavigate } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";
import { Menu, Search, ShoppingBag, User, X, ChevronDown } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Sheet, SheetContent, SheetTrigger, SheetTitle } from "@/components/ui/sheet";
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from "@/components/ui/accordion";
import { useCart } from "@/lib/cart";
import { enabled, menuQuery, settingsQuery, str, type MenuItem } from "@/lib/store";
import { ZellijStar } from "@/components/site/decor";
import { cn } from "@/lib/utils";

export function Header() {
  const { data: settings } = useQuery(settingsQuery);
  const { data: menuItems = [] } = useQuery(menuQuery("primary"));
  const cart = useCart();
  const navigate = useNavigate();
  const [mobileOpen, setMobileOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const [term, setTerm] = useState("");
  const brand = settings?.["brand"];
  const header = settings?.["header"];
  const logoUrl = str(brand, "logo_url");
  const logoAlt = str(brand, "logo_url_alt", str(brand, "name", "Ait Manos"));
  const logoText = str(brand, "logo_text", "AIT MANOS");
  const searchPlaceholder = str(
    header,
    "search_placeholder",
    "Search for a colour, shape or collection…",
  );

  function submitSearch(e: React.FormEvent) {
    e.preventDefault();
    setSearchOpen(false);
    setMobileOpen(false);
    void navigate({ to: "/shop", search: { q: term || undefined } });
  }

  return (
    <header className="sticky top-0 z-50 border-b border-border bg-background/92 backdrop-blur-md">
      {enabled(header, "announcement_enabled", true) ? (
        <p className="bg-accent px-4 py-2 text-center text-[0.7rem] tracking-[0.16em] uppercase text-accent-foreground">
          {str(
            header,
            "announcement_text",
            "Handmade in Fez · Worldwide shipping · Samples from €8",
          )}
        </p>
      ) : null}

      <div className="container-wide flex h-16 items-center justify-between gap-4 lg:h-20">
        <div className="flex items-center gap-2 lg:hidden">
          <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
            <SheetTrigger asChild>
              <Button variant="ghost" size="icon" aria-label="Open menu">
                <Menu className="h-5 w-5" />
              </Button>
            </SheetTrigger>
            <SheetContent side="left" className="w-[min(22rem,88vw)] overflow-y-auto p-0">
              <SheetTitle className="sr-only">Menu</SheetTitle>
              <div className="border-b border-border px-5 py-5">
                <form onSubmit={submitSearch} className="flex gap-2">
                  <Input
                    value={term}
                    onChange={(e) => setTerm(e.target.value)}
                    placeholder={searchPlaceholder}
                    aria-label="Search products"
                  />
                  <Button type="submit" size="icon" aria-label="Search">
                    <Search className="h-4 w-4" />
                  </Button>
                </form>
              </div>
              <nav className="px-5 py-3" aria-label="Mobile navigation">
                <Accordion type="multiple">
                  {menuItems.map((item) =>
                    item.children.length ? (
                      <AccordionItem value={item.id} key={item.id}>
                        <AccordionTrigger className="text-base">{item.title}</AccordionTrigger>
                        <AccordionContent>
                          <MobileMenuItems
                            items={item.children}
                            onNavigate={() => setMobileOpen(false)}
                          />
                        </AccordionContent>
                      </AccordionItem>
                    ) : (
                      <a
                        key={item.id}
                        href={item.url}
                        target={item.target || undefined}
                        onClick={() => setMobileOpen(false)}
                        className="block border-b border-border py-4 text-base"
                      >
                        {item.title}
                      </a>
                    ),
                  )}
                </Accordion>
              </nav>
            </SheetContent>
          </Sheet>
        </div>

        <Link to="/" className="flex items-center gap-2.5" aria-label={`${logoAlt} home`}>
          {logoUrl ? (
            <img src={logoUrl} alt={logoAlt} className="h-9 w-auto object-contain" />
          ) : (
            <>
              <ZellijStar className="h-5 w-5" />
              <span className="font-display text-xl tracking-[0.2em] whitespace-nowrap sm:text-2xl">
                {logoText}
              </span>
            </>
          )}
        </Link>

        <nav className="hidden items-center gap-1 lg:flex" aria-label="Main">
          {menuItems.map((item) =>
            item.children.length ? (
              <DesktopMenu key={item.id} item={item} />
            ) : (
              <a
                key={item.id}
                href={item.url}
                target={item.target || undefined}
                className="rounded-sm px-3 py-2 text-[0.8rem] font-medium tracking-[0.1em] uppercase transition-colors hover:text-primary"
              >
                {item.title}
              </a>
            ),
          )}
        </nav>

        <div className="flex items-center gap-0.5">
          <Button
            variant="ghost"
            size="icon"
            aria-label="Search"
            onClick={() => setSearchOpen((v) => !v)}
          >
            <Search className="h-[1.15rem] w-[1.15rem]" />
          </Button>
          {enabled(header, "account_enabled", true) ? (
            <Button asChild variant="ghost" size="icon" aria-label="Account">
              <a href={str(header, "account_url", "/my-account/")}>
                <User className="h-[1.15rem] w-[1.15rem]" />
              </a>
            </Button>
          ) : null}
          {enabled(header, "cart_enabled", true) ? (
            <Button
              type="button"
              variant="ghost"
              size="icon"
              aria-label="Open your bag"
              aria-controls="mini-cart-drawer"
              aria-expanded={cart.drawerOpen}
              className="relative"
              onClick={cart.openDrawer}
            >
              <ShoppingBag className="h-[1.15rem] w-[1.15rem]" />
              {cart.count > 0 ? (
                <span className="absolute -right-0.5 -top-0.5 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-primary px-1 text-[0.625rem] font-semibold text-primary-foreground">
                  {cart.count}
                </span>
              ) : null}
            </Button>
          ) : null}
        </div>
      </div>

      {searchOpen ? (
        <div className="border-t border-border bg-card">
          <form onSubmit={submitSearch} className="container-wide flex gap-2 py-4">
            <Input
              autoFocus
              value={term}
              onChange={(e) => setTerm(e.target.value)}
              placeholder={searchPlaceholder}
              aria-label="Search products"
            />
            <Button type="submit">Search</Button>
            <Button
              type="button"
              variant="ghost"
              size="icon"
              aria-label="Close search"
              onClick={() => setSearchOpen(false)}
            >
              <X className="h-4 w-4" />
            </Button>
          </form>
        </div>
      ) : null}
    </header>
  );
}

function DesktopMenu({ item }: { item: MenuItem }) {
  const [open, setOpen] = useState(false);
  const containerRef = useRef<HTMLDivElement>(null);
  const closeTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

  function clearCloseTimer() {
    if (closeTimer.current) {
      clearTimeout(closeTimer.current);
      closeTimer.current = null;
    }
  }

  function openMenu() {
    clearCloseTimer();
    setOpen(true);
  }

  function scheduleClose() {
    clearCloseTimer();
    closeTimer.current = setTimeout(() => setOpen(false), 140);
  }

  useEffect(() => () => clearCloseTimer(), []);

  const menuId = `desktop-menu-${item.id}`;

  return (
    <div
      ref={containerRef}
      className="relative"
      onMouseEnter={openMenu}
      onMouseLeave={scheduleClose}
      onFocus={openMenu}
      onBlur={(event) => {
        if (!containerRef.current?.contains(event.relatedTarget as Node | null)) scheduleClose();
      }}
      onKeyDown={(event) => {
        if (event.key === "Escape") {
          clearCloseTimer();
          setOpen(false);
        }
      }}
    >
      <button
        type="button"
        onClick={() => {
          clearCloseTimer();
          setOpen((value) => !value);
        }}
        aria-haspopup="true"
        aria-controls={menuId}
        aria-expanded={open}
        className="flex items-center gap-1 rounded-sm px-3 py-2 text-[0.8rem] font-medium tracking-[0.1em] uppercase transition-colors hover:text-primary"
      >
        {item.title}
        <ChevronDown className={cn("h-3.5 w-3.5 transition-transform", open && "rotate-180")} />
      </button>
      {open ? (
        <div
          id={menuId}
          className="absolute left-1/2 top-full -translate-x-1/2 pt-2"
          onMouseEnter={openMenu}
          onMouseLeave={scheduleClose}
        >
          <DesktopMenuPanel item={item} onNavigate={() => setOpen(false)} />
        </div>
      ) : null}
    </div>
  );
}

function DesktopMenuPanel({ item, onNavigate }: { item: MenuItem; onNavigate: () => void }) {
  const groups = item.children.filter((child) => child.children.length > 0);
  const directItems = item.children.filter((child) => child.children.length === 0);
  const hasSwatches = directItems.some((child) => Boolean(child.hex));

  if (groups.length) {
    return (
      <div
        className={cn(
          "surface-card animate-in fade-in-0 slide-in-from-top-1 rounded-sm border border-border bg-card p-6 duration-150",
          groups.length > 1 ? "grid min-w-[38rem] grid-cols-2 gap-x-14" : "min-w-[19rem]",
        )}
      >
        {groups.map((group) => (
          <div key={group.id}>
            <p className="text-[0.65rem] font-semibold tracking-[0.18em] uppercase text-muted-foreground">
              {group.title}
            </p>
            <div className="mt-3.5 space-y-0.5">
              {group.children.map((child) => (
                <DesktopMenuLink key={child.id} item={child} onNavigate={onNavigate} />
              ))}
            </div>
          </div>
        ))}
      </div>
    );
  }

  return (
    <div
      className={cn(
        "surface-card animate-in fade-in-0 slide-in-from-top-1 grid min-w-[17rem] gap-x-8 gap-y-0.5 rounded-sm border border-border bg-card p-5 duration-150",
        !hasSwatches && directItems.length > 8 && "min-w-[34rem] grid-cols-2",
      )}
    >
      {directItems.map((child) => (
        <DesktopMenuLink
          key={child.id}
          item={child}
          onNavigate={onNavigate}
          showSwatch={hasSwatches}
        />
      ))}
    </div>
  );
}

function DesktopMenuLink({
  item,
  onNavigate,
  showSwatch = false,
}: {
  item: MenuItem;
  onNavigate: () => void;
  showSwatch?: boolean;
}) {
  return (
    <a
      href={item.url}
      target={item.target || undefined}
      onClick={onNavigate}
      className="flex items-center gap-3 py-1.5 text-[0.9rem] whitespace-nowrap transition-colors hover:text-primary"
    >
      {showSwatch ? (
        <span
          className="h-3.5 w-3.5 shrink-0 rounded-full border border-foreground/15"
          style={{ backgroundColor: item.hex || "transparent" }}
          aria-hidden="true"
        />
      ) : null}
      {item.title}
    </a>
  );
}

function MobileMenuItems({
  items,
  onNavigate,
  depth = 0,
}: {
  items: MenuItem[];
  onNavigate: () => void;
  depth?: number;
}) {
  return (
    <ul className={cn("space-y-1 pb-1", depth > 0 && "border-l border-border pl-3")}>
      {items.map((item) => (
        <li key={item.id}>
          {item.children.length ? (
            <div className="py-2">
              <p className="text-[0.65rem] font-semibold tracking-[0.16em] uppercase text-muted-foreground">
                {item.title}
              </p>
              <div className="mt-2">
                <MobileMenuItems items={item.children} onNavigate={onNavigate} depth={depth + 1} />
              </div>
            </div>
          ) : (
            <a
              href={item.url}
              target={item.target || undefined}
              onClick={onNavigate}
              className="block py-2 text-[0.95rem] text-muted-foreground transition-colors hover:text-primary"
            >
              {item.title}
            </a>
          )}
        </li>
      ))}
    </ul>
  );
}
