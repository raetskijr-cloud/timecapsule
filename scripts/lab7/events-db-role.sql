-- LR7: database role of the Lambda functions timecapsule-dev-mailer and timecapsule-dev-opener.
-- One role for both functions, with only the rights they use. CONNECTION LIMIT 4: the mailer
-- runs at most 2 invocations at once (MaximumConcurrency 2) and the opener 1; the rest is spare.
--
-- Run as dbadmin from the app server (RDS accepts connections from the web-sg group only),
-- with both passwords passed through stdin, never in this file (see docs/lab7/README.md):
--   psql "host=<rds endpoint> dbname=timecapsule user=dbadmin sslmode=require" -v ON_ERROR_STOP=1 -v events_pw="$B" -f events-db-role.sql

\set QUIET on
-- dbadmin has CREATEROLE (lab5). The grants below run as the owner role timecapsule:
-- dbadmin is its member (GRANT timecapsule TO dbadmin in lab5), so SET ROLE works.
CREATE ROLE timecapsule_events LOGIN CONNECTION LIMIT 4;
ALTER ROLE timecapsule_events PASSWORD :'events_pw';

GRANT CONNECT ON DATABASE timecapsule TO timecapsule_events;
GRANT USAGE ON SCHEMA public TO timecapsule_events;

SET ROLE timecapsule;
GRANT SELECT ON users, capsules TO timecapsule_events;
GRANT UPDATE (opened_at) ON capsules TO timecapsule_events;
GRANT SELECT, INSERT ON notifications TO timecapsule_events;
GRANT USAGE, SELECT ON SEQUENCE notifications_id_seq TO timecapsule_events;
RESET ROLE;
\set QUIET off
