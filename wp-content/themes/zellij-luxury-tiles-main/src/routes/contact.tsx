import { useState } from "react";
import { createFileRoute } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";
import { toast } from "sonner";

import { CatalogHero } from "@/components/site/Catalog";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { settingsQuery, str } from "@/lib/store";
import { apiPost } from "@/lib/wp-api";

export const Route = createFileRoute("/contact")({
  head: () => ({
    meta: [
      { title: "Contact Kasbah | Handmade Moroccan Zellij" },
      {
        name: "description",
        content:
          "Talk to our studio in Fez about zellij samples, quantities, lead times and shipping for your project.",
      },
      { property: "og:title", content: "Contact Kasbah" },
      {
        property: "og:description",
        content: "Samples, quotes and project advice from our Fez studio.",
      },
    ],
  }),
  component: ContactPage,
});

function ContactPage() {
  const { data: settings } = useQuery(settingsQuery);
  const contact = settings?.["contact"];
  const address = str(contact, "address");
  const email = str(contact, "email");
  const phone = str(contact, "phone");
  const hours = str(contact, "hours");
  const hasStudioDetails = Boolean(address || email || phone || hours);
  const [busy, setBusy] = useState(false);

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    const data = new FormData(form);
    setBusy(true);
    try {
      await apiPost("inquiries", {
        kind: "contact",
        name: String(data.get("name") ?? ""),
        email: String(data.get("email") ?? ""),
        phone: String(data.get("phone") ?? "") || null,
        country: String(data.get("country") ?? "") || null,
        message: String(data.get("message") ?? "") || null,
      });
    } catch {
      setBusy(false);
      toast.error("Could not send your message. Please try again.");
      return;
    }
    setBusy(false);
    form.reset();
    toast.success("Thank you — we'll reply within one business day.");
  }

  return (
    <div>
      <CatalogHero
        eyebrow="Get in touch"
        title="Contact the studio"
        description="Tell us about your project and we'll advise on formats, glazes, quantities and lead times."
      />
      <div
        className={`container-wide grid gap-12 py-14 lg:py-20 ${hasStudioDetails ? "lg:grid-cols-[1.2fr_1fr]" : "max-w-3xl"}`}
      >
        <form onSubmit={submit} className="space-y-5">
          <div className="grid gap-5 sm:grid-cols-2">
            <div className="space-y-2">
              <Label htmlFor="name">Name</Label>
              <Input id="name" name="name" required />
            </div>
            <div className="space-y-2">
              <Label htmlFor="email">Email</Label>
              <Input id="email" name="email" type="email" required />
            </div>
            <div className="space-y-2">
              <Label htmlFor="phone">Phone</Label>
              <Input id="phone" name="phone" />
            </div>
            <div className="space-y-2">
              <Label htmlFor="country">Country</Label>
              <Input id="country" name="country" />
            </div>
          </div>
          <div className="space-y-2">
            <Label htmlFor="message">Your project</Label>
            <Textarea id="message" name="message" rows={6} required />
          </div>
          <Button type="submit" disabled={busy}>
            {busy ? "Sending…" : "Send message"}
          </Button>
        </form>

        {hasStudioDetails ? (
          <aside className="surface-card space-y-4 p-7 text-sm text-muted-foreground">
            <p className="eyebrow">Studio</p>
            {address ? <p>{address}</p> : null}
            {email ? (
              <p>
                <a className="hover:text-primary" href={`mailto:${email}`}>
                  {email}
                </a>
              </p>
            ) : null}
            {phone ? (
              <p>
                <a className="hover:text-primary" href={`tel:${phone}`}>
                  {phone}
                </a>
              </p>
            ) : null}
            {hours ? <p>{hours}</p> : null}
          </aside>
        ) : null}
      </div>
    </div>
  );
}
