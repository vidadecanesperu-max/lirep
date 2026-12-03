-- QA288 FIX: pgcrypto is installed under "extensions", not pg_catalog.
-- Preserve SECURITY DEFINER with an empty search_path; qualify the trusted function.
-- No table, client, plugin, complaint or RLS changes.
create or replace function public.lirep_remote_owner_pair(p_organization_id uuid,p_hostname text)
returns jsonb language plpgsql security definer set search_path=''
as $$
declare v_code text; v_host text; v_id uuid;
begin
 if auth.uid() is null or not public.lirep_admin_is_owner() then
   raise exception 'ACCESS_DENIED' using errcode='42501';
 end if;
 v_host:=lower(trim(p_hostname));
 if not exists(select 1 from public.organization_domains d
   join public.organizations o on o.id=d.organization_id
   where d.organization_id=p_organization_id and d.active and o.active
   and lower(d.hostname)=v_host)
 then raise exception 'DOMAIN_NOT_ACTIVE_OR_UNREGISTERED' using errcode='22023';end if;
 delete from public.lirep_remote_pairing
   where organization_id=p_organization_id and hostname=v_host and used_at is null;
 v_code:=encode(extensions.gen_random_bytes(32),'hex');
 insert into public.lirep_remote_pairing(organization_id,hostname,code_hash,created_by)
 values(p_organization_id,v_host,encode(sha256(convert_to(v_code,'UTF8')),'hex'),auth.uid())
 returning id into v_id;
 insert into public.lirep_remote_audit(organization_id,hostname,action,actor)
 values(p_organization_id,v_host,'PAIRING_CREATED',auth.uid()::text);
 return jsonb_build_object('code',v_code,'hostname',v_host,'expires_in_seconds',900);
end $$;
