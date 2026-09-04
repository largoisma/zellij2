import { createFileRoute, Link } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";

import { CatalogHero } from "@/components/site/Catalog";
import { ProductCard } from "@/components/site/ProductCard";
import { assetUrl } from "@/lib/assets";
import { projectsQuery, productsQuery, taxonomiesQuery } from "@/lib/store";

export const Route = createFileRoute("/inspiration")({
  head: () => ({
    meta: [
      { title: "Zellij Inspiration & Projects | Ait Manos" },
      {
        name: "description",
        content:
          "Kitchens, bathrooms, riads and restaurants finished in handmade Moroccan zellij — with the exact tiles used in each project.",
      },
      { property: "og:title", content: "Zellij Inspiration & Projects | Ait Manos" },
      {
        property: "og:description",
        content: "Real interiors finished in handmade Moroccan zellij.",
      },
    ],
  }),
  component: InspirationPage,
});

function InspirationPage() {
  const { data: projects } = useQuery(projectsQuery);
  const { data: products } = useQuery(productsQuery);
  const { data: taxonomies } = useQuery(taxonomiesQuery);

  return (
    <div>
      <CatalogHero
        eyebrow="Shop the look"
        title="Inspiration"
        description="Projects finished in our zellij, from a Lisbon kitchen to a Fez riad courtyard. Every project lists the tiles used."
      />
      <div className="container-wide space-y-20 py-14 lg:py-20">
        {(projects ?? []).map((project, index) => {
          const used = (products ?? []).filter((p) => project.product_ids.includes(p.id));
          return (
            <article key={project.id}>
              <div
                className={`grid items-center gap-8 lg:grid-cols-2 lg:gap-14 ${
                  index % 2 ? "lg:[&>*:first-child]:order-2" : ""
                }`}
              >
                <div className="overflow-hidden rounded-sm bg-secondary">
                  <img
                    src={assetUrl(project.image_url, "images/insp-kitchen.jpg")}
                    alt={project.image_alt || project.title}
                    loading="lazy"
                    width={1200}
                    height={900}
                    className="aspect-[4/3] w-full object-cover"
                  />
                </div>
                <div>
                  {project.location ? <p className="eyebrow">{project.location}</p> : null}
                  <h2 className="mt-3 font-display text-3xl">{project.title}</h2>
                  {project.description ? (
                    <p className="mt-4 leading-relaxed text-muted-foreground">
                      {project.description}
                    </p>
                  ) : null}
                  {project.gallery.length ? (
                    <div className="mt-6 grid grid-cols-3 gap-3">
                      {project.gallery.slice(0, 3).map((src) => (
                        <img
                          key={src}
                          src={src}
                          alt=""
                          loading="lazy"
                          width={400}
                          height={400}
                          className="aspect-square w-full rounded-sm object-cover"
                        />
                      ))}
                    </div>
                  ) : null}
                </div>
              </div>

              {used.length ? (
                <div className="mt-10">
                  <p className="eyebrow">Zellij used in this project</p>
                  <div className="mt-6 grid grid-cols-1 gap-x-6 gap-y-10 min-[26rem]:grid-cols-2 lg:grid-cols-3">
                    {used.map((p) => (
                      <ProductCard key={p.id} product={p} taxonomies={taxonomies ?? []} />
                    ))}
                  </div>
                </div>
              ) : null}
            </article>
          );
        })}

        <div className="text-center">
          <Link to="/shop" className="eyebrow border-b border-primary pb-1 text-primary">
            Shop all Zellij
          </Link>
        </div>
      </div>
    </div>
  );
}
