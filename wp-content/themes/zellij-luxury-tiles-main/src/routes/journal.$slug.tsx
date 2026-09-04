import { createFileRoute, Link } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";

import { Button } from "@/components/ui/button";
import { postsQuery } from "@/lib/store";

export const Route = createFileRoute("/journal/$slug")({
  head: ({ params }) => {
    const name = params.slug.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
    return {
      meta: [
        { title: `${name} | The Zellij Journal` },
        {
          name: "description",
          content: `${name} — notes on Moroccan zellij design, craft, installation and care from the Ait Manos atelier.`,
        },
        { property: "og:title", content: `${name} | The Zellij Journal` },
        { property: "og:description", content: `${name} — from the Ait Manos atelier.` },
        { property: "og:type", content: "article" },
      ],
    };
  },
  component: JournalPost,
});

function JournalPost() {
  const { slug } = Route.useParams();
  const { data: posts, isLoading } = useQuery(postsQuery);
  const post = (posts ?? []).find((p) => p.slug === slug);

  if (isLoading) {
    return <div className="container-wide py-24 text-center text-muted-foreground">Loading…</div>;
  }
  if (!post) {
    return (
      <div className="container-wide py-24 text-center">
        <h1 className="font-display text-3xl">Article not found</h1>
        <Button asChild className="mt-6">
          <Link to="/journal">Back to the journal</Link>
        </Button>
      </div>
    );
  }

  return (
    <article>
      <header className="container-wide max-w-3xl pt-14 text-center lg:pt-20">
        <p className="eyebrow">{post.category ?? "Journal"}</p>
        <h1 className="mt-3 text-4xl text-balance lg:text-5xl">{post.title}</h1>
        <p className="mt-4 text-sm text-muted-foreground">
          {post.author ? `${post.author} · ` : ""}
          {new Date(post.published_at).toLocaleDateString("en-GB", {
            day: "numeric",
            month: "long",
            year: "numeric",
          })}
        </p>
      </header>

      {post.cover_url ? (
        <div className="container-wide mt-10">
          <img
            src={post.cover_url}
            alt={post.title}
            width={1600}
            height={900}
            className="aspect-[16/9] w-full rounded-sm object-cover"
          />
        </div>
      ) : null}

      <div className="container-wide max-w-3xl py-12 lg:py-16">
        <div className="space-y-5 text-[1.05rem] leading-relaxed text-muted-foreground">
          {(post.body ?? post.excerpt ?? "").split("\n\n").map((p, i) => (
            <p key={i}>{p}</p>
          ))}
        </div>
        <div className="mt-12">
          <Button asChild variant="outline">
            <Link to="/journal">All articles</Link>
          </Button>
        </div>
      </div>
    </article>
  );
}
