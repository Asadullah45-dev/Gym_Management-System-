# Gym_Management-System-
Gym Management System (Database in oracle with the Interface (GUI)).
The System is designed to simplify and organize gym operations, including staff management, student registration, memberships, training activities, contests, equipment inventory, shop management, and financial records.
Gym Management (PHP + HTML + CSS + Oracle)
the followings are the main tables of this project: staff, student, contest, equipment, shop, payment, membership, training, contest participation and sales history. 
Setup
1. Enable the OCI8 extension in PHP (needs Oracle Instant Client) and restart your web server.
2. Run in Oracle as the schema owner, in this order: `database/schema.sql`, `database/fix_sales_history.sql`, then `database/users_setup.sql` (run as system not Asad), then `database/gym_plsql.sql`, then `database/seed_relationship_data.sql` (fills payments, training, contest participants and sales) (new columns/tables, views,triggers, procedures, scheduler jobs and grants). Run `gym_plsql.sql` only once.

3. Edit `config/database.php`: set `DB_CONN` (host/service) and `DB_SCHEMA` (the user that owns the tables).
4. Put the `Oracle_Project` folder in your web root (htdocs / www) and open `http://localhost/Oracle_Project/`.
User Management:
there are two users:
 Manager password is: manager123
 trainer password is: trainer123

The app logs in to Oracle as that user, so Oracle's own GRANTs are the real security layer.


