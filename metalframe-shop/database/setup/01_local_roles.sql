-- Run once per PostgreSQL cluster using your authorized provisioning account.
-- Run in the Query Tool for an existing maintenance database.
BEGIN;

DO $roles$
DECLARE
    role_name text;
BEGIN
    FOREACH role_name IN ARRAY ARRAY[
        'metalframe_owner', 'role_customer', 'role_admin', 'role_report', 'role_auth', 'role_worker',
        'metalframe_maintenance', 'web_customer', 'web_admin', 'report_user', 'web_auth', 'web_worker'
    ] LOOP
        IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = role_name) THEN
            EXECUTE format('CREATE ROLE %I', role_name);
        END IF;
        IF EXISTS (SELECT FROM pg_roles WHERE rolname = role_name
                   AND (rolsuper OR rolcreaterole OR rolcreatedb OR rolreplication OR rolbypassrls)) THEN
            RAISE EXCEPTION 'Existing role % has cluster-level privileges. Resolve before applying this file.', role_name;
        END IF;
    END LOOP;
END
$roles$;

-- New roles default to no elevated cluster attributes. The check above
-- also enforces that rule for roles created by an earlier setup.
ALTER ROLE metalframe_owner NOLOGIN INHERIT;
ALTER ROLE role_customer NOLOGIN INHERIT;
ALTER ROLE role_admin NOLOGIN INHERIT;
ALTER ROLE role_report NOLOGIN INHERIT;
ALTER ROLE role_auth NOLOGIN INHERIT;
ALTER ROLE role_worker NOLOGIN INHERIT;

ALTER ROLE metalframe_maintenance LOGIN NOINHERIT CONNECTION LIMIT 3;
ALTER ROLE web_customer LOGIN INHERIT CONNECTION LIMIT 50;
ALTER ROLE web_admin LOGIN INHERIT CONNECTION LIMIT 10;
ALTER ROLE web_auth LOGIN INHERIT CONNECTION LIMIT 10;
ALTER ROLE web_worker LOGIN INHERIT CONNECTION LIMIT 3;
ALTER ROLE report_user LOGIN INHERIT CONNECTION LIMIT 5;

GRANT metalframe_owner TO metalframe_maintenance WITH INHERIT FALSE, SET TRUE, ADMIN FALSE;
GRANT role_customer TO web_customer WITH INHERIT TRUE, SET FALSE, ADMIN FALSE;
GRANT role_admin TO web_admin WITH INHERIT TRUE, SET FALSE, ADMIN FALSE;
GRANT role_auth TO web_auth WITH INHERIT TRUE, SET FALSE, ADMIN FALSE;
GRANT role_worker TO web_worker WITH INHERIT TRUE, SET FALSE, ADMIN FALSE;
GRANT role_report TO report_user WITH INHERIT TRUE, SET FALSE, ADMIN FALSE;

-- Stop on pre-existing memberships that could silently widen access.
DO $memberships$
BEGIN
    IF EXISTS (
        SELECT FROM pg_auth_members m
        JOIN pg_roles parent ON parent.oid = m.roleid
        JOIN pg_roles member ON member.oid = m.member
        WHERE member.rolname IN (
            'metalframe_owner', 'role_customer', 'role_admin', 'role_report', 'role_auth', 'role_worker',
            'metalframe_maintenance', 'web_customer', 'web_admin', 'report_user', 'web_auth', 'web_worker'
        )
        AND ((member.rolname, parent.rolname) NOT IN (
            ('metalframe_maintenance', 'metalframe_owner'),
            ('web_customer', 'role_customer'), ('web_admin', 'role_admin'),
            ('web_auth', 'role_auth'), ('web_worker', 'role_worker'), ('report_user', 'role_report')
        ) OR m.admin_option
          OR m.inherit_option <> (member.rolname <> 'metalframe_maintenance')
          OR m.set_option <> (member.rolname = 'metalframe_maintenance'))
    ) THEN
        RAISE EXCEPTION 'An existing project role has additional memberships. Review pg_auth_members before continuing.';
    END IF;
END
$memberships$;

ALTER ROLE web_customer SET statement_timeout = '30s';
ALTER ROLE web_admin SET statement_timeout = '120s';
ALTER ROLE web_auth SET statement_timeout = '15s';
ALTER ROLE report_user SET statement_timeout = '120s';
COMMIT;
