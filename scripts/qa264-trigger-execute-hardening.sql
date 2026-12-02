-- LIREP QA264 | Differential hardening candidate | 2026-12-02
-- No table writes. Never run on production before independent acceptance.
-- Scope: revoke direct RPC EXECUTE on two SECURITY DEFINER trigger functions.
-- Keep their triggers, ownership, source and execution behavior intact.
-- The public form configuration RPC is deliberately EXCLUDED: legitimate anonymous use.
BEGIN;

DO $qa264$
DECLARE v_count integer;
BEGIN
  SELECT count(*) INTO v_count
  FROM pg_proc p
  JOIN pg_trigger t ON t.tgfoid=p.oid AND NOT t.tgisinternal
  WHERE p.pronamespace='public'::regnamespace
    AND p.proname IN (
      'lirep_official_delivery_status_tracking',
      'lirep_official_response_open_tracking'
    )
    AND p.prosecdef
    AND p.prorettype='trigger'::regtype
    AND t.tgenabled IN ('O','A')
    AND (
      (p.proname='lirep_official_delivery_status_tracking' AND t.tgrelid='public.communication_evidence'::regclass)
      OR
      (p.proname='lirep_official_response_open_tracking' AND t.tgrelid='public.lirep_admin_official_responses'::regclass)
    );
  IF v_count <> 2 THEN
    RAISE EXCEPTION 'QA264 ABORT: expected two enabled, bound SECURITY DEFINER trigger functions; found %', v_count;
  END IF;
END $qa264$;

REVOKE EXECUTE ON FUNCTION public.lirep_official_delivery_status_tracking()
  FROM PUBLIC, anon, authenticated;
REVOKE EXECUTE ON FUNCTION public.lirep_official_response_open_tracking()
  FROM PUBLIC, anon, authenticated;

DO $qa264$
DECLARE v_count integer;
BEGIN
  SELECT count(*) INTO v_count
  FROM pg_proc p WHERE p.pronamespace='public'::regnamespace
  AND p.proname IN ('lirep_official_delivery_status_tracking',
                    'lirep_official_response_open_tracking')
  AND NOT has_function_privilege('anon',p.oid,'EXECUTE')
  AND NOT has_function_privilege('authenticated',p.oid,'EXECUTE');
  IF v_count <> 2 THEN
    RAISE EXCEPTION 'QA264 ABORT: EXECUTE privilege still exposed';
  END IF;
  IF NOT has_function_privilege(
    'anon', 'public.lirep_public_form_config(text)', 'EXECUTE'
  ) THEN
    RAISE EXCEPTION 'QA264 ABORT: public form configuration RPC unexpectedly restricted';
  END IF;
END $qa264$;
COMMIT;

-- Optional read-only final verification (does not call protected functions):
SELECT p.proname,
       has_function_privilege('anon',p.oid,'EXECUTE') AS anon_execute,
       has_function_privilege('authenticated',p.oid,'EXECUTE') AS authenticated_execute
FROM pg_proc p WHERE p.pronamespace='public'::regnamespace
  AND p.proname IN ('lirep_official_delivery_status_tracking',
                   'lirep_official_response_open_tracking',
                   'lirep_public_form_config')
ORDER BY 1;

-- Production rollback, only if independently necessary:
-- GRANT EXECUTE ON FUNCTION public.lirep_official_delivery_status_tracking()
--   TO PUBLIC;
-- GRANT EXECUTE ON FUNCTION public.lirep_official_response_open_tracking()
--   TO PUBLIC;
