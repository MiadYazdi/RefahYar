<?php
/** Loan-specific roles; owner identity and provincial boundaries are never configurable. */
if(!defined('ABSPATH'))exit;
function pz_lm_cap_labels(){return ['view'=>'مشاهده پرونده‌ها','quota'=>'تعیین بودجه','periods'=>'ایجاد و تغییر وضعیت دوره','members'=>'مدیریت افراد مجاز','write'=>'ثبت و ویرایش پرونده و مدارک','cancel'=>'لغو / درخواست لغو'];}
function pz_lm_cap($cap,$role=null){
 $role=$role?:pz_lm_actor()['role'];if($role==='owner')return true;
 $defaults=['executive'=>array_keys(pz_lm_cap_labels()),'officer'=>['view','write','cancel']];
 if(!isset($defaults[$role]))return false;
 // Officers can never receive central/global powers through this configuration.
 if(!in_array($cap,$defaults[$role],true))return false;
 $settings=get_option('pz_lm_role_caps',[]);
 return !isset($settings[$role]) || in_array($cap,$settings[$role],true);
}
function pz_lm_permissions_post($action){
 if(!pz_lm_owner())return 'تغییر دسترسی فقط در اختیار مدیر اصلی است.';
 if($action==='role_caps'){
  $settings=[];foreach(['executive','officer'] as $role){$allowed=$role==='executive'?array_keys(pz_lm_cap_labels()):['view','write','cancel'];$sent=(array)($_POST['caps'][$role]??[]);$settings[$role]=array_values(array_intersect($allowed,array_map('sanitize_key',$sent)));}
  update_option('pz_lm_role_caps',$settings,false);pz_lm_audit('role_caps',$settings);return '';
 }
 $nid=preg_replace('/\D/','',pz_loan_en_num(sanitize_text_field(wp_unslash($_POST['nid']??''))));
 if(strlen($nid)!==10 || pz_lm_protected($nid))return 'حساب‌های اصلی و بالادستی از این بخش تغییر نمی‌کنند.';
 $roles=get_option('pz_lm_extra_roles',[]);$role=sanitize_key($_POST['loan_role']??'none');
 if(!in_array($role,['executive','none'],true))return 'نقش معتبر نیست.';
 if($role==='executive'){
  $staff=pz_hr_staff($nid);if(!$staff || empty($staff['active']))return 'ابتدا حساب فعال این کاربر را در کارکنان منابع انسانی ایجاد کنید.';
  global $wpdb;if(empty(get_option('pz_lm_disabled_reps',[])[$nid]) && $wpdb->get_var($wpdb->prepare('SELECT id FROM '.pz_loan_reps_table().' WHERE nid=%s',$nid)))return 'ابتدا مسئولیت استانی این کاربر را غیرفعال و حذف نقش استانی را تعیین کنید؛ نقش مرکزی و استانی هم‌زمان مجاز نیست.';
  $roles[$nid]='executive';
 }else{unset($roles[$nid]);}
 update_option('pz_lm_extra_roles',$roles,false);pz_lm_audit('loan_role',['nid'=>$nid,'role'=>$role]);return '';
}
function pz_lm_permissions_ui($num){
 if(!pz_lm_owner())return;
 echo '<section class="lm-box"><h3>تعیین نقش مدیر اجرایی وام</h3>';
 pz_lm_form('loan_role',$num);pz_lm_field('nid','کد ملی کاربر','');pz_lm_select('loan_role','نقش',['executive'=>'مدیر اجرایی وام','none'=>'لغو نقش مدیر اجرایی']);pz_lm_submit('ذخیره نقش');
 $roles=get_option('pz_lm_extra_roles',[]);if($roles){echo '<ul>';foreach($roles as $nid=>$role)echo '<li>'.esc_html($nid).' — مدیر اجرایی وام</li>';echo '</ul>';}echo '</section>';
 echo '<section class="lm-box lm-permissions-box"><h3>اختیارات نقش‌ها</h3>';pz_lm_form('role_caps',$num);echo '<div class="lm-permissions-row">';
 foreach(['executive'=>'مدیر اجرایی','officer'=>'مسئول استان'] as $role=>$label){echo '<fieldset><legend>'.esc_html($label).'</legend>';foreach(pz_lm_cap_labels() as $cap=>$text){if($role==='officer'&&!in_array($cap,['view','write','cancel'],true))continue;echo '<label class="lm-check"><input type="checkbox" name="caps['.esc_attr($role).'][]" value="'.esc_attr($cap).'" '.checked(pz_lm_cap($cap,$role),true,false).'>'.esc_html($text).'</label>';}echo '</fieldset>';}
 echo '</div>';pz_lm_submit('ذخیره اختیارات نقش‌ها');echo '<small>حساب مدیر اصلی، محدودیت استان مسئول، حفاظت حساب‌های بالادستی و الزام علت لغو مدیر اجرایی قابل حذف نیستند.</small></section>';
 echo '<h3>تعیین یا تغییر مسئول استان</h3>';pz_lm_reps_ui(add_query_arg(['lm'=>'access'],remove_query_arg(['rep','person'])), $num);
}
