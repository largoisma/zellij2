import { useEffect, useRef, useState } from "react";
import { Link, useNavigate } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";
import { Heart, Menu, Search, ShoppingBag, User, X, ChevronDown } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Sheet, SheetClose, SheetContent, SheetTrigger, SheetTitle } from "@/components/ui/sheet";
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
import { siteUrl } from "@/lib/wp-api";
import { useWishlist } from "@/lib/wishlist";
import { LiveProductSearch } from "@/components/site/LiveProductSearch";

const DESKTOP_MENU_EVENT = "zellij:desktop-menu-open";

function closeDesktopMenus() {
  document.dispatchEvent(new CustomEvent(DESKTOP_MENU_EVENT, { detail: "" }));
}

export function Header() {
  const { data: settings } = useQuery(settingsQuery);
  const { data: menuItems = [] } = useQuery(menuQuery("primary"));
  const cart = useCart();
  const wishlist = useWishlist();
  const navigate = useNavigate();
  const [mobileOpen, setMobileOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const [term, setTerm] = useState("");
  const searchInputRef = useRef<HTMLInputElement>(null);
  const brand = settings?.["brand"];
  const header = settings?.["header"];
  const logoUrl = str(brand, "logo_url");
  const logoAlt = str(brand, "logo_url_alt", str(brand, "name", "Kasbah"));
  const logoText = str(brand, "logo_text", "KASBAH");
  const searchPlaceholder = str(
    header,
    "search_placeholder",
    "Search for a colour, shape or collection…",
  );

  useEffect(() => {
    if (!searchOpen) return;
    function closeOnEscape(event: KeyboardEvent) {
      if (event.key === "Escape") closeSearch();
    }
    document.addEventListener("keydown", closeOnEscape);
    return () => document.removeEventListener("keydown", closeOnEscape);
  }, [searchOpen]);

  useEffect(() => {
    if (!searchOpen) return;
    const focusTimer = window.setTimeout(() => searchInputRef.current?.focus(), 120);
    return () => window.clearTimeout(focusTimer);
  }, [searchOpen]);

  useEffect(() => {
    if (!cart.drawerOpen) return;
    setSearchOpen(false);
    setMobileOpen(false);
    setTerm("");
  }, [cart.drawerOpen]);

  function closeSearch() {
    setSearchOpen(false);
    setTerm("");
  }

  function closeSearchInterfaces() {
    setSearchOpen(false);
    setMobileOpen(false);
    setTerm("");
  }

  function toggleSearch() {
    if (searchOpen) {
      closeSearch();
      return;
    }

    cart.closeDrawer();
    setMobileOpen(false);
    closeDesktopMenus();
    setSearchOpen(true);
  }

  function changeMobileMenu(open: boolean) {
    if (open) {
      setSearchOpen(false);
      cart.closeDrawer();
      closeDesktopMenus();
    }
    setMobileOpen(open);
    if (!open) setTerm("");
  }

  function submitSearch(e: React.FormEvent) {
    e.preventDefault();
    const query = term.trim();
    setSearchOpen(false);
    setMobileOpen(false);
    setTerm("");
    void navigate({ to: "/shop", search: { q: query || undefined } });
  }

  return (
    <header className="site-header relative z-50 border-b border-border bg-background/92 backdrop-blur-md sm:sticky sm:top-0">
      {enabled(header, "announcement_enabled", false) ? (
        <p className="bg-accent px-4 py-2 text-center text-[0.7rem] tracking-[0.16em] uppercase text-accent-foreground">
          {str(header, "announcement_text", "")}
        </p>
      ) : null}

      <div className="container-wide flex h-16 items-center justify-between gap-4 max-[430px]:gap-1 max-[430px]:px-2.5 lg:h-20">
        <div className="flex items-center gap-2 min-[1120px]:hidden">
          <Sheet open={mobileOpen} onOpenChange={changeMobileMenu}>
            <SheetTrigger asChild>
              <Button
                variant="ghost"
                size="icon"
                aria-label="Open menu"
                className="max-[430px]:h-8 max-[430px]:w-8"
              >
                <Menu className="h-5 w-5" />
              </Button>
            </SheetTrigger>
            <SheetContent
              side="left"
              className="mobile-menu-sheet w-[min(22rem,88vw)] overflow-y-auto p-0"
              showClose={false}
            >
              <SheetTitle className="sr-only">Menu</SheetTitle>
              <div className="tablet-menu-topbar" aria-hidden="false">
                <SheetClose asChild>
                  <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label="Close tablet menu"
                    className="tablet-menu-close"
                    onClick={() => setTerm("")}
                  >
                    <X className="h-5 w-5" />
                  </Button>
                </SheetClose>
              </div>
              <div className="mobile-menu-search-container border-b border-border">
                <form onSubmit={submitSearch} className="mobile-menu-search-row relative">
                  <LiveProductSearch
                    id="mobile-product-search"
                    value={term}
                    onChange={setTerm}
                    placeholder={searchPlaceholder}
                    onEscape={closeSearchInterfaces}
                    onNavigate={closeSearchInterfaces}
                    className="mobile-menu-live-search"
                    resultsClassName="mobile-menu-search-results"
                  />
                  <Button
                    type="submit"
                    size="icon"
                    aria-label="Search"
                    className="mobile-menu-search-submit"
                  >
                    <Search className="h-4 w-4" />
                  </Button>
                  <SheetClose asChild>
                    <Button
                      type="button"
                      variant="ghost"
                      size="icon"
                      aria-label="Close mobile menu"
                      className="mobile-menu-search-close"
                      onClick={() => setTerm("")}
                    >
                      <X className="h-4 w-4" />
                    </Button>
                  </SheetClose>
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
                        href={siteUrl(item.url)}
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
              <span className="font-display text-xl tracking-[0.2em] whitespace-nowrap max-[430px]:text-base max-[430px]:tracking-[0.12em] sm:text-2xl">
                {logoText}
              </span>
            </>
          )}
        </Link>

        <nav className="hidden items-center gap-1 min-[1120px]:flex" aria-label="Main">
          {menuItems.map((item) =>
            item.children.length ? (
              <DesktopMenu
                key={item.id}
                item={item}
                onActivate={() => {
                  setSearchOpen(false);
                  cart.closeDrawer();
                }}
              />
            ) : (
              <a
                key={item.id}
                href={siteUrl(item.url)}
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
            aria-label={searchOpen ? "Close search" : "Search"}
            aria-expanded={searchOpen}
            aria-controls="header-product-search"
            className="max-[430px]:h-8 max-[430px]:w-8"
            onClick={toggleSearch}
          >
            <Search className="h-[1.15rem] w-[1.15rem]" />
          </Button>
          {enabled(header, "account_enabled", true) ? (
            <Button
              asChild
              variant="ghost"
              size="icon"
              aria-label="Account"
              className="max-[430px]:h-8 max-[430px]:w-8"
            >
              <a href={siteUrl(str(header, "account_url", "/my-account/"))}>
                <User className="h-[1.15rem] w-[1.15rem]" />
              </a>
            </Button>
          ) : null}
          <Button
            asChild
            variant="ghost"
            size="icon"
            aria-label={`Wishlist${wishlist.ids.length ? ` (${wishlist.ids.length})` : ""}`}
            className="relative max-[430px]:h-8 max-[430px]:w-8"
          >
            <Link to="/wishlist">
              <Heart className="h-[1.15rem] w-[1.15rem]" />
              {wishlist.ids.length > 0 ? (
                <span className="absolute right-0 top-0 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-primary px-1 text-[0.625rem] font-semibold text-primary-foreground">
                  {wishlist.ids.length}
                </span>
              ) : null}
            </Link>
          </Button>
          {enabled(header, "cart_enabled", true) ? (
            <Button
              type="button"
              variant="ghost"
              size="icon"
              aria-label="Open your bag"
              aria-controls="mini-cart-drawer"
              aria-expanded={cart.drawerOpen}
              className="relative max-[430px]:h-8 max-[430px]:w-8"
              onClick={() => {
                setSearchOpen(false);
                setMobileOpen(false);
                closeDesktopMenus();
                cart.openDrawer();
              }}
            >
              <ShoppingBag className="h-[1.15rem] w-[1.15rem]" />
              {cart.count > 0 ? (
                <span className="absolute right-0 top-0 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-primary px-1 text-[0.625rem] font-semibold text-primary-foreground">
                  {cart.count}
                </span>
              ) : null}
            </Button>
          ) : null}
        </div>
      </div>

      {searchOpen ? (
        <div id="header-product-search" className="border-t border-border bg-card">
          <form
            onSubmit={submitSearch}
            className="desktop-search-form container-wide flex gap-2 py-4"
          >
            <LiveProductSearch
              id="desktop-product-search"
              value={term}
              onChange={setTerm}
              placeholder={searchPlaceholder}
              inputRef={searchInputRef}
              onEscape={closeSearch}
              onNavigate={closeSearchInterfaces}
            />
            <Button type="submit">Search</Button>
            <Button
              type="button"
              variant="ghost"
              size="icon"
              aria-label="Close search"
              onClick={closeSearch}
            >
              <X className="h-4 w-4" />
            </Button>
          </form>
        </div>
      ) : null}
    </header>
  );
}

function DesktopMenu({ item, onActivate }: { item: MenuItem; onActivate: () => void }) {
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
    document.dispatchEvent(new CustomEvent(DESKTOP_MENU_EVENT, { detail: item.id }));
    onActivate();
    setOpen(true);
  }

  function scheduleClose() {
    clearCloseTimer();
    closeTimer.current = setTimeout(() => setOpen(false), 140);
  }

  useEffect(() => {
    const closeWhenAnotherMenuOpens = (event: Event) => {
      if ((event as CustomEvent<string>).detail !== item.id) {
        clearCloseTimer();
        setOpen(false);
      }
    };
    document.addEventListener(DESKTOP_MENU_EVENT, closeWhenAnotherMenuOpens);
    return () => {
      clearCloseTimer();
      document.removeEventListener(DESKTOP_MENU_EVENT, closeWhenAnotherMenuOpens);
    };
  }, [item.id]);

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
          setOpen(true);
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
      href={siteUrl(item.url)}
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
              href={siteUrl(item.url)}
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
