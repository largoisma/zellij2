import { createFileRoute, Link } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";

import { Button } from "@/components/ui/button";
import { CatalogHero } from "@/components/site/Catalog";
import { SectionHeading } from "@/components/site/decor";
import { assetUrl } from "@/lib/assets";
import { settingsQuery, str, list } from "@/lib/store";

export const Route = createFileRoute("/story")({
  head: () => ({
    meta: [
      { title: "Our Story | Moroccan Zellij Makers | Ait Manos" },
      {
        name: "description",
        content:
          "We work with maalems in Fez to make zellij the traditional way — hand-cut, hand-glazed and assembled face-down, tile by tile.",
      },
      { property: "og:title", content: "Our Story | Ait Manos" },
      {
        property: "og:description",
        content: "Working with maalems in Fez to make zellij the traditional way.",
      },
    ],
  }),
  component: StoryPage,
});

function StoryPage() {
  const { data: settings } = useQuery(settingsQuery);
  const story = settings?.["story"];
  const craft = settings?.["craft"];
  const steps = list<{ title?: string; body?: string; image?: string }>(craft, "steps");

  return (
    <div>
      <CatalogHero
        eyebrow="Our Story"
        title={str(story, "title", "Made the long way, on purpose")}
        description={str(story, "intro") || undefined}
        image={assetUrl(str(story, "image_url"), "images/craft-cutting.jpg")}
      />

      <div className="container-wide max-w-3xl py-14 lg:py-20">
        <div className="space-y-5 text-[1.05rem] leading-relaxed text-muted-foreground">
          {str(story, "body")
            .split("\n\n")
            .filter(Boolean)
            .map((p, i) => (
              <p key={i}>{p}</p>
            ))}
        </div>
      </div>

      {steps.length ? (
        <section className="border-y border-border bg-secondary">
          <div className="container-wide py-16 lg:py-20">
            <SectionHeading
              eyebrow="The process"
              title={str(craft, "title", "From clay to geometry")}
              description={str(craft, "intro") || undefined}
            />
            <ol className="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
              {steps.map((step, i) => (
                <li key={i} className="surface-card overflow-hidden rounded-sm">
                  {step.image ? (
                    <img
                      src={step.image}
                      alt={step.title ?? ""}
                      loading="lazy"
                      width={800}
                      height={600}
                      className="aspect-[4/3] w-full object-cover"
                    />
                  ) : null}
                  <div className="p-6">
                    <p className="eyebrow">Step {String(i + 1).padStart(2, "0")}</p>
                    <h3 className="mt-2 font-display text-lg">{step.title}</h3>
                    <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                      {step.body}
                    </p>
                  </div>
                </li>
              ))}
            </ol>
          </div>
        </section>
      ) : null}

      <div className="container-wide py-16 text-center lg:py-20">
        <SectionHeading
          eyebrow="Start your project"
          title="Order samples, then order with confidence"
          description="Hold the glaze in your hand before committing to a full order. Samples ship worldwide."
        />
        <div className="mt-8 flex flex-wrap justify-center gap-3">
          <Button asChild size="lg">
            <Link to="/shop">Shop Zellij</Link>
          </Button>
          <Button asChild size="lg" variant="outline">
            <Link to="/custom">Request a custom project</Link>
          </Button>
        </div>
      </div>
    </div>
  );
}
