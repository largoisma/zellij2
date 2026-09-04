revoke all on function public.handle_new_user() from public, anon, authenticated;
revoke all on function public.update_updated_at_column() from public, anon, authenticated;
revoke all on function public.has_role(uuid, public.app_role) from public, anon, authenticated;
revoke all on function public.is_admin() from public, anon;

drop policy "public read products" on public.products;
create policy "anon read published products" on public.products for select to anon using (status = 'published');
create policy "auth read products" on public.products for select to authenticated using (status = 'published' or public.is_admin());

drop policy "public read posts" on public.posts;
create policy "anon read published posts" on public.posts for select to anon using (published);
create policy "auth read posts" on public.posts for select to authenticated using (published or public.is_admin());