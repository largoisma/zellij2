import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { toast } from "sonner";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { menuQuery, settingsQuery, str, type MenuItem } from "@/lib/store";
import { apiPost, siteUrl } from "@/lib/wp-api";
import { ZellijStar } from "@/components/site/decor";

export function Footer() {
  const { data: settings } = useQuery(settingsQuery);
  const { data: shopMenu = [] } = useQuery(menuQuery("footer_shop"));
  const { data: collectionsMenu = [] } = useQuery(menuQuery("footer_collections"));
  const { data: informationMenu = [] } = useQuery(menuQuery("footer_info"));
  const contact = settings?.["contact"];
  const social = settings?.["social"];
  const footer = settings?.["footer"];
  const brand = settings?.["brand"];
  const logoUrl = str(brand, "logo_url");
  const logoAlt = str(brand, "logo_url_alt", str(brand, "name", "Kasbah"));
  const contactAddress = str(contact, "address");
  const contactEmail = str(contact, "email");
  const contactPhone = str(contact, "phone");

  return (
    <footer className="mt-24 border-t border-border bg-secondary">
      <div className="container-wide grid gap-12 py-16 sm:grid-cols-2 lg:grid-cols-5 lg:py-20">
        <div className="lg:col-span-2">
          <div className="flex items-center gap-2.5">
            {logoUrl ? (
              <img src={logoUrl} alt={logoAlt} className="h-9 w-auto object-contain" />
            ) : (
              <>
                <ZellijStar className="h-5 w-5" />
                <span className="font-display text-xl tracking-[0.2em]">
                  {str(brand, "logo_text", "KASBAH")}
                </span>
              </>
            )}
          </div>
          <p className="mt-5 max-w-sm text-sm leading-relaxed text-muted-foreground">
            {str(footer, "about")}
          </p>
          {contactAddress || contactEmail || contactPhone ? (
            <address className="mt-6 space-y-1 text-sm not-italic text-muted-foreground">
              {contactAddress ? <p>{contactAddress}</p> : null}
              {contactEmail ? (
                <p>
                  <a href={`mailto:${contactEmail}`} className="hover:text-primary">
                    {contactEmail}
                  </a>
                </p>
              ) : null}
              {contactPhone ? (
                <p>
                  <a href={`tel:${contactPhone}`} className="hover:text-primary">
                    {contactPhone}
                  </a>
                </p>
              ) : null}
            </address>
          ) : null}
          <div className="mt-6 flex flex-wrap gap-4 text-sm">
            {(
              [
                ["Instagram", str(social, "instagram")],
                ["Pinterest", str(social, "pinterest")],
                ["Facebook", str(social, "facebook")],
                ["LinkedIn", str(social, "linkedin")],
              ] as const
            )
              .filter(([, href]) => href)
              .map(([label, href]) => (
                <a
                  key={label}
                  href={href}
                  target="_blank"
                  rel="noreferrer noopener"
                  className="text-muted-foreground transition-colors hover:text-primary"
                >
                  {label}
                </a>
              ))}
          </div>
        </div>

        <FooterMenu title={str(footer, "shop_menu_title", "Shop")} items={shopMenu} />
        <FooterMenu
          title={str(footer, "collections_menu_title", "Collections")}
          items={collectionsMenu}
        />
        <FooterMenu
          title={str(footer, "information_menu_title", "Information")}
          items={informationMenu}
        />
      </div>

      <div className="border-t border-border">
        <div className="container-wide flex flex-col gap-6 py-8 lg:flex-row lg:items-center lg:justify-between">
          <NewsletterInline settings={settings?.["newsletter"]} />
          <div className="flex flex-col gap-2 text-xs text-muted-foreground lg:items-end">
            <p>{str(footer, "payment_note")}</p>
            <p>{str(footer, "copyright")}</p>
          </div>
        </div>
      </div>
    </footer>
  );
}

function FooterMenu({ title, items }: { title: string; items: MenuItem[] }) {
  return (
    <div>
      <p className="eyebrow">{title}</p>
      <ul className="mt-5 space-y-2.5 text-sm">
        {items.map((item) => (
          <li key={item.id}>
            <a
              href={siteUrl(item.url)}
              target={item.target || undefined}
              className="text-muted-foreground transition-colors hover:text-primary"
            >
              {item.title}
            </a>
          </li>
        ))}
      </ul>
    </div>
  );
}

function NewsletterInline({ settings }: { settings: Record<string, unknown> | undefined }) {
  const [email, setEmail] = useState("");
  const [busy, setBusy] = useState(false);

  async function subscribe(e: React.FormEvent) {
    e.preventDefault();
    if (!email) return;
    setBusy(true);
    try {
      await apiPost("subscribers", { email });
    } catch {
      setBusy(false);
      toast.error("Could not subscribe. Please try again.");
      return;
    }
    setBusy(false);
    setEmail("");
    toast.success("Thank you — you're on the list.");
  }

  return (
    <form onSubmit={subscribe} className="flex w-full max-w-md gap-2">
      <Input
        type="email"
        required
        value={email}
        onChange={(e) => setEmail(e.target.value)}
        placeholder={str(settings, "placeholder", "Your email")}
        aria-label="Email address for newsletter"
      />
      <Button type="submit" variant="outline" disabled={busy}>
        {str(settings, "button_label", "Subscribe")}
      </Button>
    </form>
  );
}
