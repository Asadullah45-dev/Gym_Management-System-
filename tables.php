             <?php


$TABLES = [

'membership' => ['label'=>'Memberships','pk'=>'m_id','identity'=>true,'cols'=>[
    'm_id'       => ['label'=>'ID','type'=>'number','pk'=>true],
    'm_name'     => ['label'=>'Name','type'=>'text','max'=>30],
    'm_duration' => ['label'=>'Duration (months)','type'=>'number','req'=>true,'gt'=>0,'digits'=>3,'int'=>true],
    'm_price'    => ['label'=>'Price','type'=>'number','req'=>true,'min'=>0],
]],

'staff' => ['label'=>'Staff','pk'=>'st_id','identity'=>true,'cols'=>[
    'st_id'       => ['label'=>'ID','type'=>'number','pk'=>true],
    'st_name'     => ['label'=>'Name','type'=>'text','max'=>30,'req'=>true],
    'st_phone'    => ['label'=>'Phone','type'=>'number','req'=>true,'unique'=>true,'int'=>true,'min'=>0],
    'st_email'    => ['label'=>'Email','type'=>'email','max'=>40,'unique'=>true],
    'st_address'  => ['label'=>'Address','type'=>'text','max'=>30],
    'st_hiredate' => ['label'=>'Hire date','type'=>'date'],
    'st_salary'   => ['label'=>'Salary','type'=>'number','req'=>true,'min'=>0],
    'st_role'     => ['label'=>'Role','type'=>'select','req'=>true,'options'=>['manager','trainer','cleaner','shopkeeper']],
]],

'equipment' => ['label'=>'Equipment','pk'=>'e_id','identity'=>true,'cols'=>[
    'e_id'         => ['label'=>'ID','type'=>'number','pk'=>true],
    'e_name'       => ['label'=>'Name','type'=>'text','max'=>30,'req'=>true],
    'e_type'       => ['label'=>'Type','type'=>'text','max'=>30],
    'e_status'     => ['label'=>'Status','type'=>'select','req'=>true,'options'=>['available','in_use','under_repair','damaged']],
    'e_quantity'   => ['label'=>'Quantity','type'=>'number','req'=>true,'min'=>0,'int'=>true],
    'e_buyingdate' => ['label'=>'Buying date','type'=>'date'],
]],

'student' => ['label'=>'Students','pk'=>'s_id','identity'=>true,'cols'=>[
    's_id'      => ['label'=>'ID','type'=>'number','pk'=>true],
    's_name'    => ['label'=>'Name','type'=>'text','max'=>30,'req'=>true,'unique'=>true],
    's_level'   => ['label'=>'Level','type'=>'number','int'=>true],
    's_address' => ['label'=>'Address','type'=>'text','max'=>40],
    's_dob'     => ['label'=>'Date of birth','type'=>'date'],
    's_regdate' => ['label'=>'Registration date','type'=>'date','req'=>true,'default_today'=>true],
    's_phone'   => ['label'=>'Phone','type'=>'number','req'=>true,'unique'=>true,'int'=>true,'min'=>0],
    's_email'   => ['label'=>'Email','type'=>'email','max'=>30,'unique'=>true],
    's_memtype' => ['label'=>'Membership type','type'=>'text','max'=>30],
    's_height'  => ['label'=>'Height (m)','type'=>'number','gt'=>0],
    's_weight'  => ['label'=>'Weight (kg)','type'=>'number','gt'=>0],
    'm_id'      => ['label'=>'Membership','type'=>'fk','req'=>true,
                    'fk'=>['table'=>'membership','key'=>'m_id','label'=>"m_id || ' - ' || m_name || ' (' || m_duration || ' mo, ' || m_price || ')'"]],
]],

'payment' => ['label'=>'Payment Records','pk'=>'p_id','identity'=>true,'cols'=>[
    'p_id'     => ['label'=>'ID','type'=>'number','pk'=>true],
    'p_date'   => ['label'=>'Date','type'=>'date','req'=>true,'default_today'=>true],
    'p_amount' => ['label'=>'Amount','type'=>'number','req'=>true,'gt'=>0],
    's_id'     => ['label'=>'Student','type'=>'fk','req'=>true,
                   'fk'=>['table'=>'student','key'=>'s_id','label'=>"s_id || ' - ' || s_name"]],
    'fee_id'   => ['label'=>'Month Fee ID','type'=>'number','formhide'=>true],   // linked automatically by trigger
]],

'monthly_fee' => ['label'=>'Monthly Fees','pk'=>'fee_id','identity'=>'auto','cols'=>[
    'fee_id'     => ['label'=>'ID','type'=>'number','pk'=>true],
    's_id'       => ['label'=>'Student','type'=>'fk','req'=>true,
                     'fk'=>['table'=>'student','key'=>'s_id','label'=>"s_id || ' - ' || s_name"]],
    'fee_month'  => ['label'=>'Fee month','type'=>'date','req'=>true],
    'amount_due' => ['label'=>'Amount due','type'=>'number','req'=>true,'min'=>0],
]],

'contest' => ['label'=>'Contests','pk'=>'c_id','identity'=>true,'cols'=>[
    'c_id'       => ['label'=>'ID','type'=>'number','pk'=>true],
    'c_name'     => ['label'=>'Name','type'=>'text','max'=>40,'req'=>true],
    'c_type'     => ['label'=>'Type','type'=>'text','max'=>35],
    'c_date'     => ['label'=>'Date','type'=>'date'],
    'c_location' => ['label'=>'Location','type'=>'text','max'=>40],
    'c_winner'   => ['label'=>'Winner','type'=>'text','max'=>40],
]],

'training' => ['label'=>'Training','pk'=>'tr_id','identity'=>true,'cols'=>[
    'tr_id'   => ['label'=>'ID','type'=>'number','pk'=>true],
    'tr_name' => ['label'=>'Training name','type'=>'text','max'=>50,'req'=>true],
    'tr_date' => ['label'=>'Date','type'=>'date','req'=>true,'default_today'=>true],
    's_id'    => ['label'=>'Student','type'=>'fk','req'=>true,
                  'fk'=>['table'=>'student','key'=>'s_id','label'=>"s_id || ' - ' || s_name"]],
    'st_id'   => ['label'=>'Trainer','type'=>'fk','req'=>true,
                  'fk'=>['table'=>'staff','key'=>'st_id','label'=>"st_id || ' - ' || st_name",'where'=>"st_role = 'trainer'"]],
]],

'contest_participation' => ['label'=>'Contest Participants','pk'=>null,'identity'=>false,'cols'=>[
    'c_id'       => ['label'=>'Contest','type'=>'fk','req'=>true,
                     'fk'=>['table'=>'contest','key'=>'c_id','label'=>"c_id || ' - ' || c_name"]],
    's_id'       => ['label'=>'Student','type'=>'fk','req'=>true,
                     'fk'=>['table'=>'student','key'=>'s_id','label'=>"s_id || ' - ' || s_name"]],
    'c_grade'    => ['label'=>'Grade (0-100)','type'=>'number','min'=>0,'lte'=>100],
    'c_player1'  => ['label'=>'Player 1','type'=>'text','max'=>30,'formhide'=>true],   // filled by trigger from student
    'c_player2'  => ['label'=>'Player 2','type'=>'text','max'=>40],
    'c_winner'   => ['label'=>'Winner','type'=>'text','max'=>40],
    'c_name'     => ['label'=>'Contest name','type'=>'text','max'=>30,'formhide'=>true],      // filled by trigger from contest
    'c_date'     => ['label'=>'Date','type'=>'date','formhide'=>true],
    'c_type'     => ['label'=>'Type','type'=>'text','max'=>40,'formhide'=>true],
    'c_location' => ['label'=>'Location','type'=>'text','max'=>30,'formhide'=>true],
]],

'shop' => ['label'=>'Shop Items','pk'=>'item_id','identity'=>false,'cols'=>[
    'item_id'       => ['label'=>'Item ID','type'=>'number','pk'=>true,'req'=>true,'int'=>true,'min'=>0],
    'item_name'     => ['label'=>'Item name','type'=>'text','max'=>30,'req'=>true],
    'item_quantity' => ['label'=>'Quantity','type'=>'number','min'=>0,'int'=>true,'default'=>0],
    'item_price'    => ['label'=>'Price','type'=>'number','req'=>true,'min'=>0],
]],

'sales_history' => ['label'=>'Sales History','pk'=>'sale_id','identity'=>true,'cols'=>[
    'sale_id'       => ['label'=>'Sale ID','type'=>'number','pk'=>true],
    'item_id'       => ['label'=>'Item','type'=>'fk',
                        'fk'=>['table'=>'shop','key'=>'item_id','label'=>"item_id || ' - ' || item_name"]],
    's_id'          => ['label'=>'Student','type'=>'fk',
                        'fk'=>['table'=>'student','key'=>'s_id','label'=>"s_id || ' - ' || s_name"]],
    'item_quantity' => ['label'=>'Quantity','type'=>'number','req'=>true,'gt'=>0,'int'=>true],
    'item_price'    => ['label'=>'Unit price','type'=>'number','req'=>true,'gt'=>0,'decimals'=>2,'maxint'=>8],
    'total_money'   => ['label'=>'Total','type'=>'number','virtual'=>true],  // GENERATED ALWAYS AS (qty*price)
]],
];


$PERMISSIONS = [
    'manager' => array_fill_keys(array_keys($TABLES), 'write'),  // select, insert, update, delete on all 10 tables
    'trainer' => ['student' => 'read', 'contest' => 'read', 'contest_participation' => 'read'],  // select only
];
