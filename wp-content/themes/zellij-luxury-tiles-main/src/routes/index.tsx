import { createFileRoute } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";

import { Button } from "@/components/ui/button";
import { ProductGrid } from "@/components/site/Catalog";
import { SectionHeading, ZellijDivider } from "@/components/site/decor";
import { assetUrl } from "@/lib/assets";
import { siteUrl } from "@/lib/wp-api";
import {
  settingsQuery,
  taxonomiesQuery,
  productsQuery,
  testimonialsQuery,
  enabled,
  str,
  list,
} from "@/lib/store";

export const Route = createFileRoute("/")({
  head: () => ({
    meta: [
      { title: "Kasbah | Handmade Moroccan Zellij & Zellige Tiles" },
      {
        name: "description",
        content:
          "Explore handmade Moroccan zellij tiles by colour, shape, size, finish and mosaic pattern.",
      },
      { property: "og:title", content: "Kasbah | Handmade Moroccan Zellij Tiles" },
      {
        property: "og:description",
        content: "Hand-cut, hand-glazed zellij from Fez. Shop colours, shapes and mosaic patterns.",
      },
    ],
  }),
  component: Index,
});

function Index() {
  const { data: settings } = useQuery(settingsQuery);
  const { data: taxonomies = [] } = useQuery(taxonomiesQuery);
  const { data: products = [] } = useQuery(productsQuery);
  const { data: testimonials = [] } = useQuery(testimonialsQuery);

  const hero = settings?.["hero"];
  const why = settings?.["why"];
  const custom = settings?.["custom"];
  const craft = settings?.["craft"];
  const categoriesSection = settings?.["categories_section"];
  const featuredProductsSection = settings?.["featured_products"];
  const testimonialSettings = settings?.["testimonials"];

  const categoryLimit = Number(str(categoriesSection, "limit", "6")) || 6;
  const allCategories = taxonomies.filter((t) => t.type === "category");
  const selectedCategories = allCategories.filter((category) => category.featured);
  const categories = (selectedCategories.length ? selectedCategories : allCategories).slice(
    0,
    categoryLimit,
  );
  const productLimit = Number(str(featuredProductsSection, "limit", "6")) || 6;
  const featured = products.filter((p) => p.featured).slice(0, productLimit);
  const shown = featured.length ? featured : products.slice(0, productLimit);
  const whyItems = list<Record<string, unknown>>(why, "items").filter((item) =>
    enabled(item, "enabled", true),
  );

  return (
    <div>
      {enabled(hero, "enabled", true) ? (
        <section className="relative border-b border-border">
          <div className="absolute inset-0">
            <img
              src={assetUrl(str(hero, "image_url"), "images/cat-square.jpg")}
              alt={str(hero, "image_url_alt")}
              fetchPriority="high"
              decoding="async"
              className="h-full w-full object-cover"
            />
            <div className="absolute inset-0 bg-background/70" />
          </div>
          <div className="container-wide relative py-24 text-center lg:py-32">
            <p className="eyebrow">{str(hero, "eyebrow", "Handmade in Fez, Morocco")}</p>
            <h1 className="mx-auto mt-4 max-w-3xl text-4xl text-balance lg:text-6xl">
              {str(hero, "headline", "Authentic Moroccan Zellij, Made by Hand")}
            </h1>
            <p className="mx-auto mt-5 max-w-2xl text-[1.05rem] leading-relaxed text-muted-foreground">
              {str(hero, "subheadline")}
            </p>
            <div className="mt-8 flex flex-wrap justify-center gap-3">
              <Button asChild size="lg">
                <a href={siteUrl(str(hero, "primary_href", "/shop"))}>
                  {str(hero, "primary_label", "Shop Zellij")}
                </a>
              </Button>
              <Button asChild size="lg" variant="outline">
                <a href={siteUrl(str(hero, "secondary_href", "/collections"))}>
                  {str(hero, "secondary_label", "Explore Collections")}
                </a>
              </Button>
            </div>
          </div>
        </section>
      ) : null}

      {enabled(categoriesSection, "enabled", true) && categories.length ? (
        <section className="container-wide py-16 lg:py-20">
          <SectionHeading
            eyebrow={str(categoriesSection, "eyebrow", "Shop by shape")}
            title={str(categoriesSection, "title", "Formats & Categories")}
          />
          <div className="grid grid-cols-2 gap-5 pt-10 lg:grid-cols-3">
            {categories.map((c) => (
              <a
                key={c.id}
                href={siteUrl(c.url)}
                className="group block overflow-hidden rounded-sm border border-border bg-card"
              >
                <div className="aspect-[4/3] overflow-hidden">
                  <img
                    src={assetUrl(c.image_url, "images/cat-square.jpg")}
                    alt={c.image_alt || c.name}
                    loading="lazy"
                    decoding="async"
                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                  />
                </div>
                <div className="p-4">
                  <h3 className="text-lg">{c.name}</h3>
                  {c.description ? (
                    <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">
                      {c.description}
                    </p>
                  ) : null}
                </div>
              </a>
            ))}
          </div>
        </section>
      ) : null}

      {enabled(featuredProductsSection, "enabled", true) ? (
        <section className="border-y border-border bg-secondary">
          <div className="container-wide py-16 lg:py-20">
            <SectionHeading
              eyebrow={str(featuredProductsSection, "eyebrow", "The Collection")}
              title={str(featuredProductsSection, "title", "Featured Zellij")}
            />
            <ProductGrid products={shown} taxonomies={taxonomies} />
            <div className="mt-12 text-center">
              <Button asChild variant="outline">
                <a href={siteUrl(str(featuredProductsSection, "button_url", "/shop"))}>
                  {str(featuredProductsSection, "button_label", "View all zellij")}
                </a>
              </Button>
            </div>
          </div>
        </section>
      ) : null}

      {enabled(craft, "enabled", true) ? (
        <section className="container-wide py-16 lg:py-20">
          <div className="grid items-center gap-10 lg:grid-cols-2">
            <div className="overflow-hidden rounded-sm">
              <img
                src={assetUrl(str(craft, "image_1"), "images/craft-cutting.jpg")}
                alt={str(craft, "image_1_alt", "Zellij being hand-cut in Fez")}
                loading="lazy"
                decoding="async"
                className="h-full w-full object-cover"
              />
            </div>
            <div>
              <p className="eyebrow">{str(craft, "eyebrow", "Craftsmanship")}</p>
              <h2 className="mt-3 text-3xl lg:text-4xl">
                {str(craft, "title", "From clay to geometry")}
              </h2>
              <p className="mt-4 leading-relaxed text-muted-foreground">{str(craft, "body")}</p>
              <div className="mt-6">
                <Button asChild variant="outline">
                  <a href={siteUrl(str(craft, "button_url", "/story"))}>
                    {str(craft, "button_label", "Our story")}
                  </a>
                </Button>
              </div>
            </div>
          </div>
        </section>
      ) : null}

      {enabled(why, "enabled", true) && whyItems.length ? (
        <section className="border-y border-border bg-secondary">
          <div className="container-wide py-16 lg:py-20">
            <SectionHeading
              eyebrow={str(why, "eyebrow", "Why Kasbah")}
              title={str(why, "title", "Why our Zellij")}
            />
            <div className="grid gap-8 pt-10 sm:grid-cols-2 lg:grid-cols-3">
              {whyItems.map((item, i) => (
                <div key={i}>
                  <h3 className="text-lg">{item.title}</h3>
                  <p className="mt-2 text-sm leading-relaxed text-muted-foreground">{item.text}</p>
                </div>
              ))}
            </div>
          </div>
        </section>
      ) : null}

      {enabled(custom, "enabled", true) ? (
        <section className="container-wide py-16 lg:py-20">
          <div className="grid items-center gap-10 lg:grid-cols-2">
            <div>
              <h2 className="text-3xl lg:text-4xl">
                {str(custom, "title", "Custom Zellij for larger projects")}
              </h2>
              <p className="mt-4 leading-relaxed text-muted-foreground">{str(custom, "body")}</p>
              <div className="mt-6">
                <Button asChild>
                  <a href={siteUrl(str(custom, "cta_href", "/custom"))}>
                    {str(custom, "cta_label", "Request a Custom Project")}
                  </a>
                </Button>
              </div>
            </div>
            <div className="overflow-hidden rounded-sm">
              <img
                src={assetUrl(str(custom, "image_url"), "images/insp-kitchen.jpg")}
                alt={str(custom, "image_url_alt", "Custom zellij project")}
                loading="lazy"
                decoding="async"
                className="h-full w-full object-cover"
              />
            </div>
          </div>
        </section>
      ) : null}

      {enabled(testimonialSettings, "enabled", true) && testimonials.length ? (
        <section className="border-t border-border bg-secondary">
          <div className="container-wide py-16 lg:py-20">
            <ZellijDivider />
            <div className="grid gap-8 pt-10 lg:grid-cols-3">
              {testimonials.slice(0, 3).map((t) => (
                <blockquote key={t.id} className="surface-card p-6">
                  <p className="leading-relaxed text-muted-foreground">“{t.quote}”</p>
                  <footer className="mt-4 text-sm">
                    <span className="font-medium">{t.author}</span>
                    {t.role ? <span className="text-muted-foreground"> · {t.role}</span> : null}
                  </footer>
                </blockquote>
              ))}
            </div>
          </div>
        </section>
      ) : null}
    </div>
  );
}
