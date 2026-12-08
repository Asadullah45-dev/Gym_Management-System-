-- =====================================================================
-- Run as KHALIQI AFTER gym_plsql.sql (needs monthly_fee and the triggers).
-- Fills the relationship tables using ONLY ids that really exist, so no
-- foreign key can fail. Safe to run again: it only adds what is missing.
-- In SQL Developer use "Run Script" (F5).
-- =====================================================================
SET SERVEROUTPUT ON;

-- 0. TRAINERS: training needs staff with role 'trainer'; add 3 sample trainers if none exist
DECLARE
    v_cnt  NUMBER;
    v_next NUMBER;
BEGIN
    SELECT COUNT(*) INTO v_cnt FROM staff WHERE st_role = 'trainer';
    IF v_cnt = 0 THEN
        SELECT NVL(MAX(st_id), 0) INTO v_next FROM staff;
        FOR i IN 1 .. 3 LOOP
            INSERT INTO staff (st_id, st_name, st_phone, st_email, st_address, st_hiredate, st_salary, st_role)
            VALUES (v_next + i, 'Trainer ' || i, 7000000000 + i, 'trainer' || i || '@gym.com',
                    'Kandahar', TRUNC(SYSDATE) - 100 * i, 20000 + 1000 * i, 'trainer');
        END LOOP;
        DBMS_OUTPUT.PUT_LINE('sample trainers added: 3');
    END IF;
END;
/

-- 1. PAYMENTS: pay about 70% of every unpaid month of every student
DECLARE
    v_next NUMBER;
    v_cnt  NUMBER := 0;
    v_date DATE;
BEGIN
    SELECT NVL(MAX(p_id), 0) INTO v_next FROM payment;
    FOR f IN (SELECT m.fee_id, m.s_id, m.fee_month, m.amount_due
              FROM monthly_fee m
              WHERE m.amount_due > 0
                AND NOT EXISTS (SELECT 1 FROM payment p WHERE p.fee_id = m.fee_id)
              ORDER BY m.s_id, m.fee_month) LOOP
        IF DBMS_RANDOM.VALUE(0, 1) < 0.7 THEN
            v_date := LEAST(f.fee_month + TRUNC(DBMS_RANDOM.VALUE(0, 28)), TRUNC(SYSDATE));
            v_next := v_next + 1;
            INSERT INTO payment (p_id, p_date, p_amount, s_id, fee_id)
            VALUES (v_next, v_date, f.amount_due, f.s_id, f.fee_id);
            v_cnt := v_cnt + 1;
        END IF;
    END LOOP;
    DBMS_OUTPUT.PUT_LINE('payments added: ' || v_cnt);
END;
/

-- 2. TRAINING: every student without training gets one, with a random trainer
DECLARE
    v_next NUMBER;
    v_tr   NUMBER;
    v_cnt  NUMBER := 0;
BEGIN
    SELECT NVL(MAX(tr_id), 0) INTO v_next FROM training;
    FOR x IN (SELECT s.s_id FROM student s
              WHERE NOT EXISTS (SELECT 1 FROM training t WHERE t.s_id = s.s_id)) LOOP
        SELECT st_id INTO v_tr
        FROM (SELECT st_id FROM staff WHERE st_role = 'trainer' ORDER BY DBMS_RANDOM.VALUE)
        WHERE ROWNUM = 1;
        v_next := v_next + 1;
        INSERT INTO training (tr_id, tr_name, tr_date, s_id, st_id)
        VALUES (v_next,
                DECODE(TRUNC(DBMS_RANDOM.VALUE(1, 7)), 1, 'Weight Training', 2, 'Cardio Session',
                       3, 'Strength Training', 4, 'Fitness and Cardio', 5, 'Flexibility Training',
                       'Endurance Training'),
                TRUNC(SYSDATE) - TRUNC(DBMS_RANDOM.VALUE(0, 60)), x.s_id, v_tr);
        v_cnt := v_cnt + 1;
    END LOOP;
    DBMS_OUTPUT.PUT_LINE('training rows added: ' || v_cnt);
EXCEPTION
    WHEN NO_DATA_FOUND THEN
        DBMS_OUTPUT.PUT_LINE('No staff member with role trainer exists - add one first.');
END;
/

-- 3. CONTEST PARTICIPANTS: 3 random students with a grade in every contest that has none
DECLARE
    v_cnt NUMBER := 0;
BEGIN
    FOR c IN (SELECT c_id FROM contest k
              WHERE NOT EXISTS (SELECT 1 FROM contest_participation x
                                WHERE x.c_id = k.c_id AND x.s_id IS NOT NULL)) LOOP
        FOR s IN (SELECT s_id FROM (SELECT s_id FROM student ORDER BY DBMS_RANDOM.VALUE)
                  WHERE ROWNUM <= 3) LOOP
            -- the trigger fills player name, contest name, date, type and location
            INSERT INTO contest_participation (c_id, s_id, c_grade)
            VALUES (c.c_id, s.s_id, ROUND(DBMS_RANDOM.VALUE(50, 100), 1));
            v_cnt := v_cnt + 1;
        END LOOP;
    END LOOP;
    -- winner = the student with the highest grade
    UPDATE contest_participation cp
    SET c_winner = (SELECT MAX(x.c_player1) KEEP (DENSE_RANK FIRST ORDER BY x.c_grade DESC)
                    FROM contest_participation x WHERE x.c_id = cp.c_id AND x.s_id IS NOT NULL)
    WHERE cp.s_id IS NOT NULL AND cp.c_winner IS NULL;
    DBMS_OUTPUT.PUT_LINE('contest participants added: ' || v_cnt);
END;
/

-- 4. SALES HISTORY: 60 sales if the table is still empty
DECLARE
    v_total NUMBER;
    v_item  NUMBER;
    v_price NUMBER;
    v_stu   NUMBER;
    v_cnt   NUMBER := 0;
BEGIN
    SELECT COUNT(*) INTO v_total FROM sales_history;
    IF v_total > 0 THEN
        DBMS_OUTPUT.PUT_LINE('sales_history already has data - skipped');
        RETURN;
    END IF;
    FOR i IN 1 .. 60 LOOP
        BEGIN
            SELECT item_id, item_price INTO v_item, v_price
            FROM (SELECT item_id, item_price FROM shop
                  WHERE item_price > 0 AND NVL(item_quantity, 0) >= 5 ORDER BY DBMS_RANDOM.VALUE)
            WHERE ROWNUM = 1;
            SELECT s_id INTO v_stu
            FROM (SELECT s_id FROM student ORDER BY DBMS_RANDOM.VALUE) WHERE ROWNUM = 1;
            INSERT INTO sales_history (sale_id, item_id, s_id, item_quantity, item_price)
            VALUES (i, v_item, v_stu, TRUNC(DBMS_RANDOM.VALUE(1, 6)), v_price);
            v_cnt := v_cnt + 1;
        EXCEPTION
            WHEN OTHERS THEN NULL;   -- e.g. not enough stock: skip this sale
        END;
    END LOOP;
    DBMS_OUTPUT.PUT_LINE('sales added: ' || v_cnt);
END;
/

COMMIT;

-- 5. Compare these numbers with the "Showing X of Y records" line in the web pages
SELECT 'membership' AS table_name, COUNT(*) AS rows_count FROM membership UNION ALL
SELECT 'staff', COUNT(*) FROM staff UNION ALL
SELECT 'equipment', COUNT(*) FROM equipment UNION ALL
SELECT 'student', COUNT(*) FROM student UNION ALL
SELECT 'payment', COUNT(*) FROM payment UNION ALL
SELECT 'monthly_fee', COUNT(*) FROM monthly_fee UNION ALL
SELECT 'contest', COUNT(*) FROM contest UNION ALL
SELECT 'training', COUNT(*) FROM training UNION ALL
SELECT 'contest_participation', COUNT(*) FROM contest_participation UNION ALL
SELECT 'shop', COUNT(*) FROM shop UNION ALL
SELECT 'sales_history', COUNT(*) FROM sales_history;
