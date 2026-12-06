-- Run ONCE as SYSTEM (or any DBA), NOT as KHALIQI.
-- Your SQL could not create the users (ORA-01031) but they already exist, so only privileges are needed.
GRANT CREATE SESSION TO manager;     -- lets PHP log in as manager
GRANT CREATE SESSION TO trainer;     -- lets PHP log in as trainer

-- privileges KHALIQI needs to run gym_plsql.sql (views, procedures, triggers, scheduler jobs)
GRANT CREATE VIEW, CREATE PROCEDURE, CREATE TRIGGER, CREATE JOB TO nasib;

-- Only if the users really do not exist, run these two lines first:
-- CREATE USER manager IDENTIFIED BY manager123;
-- CREATE USER trainer IDENTIFIED BY trainer123;
