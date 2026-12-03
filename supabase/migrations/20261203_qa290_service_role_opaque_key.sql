-- LIREP QA290: modern Supabase sb_secret API key does not provide legacy
-- request.jwt.claim.role; PostgREST switches role to service_role instead.
-- Maintain service_role-only EXECUTE grants and SECURITY DEFINER isolation.
-- Only replace the single role guard in three existing functions; all other
-- statements, signatures, grants and business records remain unchanged.
DO $qa290$
DECLARE
  signature text;
  definition text;
  previous_guard text := 'current_setting(''request.jwt.claim.role'',true) is distinct from ''service_role''';
  updated_guard text := 'current_setting(''role'',true) is distinct from ''service_role''';
BEGIN
  FOREACH signature IN ARRAY ARRAY[
    'public.lirep_remote_claim(text,text,text,text)',
    'public.lirep_remote_heartbeat(text,text,text)',
    'public.lirep_remote_client_revoke(text,text)'
  ]
  LOOP
    SELECT pg_get_functiondef(to_regprocedure(signature)) INTO definition;
    IF definition IS NULL OR strpos(definition, previous_guard)=0 THEN
      RAISE EXCEPTION 'QA290_UNEXPECTED_FUNCTION_BODY: %', signature;
    END IF;
    EXECUTE replace(definition, previous_guard, updated_guard);
    IF pg_get_functiondef(to_regprocedure(signature)) NOT LIKE '%current_setting(''role'',true) is distinct from ''service_role''%' THEN
      RAISE EXCEPTION 'QA290_ROLE_GUARD_NOT_APPLIED: %', signature;
    END IF;
  END LOOP;
END
$qa290$;
-- The original service-only permissions must remain unchanged.
DO $qa290_grants$
DECLARE signature text;
BEGIN
 FOREACH signature IN ARRAY ARRAY[
  'public.lirep_remote_claim(text,text,text,text)',
  'public.lirep_remote_heartbeat(text,text,text)',
  'public.lirep_remote_client_revoke(text,text)'
 ]
 LOOP
  IF has_function_privilege('anon',signature,'EXECUTE')
     OR has_function_privilege('authenticated',signature,'EXECUTE')
     OR NOT has_function_privilege('service_role',signature,'EXECUTE')
  THEN RAISE EXCEPTION 'QA290_SERVICE_GRANTS_CHANGED: %',signature;
  END IF;
 END LOOP;
END
$qa290_grants$;
