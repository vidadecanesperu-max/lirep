-- QA283 SuperAdmin: inventory read-only and server-side authorization.
-- No changes to complaints, WordPress, RLS or existing owner membership.
create or replace function public.lirep_owner_support_inventory()
returns jsonb
language plpgsql stable security definer
set search_path = ''
as $$
declare v_result jsonb;
begin
  if auth.uid() is null or not public.lirep_admin_is_owner() then
    raise exception 'ACCESS_DENIED' using errcode = '42501';
  end if;
  select coalesce(jsonb_agg(
     jsonb_build_object(
       'id',o.id, 'name',o.legal_name,'trade_name',o.trade_name,
       'prefix',o.public_prefix,'active',o.active,
       'domains',coalesce((select jsonb_agg(jsonb_build_object('hostname',d.hostname,'active',d.active) order by d.hostname)
                          from public.organization_domains d where d.organization_id=o.id),'[]'::jsonb),
       'members_count',(select count(*) from public.lirep_admin_memberships m where m.organization_id=o.id and m.active),
       'created_at',o.created_at
     ) order by o.legal_name),'[]'::jsonb)
  into v_result from public.organizations o;
  return v_result;
end $$;
revoke all on function public.lirep_owner_support_inventory() from public,anon;
grant execute on function public.lirep_owner_support_inventory() to authenticated;
comment on function public.lirep_owner_support_inventory() is 'QA283 read-only platform owner inventory. Client cannot self-assign ownership; returns no complaint personal data or authentication credentials.';
