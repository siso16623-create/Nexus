<?php
require __DIR__.'/../config/auth.php';
require __DIR__.'/../config/r13.php';
$tests=[];$tests['A1 student cannot request reservation']= (function(){$_SESSION['role']='student';return can_request_reservation()===false;})();
$tests['A2 teacher can request reservation']= (function(){$_SESSION['role']='teacher';return can_request_reservation()===true;})();
$tests['A3 room manager is distinct']= (function(){$_SESSION['role']='ats';$_SESSION['ats_function']='room_manager';return is_ats_room_manager()&&!is_ats_maintenance_manager()&&!is_ats_maintenance_agent();})();
$tests['A3 maintenance manager is distinct']= (function(){$_SESSION['role']='ats';$_SESSION['ats_function']='maintenance_manager';return is_ats_maintenance_manager()&&!is_ats_room_manager();})();
$tests['A3 maintenance agent is distinct']= (function(){$_SESSION['role']='ats';$_SESSION['ats_function']='maintenance_agent';return is_ats_maintenance_agent()&&!is_ats_room_manager();})();
$tests['Priority outside exams: course > exam']=r13_priority('regular_course',false)<r13_priority('exam',false);
$tests['Priority during exams: exam > course']=r13_priority('exam',true)<r13_priority('regular_course',true);
$tests['Soutenance has a dedicated priority']=r13_priority('soutenance',false)===4;
$failed=0;foreach($tests as $name=>$ok){echo ($ok?'PASS':'FAIL').' '.$name.PHP_EOL;if(!$ok)$failed++;}
echo count($tests).' checks, '.$failed.' failure(s).'.PHP_EOL;exit($failed?1:0);
