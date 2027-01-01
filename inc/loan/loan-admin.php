<?php
/** مدیریت مستقل وام رفاهی — 6.18.3. حذف دائمی فقط از بازیافت با تأیید مدیر اصلی. */
if ( ! defined( 'ABSPATH' ) ) exit;
require_once __DIR__.'/loan-recycle.php';
require_once __DIR__.'/loan-permissions.php';

function pz_lm_table( $suffix ) {
 global $wpdb;
 return $wpdb->prefix . 'pz_loan_' . $suffix;
}
function pz_lm_actor() {
 $me = function_exists('pz_hr_current') ? pz_hr_current() : null;
 $nid = preg_replace('/\D/', '', (string) ($me['nid'] ?? ''));
 if($nid && function_exists('pz_lr_live') && pz_lr_live() && !pz_lr_exception($nid))return ['nid'=>$nid,'role'=>'none'];
 // هویت خانم حیدری پیش از هر میان‌بر مدیر وردپرس بررسی می‌شود.
 if ($nid === '4609973545') return ['nid'=>$nid,'role'=>'executive'];
 if ($nid === '4480185471' || ($me['role']??'') === 'ceo' || current_user_can('manage_options')) return ['nid'=>$nid ?: 'wp:' . get_current_user_id(),'role'=>'owner'];
 if($nid && (get_option('pz_lm_extra_roles',[])[$nid]??'')==='executive')return ['nid'=>$nid,'role'=>'executive'];
 return ['nid'=>$nid,'role'=>'none'];
}
function pz_lm_can_manage() { return pz_lm_actor()['role'] !== 'none'; }
function pz_lm_owner() { return pz_lm_actor()['role'] === 'owner'; }
function pz_lm_protected($nid) {
 // کاربران ردهٔ بالا از تمام عملیات مدیر اجرایی محافظت می‌شوند.
 if (in_array($nid, ['4480185471','4609973545',str_repeat('1',10)],true)) return true;
 if (function_exists('pz_hr_table')) {
  global $wpdb;
  $t=pz_hr_table('staff');
  if ($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$t} WHERE nid=%s AND role='ceo'",$nid))) return true;
 }
 return false;
}

/** انطباق نام استان با نام‌های معتبر فهرست (انواع رایج را همیجور می‌کند). */
function pz_lm_normalize_province($prov){
 $prov=trim((string)$prov);
 $map=['چهارمحال'=>'چهارمحال و بختیاری','کهگیلویه و بویر احمد'=>'کهگیلویه و بویراحمد','بویر احمد'=>'کهگیلویه و بویراحمد'];
 return $map[$prov]??$prov;
}

/**
 * وارد کردن یک فرد به لیست مجاز دریافت وام یک دوره.
 * - استان: ستون استان فایل اول، اگر نامعتبر/خالی از منطقه‌ی فرد در فهرست کارکنان، و الا خطای دقیق.
 * - حساب ورود: اگر ندارید ساخته می‌شود (بدون هیچ دسترسی)؛ اگر دارد تغییر نمی‌خورد.
 * - هیچ مجوز/مسئول الاستانی داده نمی‌شود؛ فقط ردیف لیست دوره.
 * @return array [ ok, msg ]
 */
function pz_lm_import_member_row( $nid, $data, $num, $editor_nid = '' ) {
 global $wpdb;
 $nid = preg_replace( '/\D/', '', (string) $nid );
 if ( strlen( $nid ) !== 10 ) return [ 'ok' => false, 'msg' => 'کد ملی باید ۱۰ رقم باشد.' ];

 $province = pz_lm_normalize_province( $data['province'] ?? '' );
 if ( ! in_array( $province, pz_loan_provinces_list(), true ) ) {
  $p = function_exists( 'pz_people_get' ) ? pz_people_get( $nid ) : null;
  $p = (array) $p;
  $province = pz_lm_normalize_province( $p['region'] ?? '' );
  if ( ! in_array( $province, pz_loan_provinces_list(), true ) ) {
   return [ 'ok' => false, 'msg' => 'استان فرد مشخص نیست؛ در ستون استان فایل یا در فهرست کارکنان، استان را کامل و دقیق کنید.' ];
  }
 }

 /* حساب ورود سایت: اگر ندارد بسازم، اگر دارد جابه‌جا نکنم. هیچ دسترسی ندم. */
 $u = function_exists( 'pz_people_get' ) ? pz_people_get( $nid ) : null;
 $ua = (array) $u;
 if ( ! $u && function_exists( 'pz_people_add' ) ) {
  $r = pz_people_add( [
   'nid'        => $nid,
   'first_name' => sanitize_text_field( $data['first_name'] ?? '' ),
   'last_name'  => sanitize_text_field( $data['last_name'] ?? '' ),
   'mobile'     => $data['mobile'] ?? '',
   'region'     => $province,
   'active'     => 1,
  ] );
  if ( is_wp_error( $r ) || ! $r['ok'] ) {
   return [ 'ok' => false, 'msg' => 'ایجاد حساب ورود انجام نشد: ' . ( is_wp_error( $r ) ? $r->get_error_message() : ( $r['msg'] ?? '' ) ) ];
  }
 } elseif ( $u && function_exists( 'pz_people_update' ) && trim( (string) ( $ua['region'] ?? '' ) ) === '' ) {
  $uid = is_object( $u ) ? $u->id : ( $ua['id'] ?? 0 );
  pz_people_update( $uid, [ 'region' => $province ] );
 }

 $data['province']   = $province;
 $data['workplace']  = $data['workplace'] ?? $province;
 if ( ! pz_loan_save_user_edit( $nid, $data, 'manager', $editor_nid ) ) {
  return [ 'ok' => false, 'msg' => 'ذخیرهٔ اطلاعات فرد انجام نشد.' ];
 }

 $m = pz_lm_table( 'members' );
 if ( $wpdb->replace( $m, [ 'loan_num' => (int) $num, 'nid' => $nid, 'active' => 1 ] ) === false ) {
  return [ 'ok' => false, 'msg' => 'ذخیرهٔ مجوز دوره انجام نشد.' ];
 }
 return [ 'ok' => true, 'msg' => 'افزود.' ];
}

function pz_lm_audit($action,$detail) {
 global $wpdb;
 $a=pz_lm_actor();
 $wpdb->insert(pz_lm_table('audit'), ['actor'=>$a['nid'],'action'=>$action,'detail'=>wp_json_encode($detail,JSON_UNESCAPED_UNICODE),'created_at'=>current_time('mysql')]);
}
function pz_lm_install() {
 if (get_option('pz_lm_schema')==='6.18.0') return;
 pz_loan_ensure_tables();
 global $wpdb;
 require_once ABSPATH . 'wp-admin/includes/upgrade.php';
 $c=$wpdb->get_charset_collate();
 $p=pz_lm_table('periods'); $q=pz_lm_table('period_quotas'); $m=pz_lm_table('members'); $a=pz_lm_table('audit'); $x=pz_lm_table('cancellations');
 dbDelta("CREATE TABLE {$p} (
 loan_num int unsigned NOT NULL,
 title varchar(160) NOT NULL,
 period_code varchar(16) NOT NULL DEFAULT '',
 created_at datetime NOT NULL,
 PRIMARY KEY  (loan_num)
 ) {$c};");
 dbDelta("CREATE TABLE {$q} (
 id bigint unsigned NOT NULL AUTO_INCREMENT,
 loan_num int unsigned NOT NULL,
 province varchar(120) NOT NULL,
 allowed_mln int unsigned NOT NULL DEFAULT 0,
 PRIMARY KEY  (id),
 UNIQUE KEY period_province (loan_num,province)
 ) {$c};");
 dbDelta("CREATE TABLE {$m} (
 id bigint unsigned NOT NULL AUTO_INCREMENT,
 loan_num int unsigned NOT NULL,
 nid varchar(12) NOT NULL,
 active tinyint unsigned NOT NULL DEFAULT 1,
 PRIMARY KEY  (id),
 UNIQUE KEY period_nid (loan_num,nid)
 ) {$c};");
 dbDelta("CREATE TABLE {$a} (
 id bigint unsigned NOT NULL AUTO_INCREMENT,
 actor varchar(64) NOT NULL,
 action varchar(64) NOT NULL,
 detail longtext NOT NULL,
 created_at datetime NOT NULL,
 PRIMARY KEY  (id)
 ) {$c};");
 dbDelta("CREATE TABLE {$x} (
 req_id bigint unsigned NOT NULL,
 state varchar(20) NOT NULL DEFAULT 'pending',
 reason text NOT NULL,
 requester varchar(64) NOT NULL,
 reviewer varchar(64) NOT NULL DEFAULT '',
 created_at datetime NOT NULL,
 reviewed_at datetime DEFAULT NULL,
 PRIMARY KEY  (req_id)
 ) {$c};");
 $i=pz_loan_current_info(); $n=(int)$i['num']; $r=pz_loan_reqs_table();
 $wpdb->query("INSERT IGNORE INTO {$p} (loan_num,title,period_code,created_at) SELECT DISTINCT loan_num,CONCAT('وام ',loan_num),period_code,NOW() FROM {$r}");
 $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$p} (loan_num,title,period_code,created_at) VALUES (%d,%s,%s,%s)",$n,$i['label'],$i['period_code'],current_time('mysql')));
 $old=pz_loan_quotas_table();
 $wpdb->query("INSERT IGNORE INTO {$q} (loan_num,province,allowed_mln) SELECT p.loan_num,q.province,q.allowed_mln FROM {$p} p CROSS JOIN {$old} q");
 $u=pz_loan_users_table(); $e=pz_loan_users_edit_table();
 $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$m} (loan_num,nid,active) SELECT %d,nid,1 FROM {$u}",$n));
 $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$m} (loan_num,nid,active) SELECT %d,nid,1 FROM {$e}",$n));
 $wpdb->query("INSERT IGNORE INTO {$m} (loan_num,nid,active) SELECT loan_num,b_nid,1 FROM {$r}");
 // سوابق قبلی تنها آرشیو می‌شوند؛ هیچ اطلاعاتی حذف یا بازنویسی نمی‌شود.
 update_option('pz_lm_active_period',$n,false);
 update_option('pz_lm_schema','6.18.0',false);
}
add_action('init','pz_lm_install',7);
function pz_lm_member($nid,$num) {
 global $wpdb;
 return (bool)$wpdb->get_var($wpdb->prepare('SELECT active FROM '.pz_lm_table('members').' WHERE nid=%s AND loan_num=%d',$nid,$num));
}
function pz_lm_scope($row,$ctx) {
 return $row && pz_loan_same_prov($row['province'],$ctx['province']);
}
function pz_lm_cancel($id,$reason,$ctx,$decision='request') {
 if(!pz_lm_cap('cancel',pz_lm_can_manage()?null:'officer'))return 'اختیار لغو برای این نقش غیرفعال است.';
 global $wpdb;
 $r=pz_loan_reqs_table(); $x=pz_lm_table('cancellations');
 $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$r} WHERE id=%d",$id),ARRAY_A);
 if (!$row || (!pz_lm_can_manage() && !pz_lm_scope($row,$ctx))) return 'دسترسی به پرونده مجاز نیست.';
 if (pz_lm_can_manage() && !pz_lm_owner() && (pz_lm_protected($row['b_nid']) || pz_lm_protected($row['g_nid']))) return 'عملیات روی پروندهٔ حساب‌های بالادستی مجاز نیست.';
 if(pz_lm_is_trashed($id))return 'پرونده در سطل بازیافت است.';
 if(!pz_lm_owner() && pz_lm_can_manage() && in_array($decision,['direct','approved','reasoned'],true) && trim($reason)==='')return 'خانم حیدری باید علت لغو پرونده را وارد کند.';
 if ($decision==='direct' || $decision==='reasoned') {
  if(!pz_lm_can_manage())return 'لغو مستقیم فقط برای مدیر مجاز است.';
  $old=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$x} WHERE req_id=%d",$id),ARRAY_A);
  if($old && $old['state']==='approved')return 'پرونده قبلاً لغو شده است.';
  $actor=pz_lm_actor()['nid'];
  $ok=$wpdb->replace($x,['req_id'=>$id,'state'=>'approved','reason'=>$reason!==''?(!empty($old['reason'])?$old['reason']."\nعلت لغو مدیر اجرایی: ".$reason:$reason):($old['reason']??'لغو مستقیم توسط مدیریت'),'requester'=>$old['requester']??$actor,'reviewer'=>$actor,'created_at'=>$old['created_at']??current_time('mysql'),'reviewed_at'=>current_time('mysql')]);
 } elseif ($decision==='request') {
  if (!$reason) return 'علت درخواست لغو را وارد کنید.';
  $old=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$x} WHERE req_id=%d",$id),ARRAY_A);
  if ($old && in_array($old['state'],['pending','approved'],true)) return 'این درخواست قبلاً ثبت شده است.';
  $ok=$wpdb->replace($x,['req_id'=>$id,'state'=>'pending','reason'=>$reason,'requester'=>$ctx['nid'],'created_at'=>current_time('mysql')]);
 } else {
  if (!pz_lm_can_manage() || !in_array($decision,['approved','rejected'],true)) return 'دسترسی غیرمجاز.';
  // شرط وضعیت، تأیید دوباره و برگشت چندبارهٔ بودجه را متوقف می‌کند.
  $ok=$wpdb->update($x,['state'=>$decision,'reviewer'=>pz_lm_actor()['nid'],'reviewed_at'=>current_time('mysql')],['req_id'=>$id,'state'=>'pending']);
 }
 if($ok && $decision==='approved' && !pz_lm_owner()){$prior=$wpdb->get_var($wpdb->prepare("SELECT reason FROM {$x} WHERE req_id=%d",$id));$wpdb->update($x,['reason'=>$prior."\nعلت تأیید لغو توسط مدیر اجرایی: ".$reason],['req_id'=>$id]);}
 if (!$ok) return 'عملیات انجام نشد یا وضعیت قبلاً تغییر کرده است.';
 pz_lm_audit('cancel_'.$decision,['id'=>$id,'reason'=>$reason]);
 return '';
}
function pz_lm_field($name,$label,$value='',$type='text',$required=true) {
 if ($name==='province' || $name==='contract_type') {
  $choices=$name==='province'?pz_loan_provinces_list():pz_loan_contract_types();
  echo '<label>'.esc_html($label).'<select name="'.esc_attr($name).'" '.($required?'required':'').'>';
  echo '<option value="">انتخاب کنید</option>';
  foreach($choices as $v)echo '<option value="'.esc_attr($v).'" '.selected((string)$value,(string)$v,false).'>'.esc_html($v).'</option>';
  echo '</select></label>';return;
 }
 echo '<label>'.esc_html($label).'<input class="pzl-fbox" type="'.esc_attr($type).'" name="'.esc_attr($name).'" value="'.esc_attr($value).'"'.($required?' required':'').'></label>';
}
function pz_lm_form($action,$num) {
 echo '<form method="post" class="pzl-lm-form'.($action==='quota'?' lm-quota-form':'').'">';
 wp_nonce_field('pz_lm','pz_lm_nonce');
 echo '<input type="hidden" name="lm_action" value="'.esc_attr($action).'"><input type="hidden" name="period" value="'.(int)$num.'">';
}
function pz_lm_submit($label='ذخیره') { echo '<button class="pzl-btn" type="submit">'.esc_html($label).'</button></form>'; }
function pz_lm_post($num) {
 global $wpdb;
 $lock=$wpdb->prefix.'pz_loan_write';
 if (!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,10)',$lock))) return 'سامانه مشغول است. دوباره تلاش کنید.';
 try { return pz_lm_post_locked($num); }
 finally { $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock)); }
}
function pz_lm_post_locked($num) {
 if (empty($_POST['lm_action'])) return '';
 if (!pz_lm_can_manage() || !wp_verify_nonce($_POST['pz_lm_nonce']??'','pz_lm')) return 'نشست یا دسترسی معتبر نیست.';
 global $wpdb;
 $num=absint($_POST['period']??$num);
 $action=sanitize_key($_POST['lm_action']); $p=pz_lm_table('periods'); $m=pz_lm_table('members'); $q=pz_lm_table('period_quotas');
 $txt=function($k){return sanitize_text_field(wp_unslash($_POST[$k]??''));};
 $nid=preg_replace('/\D/','',pz_loan_en_num($txt('nid')));
 if(in_array($action,['loan_role','role_caps'],true))return pz_lm_permissions_post($action);
 $caps=['period'=>'periods','activate'=>'periods','deactivate'=>'periods','period_edit'=>'periods','quota'=>'quota','member'=>'members','copy'=>'members','import_members'=>'members','cancel'=>'cancel'];
 if(isset($caps[$action])&&!pz_lm_cap($caps[$action]))return 'این اختیار برای نقش شما غیرفعال است.';
 if (in_array($action,['member','rep'],true) && !pz_lm_owner() && pz_lm_protected($nid)) return 'ویرایش حساب‌های بالادستی مجاز نیست.';
 if (!$wpdb->get_var($wpdb->prepare("SELECT loan_num FROM {$p} WHERE loan_num=%d",$num)) && $action!=='period') return 'دوره معتبر نیست.';
 if ($action==='period') {
  if (!pz_lm_can_manage()) return 'دسترسی مدیریت دوره مجاز نیست.';
  $n=absint($_POST['new_num']??0); $code=$txt('period_code');
  if(isset($_POST['period_year'],$_POST['period_month'])) {
   $y=$txt('period_year');$mo=$txt('period_month');
   if(!ctype_digit($y) || !ctype_digit($mo) || (int)$y<1400 || (int)$y>1499 || (int)$mo<1 || (int)$mo>12) return 'سال و ماه معتبر انتخاب کنید.';
   $code=sprintf('%04d-%02d',(int)$y,(int)$mo);
  }
  if($n>99999) return 'شمارهٔ دوره معتبر نیست.';
  if ($wpdb->get_var($wpdb->prepare("SELECT loan_num FROM {$p} WHERE loan_num=%d",$n))) return 'دوره قبلاً وجود دارد.';
  if (!$n || !$txt('title') || !preg_match('/^14[0-9]{2}-(0[1-9]|1[0-2])$/',$code)) return 'شماره، عنوان و تاریخ دوره معتبر نیست.';
  if (!$wpdb->insert($p,['loan_num'=>$n,'title'=>$txt('title'),'period_code'=>$code,'created_at'=>current_time('mysql')])) return 'دوره تکراری است یا ذخیره نشد.';
  foreach(pz_loan_provinces_list() as $pr) $wpdb->insert($q,['loan_num'=>$n,'province'=>$pr,'allowed_mln'=>0]);
 } elseif ($action==='period_edit') {
  if (!pz_lm_owner() || !$txt('title')) return 'ویرایش عنوان دوره فقط در اختیار مدیر اصلی است.';
  if ($wpdb->update($p,['title'=>$txt('title')],['loan_num'=>$num])===false) return 'ویرایش دوره انجام نشد.';
 } elseif ($action==='activate') {
  if (!pz_lm_can_manage()) return 'دسترسی مدیریت دوره مجاز نیست.';
  update_option('pz_lm_active_period',$num,false);
  update_option('pz_lm_period_paused',0,false);
 } elseif ($action==='deactivate') {
  if(!pz_lm_can_manage())return 'دسترسی مدیریت دوره مجاز نیست.';
  if((int)get_option('pz_lm_active_period')!==$num)return 'فقط دورهٔ فعال قابل غیرفعال کردن است.';
  update_option('pz_lm_period_paused',1,false);
 } elseif ($action==='purge_request') {
  return pz_lm_purge_request(absint($_POST['req_id']??0),$txt('purge_confirm'));
 } elseif ($action==='trash_request' || $action==='restore_request') {
  return pz_lm_recycle_action(absint($_POST['req_id']??0),$action==='restore_request');
 } elseif ($action==='quota') {
  $pr=$txt('province'); $amount=$txt('amount');
  if(isset($_POST['amount_toman'])) {
   $t=str_replace([',','٬',' '],'',pz_loan_en_num($txt('amount_toman')));
   if(!ctype_digit($t) || (float)$t>2000000000000000 || (int)$t%1000000!==0) return 'بودجه را به تومان و مضرب یک میلیون وارد کنید؛ مثلاً 1,000,000,000 تومان.';
   $amount=(string)((int)$t/1000000);
  }
  if (!in_array($pr,pz_loan_provinces_list(),true) || !ctype_digit($amount) || (float)$amount>2000000000) return 'بودجه باید عدد صحیح نامنفی بر حسب میلیون تومان باشد.';
  $info=pz_loan_prov_quota_info($pr,$num);
  if ((int)$amount<$info['used_mln']) return 'بودجه نمی‌تواند کمتر از مبلغ رزروشدهٔ پرونده‌ها باشد.';
  if ($wpdb->replace($q,['loan_num'=>$num,'province'=>$pr,'allowed_mln'=>(int)$amount])===false) return 'ذخیره بودجه ناموفق بود.';
 } elseif ($action==='copy') {
  $from=absint($_POST['source']??0);
  if ($from===$num || !$wpdb->get_var($wpdb->prepare("SELECT loan_num FROM {$p} WHERE loan_num=%d",$from))) return 'دورهٔ مبدأ معتبر نیست.';
  // تنها افراد جدید افزوده می‌شوند؛ غیرفعال‌سازی‌های مقصد برنمی‌گردد.
  if ($wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$m} (loan_num,nid,active) SELECT %d,nid,1 FROM {$m} WHERE loan_num=%d AND active=1",$num,$from))===false) return 'کپی انجام نشد.';
 } elseif ($action==='import_members') {
  $file=$_FILES['members_file']??[];
  if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || ($file['size']??0)>2097152 || !preg_match('/\.(csv|xlsx)$/i',$file['name']??'')) return 'فایل CSV یا XLSX حداکثر دو مگابایت انتخاب کنید.';
  $parsed=pz_loan_read_raw_spreadsheet($file);
  if (!$parsed['ok'] || count($parsed['rows'])<2) return 'فایل قابل خواندن نیست یا خالی است.';
  $rows=$parsed['rows'];$headers=array_shift($rows);
  $keys=['nid','first_name','last_name','father','sh_num','emp_code','mobile','contract_type','province','workplace'];
  if (array_values($headers)!==$keys || count($rows)>5000) return 'عنوان ستون‌ها مطابق راهنما باشد؛ حداکثر ۵۰۰۰ ردیف.';
  $validated=[];
  foreach($rows as $idx=>$cells){
   $data=[];foreach($keys as $j=>$key)$data[$key]=sanitize_text_field($cells[$j]??'');
   $id=preg_replace('/\D/','',pz_loan_en_num($data['nid']));
   if(strlen($id)!==10 || !$data['first_name'] || !$data['last_name'] || (!pz_lm_owner() && pz_lm_protected($id))) return 'خطا در ردیف '.($idx+2).'؛ هیچ ردیفی وارد نشد.';
   $data['nid']=$id;$validated[]=$data;
  }
  $wpdb->query('START TRANSACTION');
  foreach($validated as $data){$id=$data['nid'];$r=pz_lm_import_member_row($id,$data,$num,pz_lm_actor()['nid']);
   if(!$r['ok']){$wpdb->query('ROLLBACK');return 'درون‌ریزی ناموفق: '.$r['msg'];}
  }
  $wpdb->query('COMMIT');
 } elseif ($action==='member') {
  if (strlen($nid)!==10) return 'کد ملی باید ۱۰ رقم باشد.';
  $data=[];
  foreach(['first_name','last_name','father','sh_num','emp_code','mobile','contract_type','province','workplace'] as $key) $data[$key]=$txt($key);
  if (!in_array($data['province'],pz_loan_provinces_list(),true)) return 'استان معتبر نیست.';
  if (!$data['first_name'] || !$data['last_name']) return 'نام و نام خانوادگی الزامی است.';
  // کد ملی شناسهٔ فرد است؛ جایگزینی با غیرفعال کردن قبلی و افزودن فرد جدید انجام می‌شود.
  if (!pz_loan_save_user_edit($nid,$data,'manager',pz_lm_actor()['nid'])) return 'ذخیرهٔ اطلاعات فرد انجام نشد.';
  if ($wpdb->replace($m,['loan_num'=>$num,'nid'=>$nid,'active'=>empty($_POST['active'])?0:1])===false) return 'ذخیرهٔ مجوز انجام نشد.';
 } elseif ($action==='rep') {
  if (!pz_lm_owner()) return 'تعیین مسئول و دسترسی فقط در اختیار مدیر اصلی است.';
  if (strlen($nid)!==10 || !in_array($txt('province'),pz_loan_provinces_list(),true) || pz_lm_protected($nid)) return 'کد ملی یا استان معتبر نیست؛ حساب‌های اصلی از اینجا تغییر نمی‌کنند.';
  if (!$txt('full_name') || !preg_match('/^09[0-9]{9}$/',$txt('mobile'))) return 'نام و شماره همراه معتبر وارد کنید.';
  $u=function_exists('pz_people_get')?pz_people_get($nid):null;
  if (!$u && function_exists('pz_people_add')) {
   $parts=explode(' ',$txt('full_name'),2);
   $res=pz_people_add(['nid'=>$nid,'first_name'=>$parts[0],'last_name'=>$parts[1]??'','mobile'=>$txt('mobile'),'region'=>$txt('province'),'active'=>1]);
   if (is_wp_error($res) || empty($res['ok'])) return 'ایجاد حساب ورود انجام نشد؛ اطلاعات کاربر را بررسی کنید.';
  }
  if ($u && function_exists('pz_people_update')) {
   $parts=explode(' ',$txt('full_name'),2);
   $uid=is_object($u)?$u->id:$u['id'];
   pz_people_update($uid,['first_name'=>$parts[0],'last_name'=>$parts[1]??'','mobile'=>$txt('mobile'),'region'=>$txt('province')]);
  }
  $table=pz_loan_reps_table(); $existing=$wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE nid=%s",$nid));
  $data=['full_name'=>$txt('full_name'),'province'=>$txt('province'),'mobile'=>$txt('mobile'),'is_super'=>0];
  if ($existing) $ok=$wpdb->update($table,$data,['id'=>$existing]);
  else { $data['nid']=$nid; $ok=$wpdb->insert($table,$data); }
  if ($ok===false) return 'ذخیرهٔ مسئول انجام نشد.';
  $disabled=get_option('pz_lm_disabled_reps',[]);
  $disabled[$nid]=empty($_POST['active'])?1:0; update_option('pz_lm_disabled_reps',$disabled,false);
 } elseif ($action==='cancel') {
  return pz_lm_cancel(absint($_POST['req_id']??0),$txt('reason'),['nid'=>pz_lm_actor()['nid']],sanitize_key($_POST['decision']??''));
 } else return 'عملیات معتبر نیست.';
 pz_lm_audit($action,['period'=>$num,'input'=>array_map('sanitize_text_field',array_diff_key(wp_unslash($_POST),['pz_lm_nonce'=>1,'_wp_http_referer'=>1]))]);
 return '';
}

function pz_lm_assets() {
 if(is_admin())wp_enqueue_style('pz-loan-font',PZ_URI.'/assets/css/fonts-sahel.css',[],PZ_VERSION);
 wp_enqueue_style('pz-select', PZ_URI.'/assets/css/pz-select.css',[],PZ_VERSION);
 wp_enqueue_script('pz-select', PZ_URI.'/assets/js/pz-select.js',[],PZ_VERSION,true);
 wp_enqueue_style('pz-loan-manage',PZ_URI.'/assets/css/loan-manage.css',['pz-select'],PZ_VERSION);
 wp_enqueue_script('pz-loan-manage',PZ_URI.'/assets/js/loan-manage.js',['pz-select'],PZ_VERSION,true);
}
add_action('admin_enqueue_scripts',function(){if(($_GET['page']??'')==='pz-loan')pz_lm_assets();});
add_action('wp_enqueue_scripts',function(){if(($_GET['t']??'')==='loan' || isset($_GET['loan']))pz_lm_assets();},30);
function pz_lm_counter($name,$label,$value,$min,$max) {
 echo '<label>'.esc_html($label).'<span class="lm-counter"><button type="button" data-lm-step="-1" aria-label="کاهش '.esc_attr($label).'">−</button><input type="number" name="'.esc_attr($name).'" value="'.(int)$value.'" min="'.(int)$min.'" max="'.(int)$max.'" step="1" required><button type="button" data-lm-step="1" aria-label="افزایش '.esc_attr($label).'">+</button></span></label>';
}
function pz_lm_money($mln) {
 $mln=(int)$mln;
 $human=$mln>=1000 ? rtrim(rtrim(number_format($mln/1000,3,'.',','),'0'),'.').' میلیارد تومان' : number_format($mln).' میلیون تومان';
 return '<span class="lm-money">'.esc_html(number_format($mln*1000000)).' تومان</span><small>'.esc_html($human).'</small>';
}
function pz_lm_get_form($base,$tab,$num=null,$class='lm-form-row') {
 echo '<form method="get" class="'.esc_attr($class).'">';
 $query=[];parse_str((string)wp_parse_url($base,PHP_URL_QUERY),$query);
 foreach($query as $key=>$val) if(is_scalar($val) && !in_array($key,['lm','period','lp','req_id','step','b_nid','g_nid','person'],true)) echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($val).'">';
 echo '<input type="hidden" name="lm" value="'.esc_attr($tab).'">';
 if($num!==null)echo '<input type="hidden" name="period" value="'.(int)$num.'">';
}
function pz_lm_select($name,$label,$choices,$value='') {
 echo '<label>'.esc_html($label).'<select name="'.esc_attr($name).'">';
 foreach($choices as $key=>$text)echo '<option value="'.esc_attr($key).'" '.selected((string)$value,(string)$key,false).'>'.esc_html($text).'</option>';
 echo '</select></label>';
}
function pz_lm_stats($num) {
 global $wpdb;
 $r=pz_loan_reqs_table();$c=pz_lm_table('cancellations');$m=pz_lm_table('members');
 $s=$wpdb->get_row($wpdb->prepare("SELECT COUNT(*) total,COALESCE(SUM(c.state='approved'),0) cancelled,COALESCE(SUM(c.state='pending'),0) pending,COALESCE(SUM(r.status='completed' AND (c.state IS NULL OR c.state!='approved')),0) complete,COALESCE(SUM(CASE WHEN c.state='approved' THEN 0 ELSE r.amount_mln END),0) amount FROM {$r} r LEFT JOIN {$c} c ON c.req_id=r.id WHERE r.loan_num=%d AND r.id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_recycle)",$num),ARRAY_A);
 $allowed=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$m} WHERE loan_num=%d AND active=1",$num));
 $active=(int)$s['total']-(int)$s['cancelled'];
 $cards=['افراد مجاز'=>$allowed,'پرونده‌های فعال'=>$active,'تکمیل‌شده'=>(int)$s['complete'],'در حال تکمیل'=>max(0,$active-(int)$s['complete']),'در انتظار تأیید لغو'=>(int)$s['pending'],'لغوشده'=>(int)$s['cancelled']];
 echo '<div class="lm-stats">';foreach($cards as $label=>$value)echo '<div class="lm-stat"><b>'.number_format($value).'</b><span>'.esc_html($label).'</span></div>';echo '<div class="lm-stat"><b>'.number_format((int)$s['amount']).'</b><span>میلیون تومان رزروشده</span></div></div>';
}
function pz_lm_dashboard($base) {
 if(!pz_lm_can_manage()){echo '<p>مدیریت وام برای شما فعال نیست.</p>';return;}
 pz_lm_install();global $wpdb;
 $i=pz_loan_current_info();$num=absint($_GET['period']??$i['num']);$tab=sanitize_key($_GET['lm']??'home');
 if(in_array($tab,['edit','new'],true)) {
  if(!pz_lm_cap('write')){echo '<p>اختیار ثبت و ویرایش غیرفعال است.</p>';return;}
  $a=pz_lm_actor();$province=sanitize_text_field(wp_unslash($_GET['province']??''));
  if($tab==='edit'){
   $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.pz_loan_reqs_table().' WHERE id=%d',absint($_GET['req_id']??0)),ARRAY_A);
   if(!$row || pz_lm_is_trashed($row['id'])){echo '<p>پرونده یافت نشد یا در سطل بازیافت است.</p>';return;}
   if(!pz_lm_owner() && (pz_lm_protected($row['b_nid']) || pz_lm_protected($row['g_nid']))){echo '<p>ویرایش حساب بالادستی مجاز نیست.</p>';return;}
   $province=$row['province'];
  }
  if(!in_array($province,pz_loan_provinces_list(),true)){echo '<p>استان را انتخاب کنید.</p>';return;}
  echo '<a href="'.esc_url(add_query_arg('lm','requests',$base)).'">بازگشت به پرونده‌ها</a>';
  pz_loan_render_portal(['nid'=>$a['nid'],'is_hr'=>true,'province'=>$province,'base_url'=>add_query_arg(['lm'=>$tab,'province'=>$province],$base)]);return;
 }
 $tabs=['home'=>'نمای کلی و آمار','requests'=>'پرونده‌های وام','quota'=>'بودجهٔ استان‌ها','members'=>'افراد مجاز دریافت وام','periods'=>'دوره‌های وام','reps'=>'مسئولان رفاهی استان‌ها','access'=>'سطوح دسترسی','log'=>'گزارش فعالیت‌ها'];
 if(pz_lm_owner())$tabs['trash']='سطل بازیافت';
 foreach(['requests'=>'view','quota'=>'quota','members'=>'members','periods'=>'periods'] as $key=>$cap)if(!pz_lm_cap($cap))unset($tabs[$key]);
 if(!isset($tabs[$tab]))$tab='home';
 echo '<div class="pzl-lm">';
 if(!empty($_POST['lm_action'])){$err=pz_lm_post($num);echo '<div role="status" class="lm-notice '.($err?'is-error':'').'">'.esc_html($err?:'عملیات با موفقیت ذخیره شد.').'</div>';}
 $periods=$wpdb->get_results('SELECT * FROM '.pz_lm_table('periods').' ORDER BY loan_num DESC',ARRAY_A);
 echo '<header class="lm-card"><h2 class="lm-title">تسهیلات و وام رفاهی کارکنان · وام '.(int)$num.'<small>مدیریت مرکزی · '.(get_option('pz_lm_period_paused',0)?'ثبت وام جدید متوقف · آخرین دوره: ':'دورهٔ فعال ثبت وام: ').''.esc_html($i['subtitle']).'</small></h2><nav class="lm-nav" aria-label="بخش‌های مدیریت وام">';
 foreach($tabs as $key=>$label)echo '<a class="pzl-btn" '.($tab===$key?'aria-current="page"':'').' href="'.esc_url(add_query_arg(['lm'=>$key,'period'=>$num],$base)).'">'.esc_html($label).'</a>';
 echo '</nav><div style="margin-top:18px">';pz_lm_get_form($base,$tab,null,'lm-period-filter');$opts=[];foreach($periods as $p)$opts[$p['loan_num']]=$p['title'].' · '."\u{200E}".$p['period_code']."\u{200E}";pz_lm_select('period','دورهٔ مورد مشاهده',$opts,$num);echo '<button class="pzl-btn">نمایش دوره</button></form></div></header><main class="lm-card"><h2>'.esc_html($tabs[$tab]).'</h2>';
 if($tab==='home') {
  pz_lm_stats($num);
  echo '<h3>آخرین پرونده‌های این دوره</h3>';
  pz_lm_requests($base,$num,true);
 } elseif($tab==='requests') {pz_lm_stats($num);pz_lm_requests($base,$num);}
 elseif($tab==='quota') {
  echo '<div class="lm-table-scroll"><table><thead><tr><th>استان</th><th>مسئول رفاهی فعال</th><th>بودجهٔ کل استان (تومان)</th><th>مصرف‌شده / رزروشده</th><th>ماندهٔ قابل ثبت</th></tr></thead><tbody>';
  $reps=$wpdb->get_results('SELECT * FROM '.pz_loan_reps_table(),ARRAY_A);$disabled=get_option('pz_lm_disabled_reps',[]);
  foreach(pz_loan_provinces_list() as $pr){$q=pz_loan_prov_quota_info($pr,$num);$names=[];foreach($reps as $rep)if(empty($rep['is_super']) && empty($disabled[$rep['nid']]) && pz_loan_same_prov($pr,$rep['province']))$names[]=$rep['full_name'];
   echo '<tr><td><b>'.esc_html($pr).'</b></td><td>'.esc_html(implode('، ',$names)?:'مسئول تعیین نشده').'</td><td>';
   pz_lm_form('quota',$num);echo '<input type="hidden" name="province" value="'.esc_attr($pr).'"><label class="lm-budget-label">بودجه به تومان<input name="amount_toman" inputmode="numeric" data-lm-money value="'.esc_attr(number_format($q['allowed_toman'])).'" required></label><small class="lm-budget-hint" data-lm-money-label>'.wp_strip_all_tags(pz_lm_money($q['allowed_mln'])).'</small>';pz_lm_submit('ذخیره بودجه');
   echo '</td><td>'.pz_lm_money($q['used_mln']).'</td><td>'.pz_lm_money($q['remaining_mln']).'</td></tr>';
  }echo '</tbody></table></div>';
 } elseif($tab==='periods') {
  if(pz_lm_can_manage()){
   $next=(int)$wpdb->get_var('SELECT COALESCE(MAX(loan_num),0)+1 FROM '.pz_lm_table('periods'));
   $latest=$periods[0]??['period_code'=>'1405-09'];$ym=explode('-',$latest['period_code']);$year=(int)$ym[0];$month=(int)($ym[1]??9)+1;if($month>12){$year++;$month=1;}
   echo '<section class="lm-box"><h3>ایجاد دورهٔ جدید وام</h3><p class="lm-muted">شمارهٔ بعدی آماده است؛ سال و ماه را جدا انتخاب کنید. پس از ایجاد، دوره را با دکمهٔ «فعال کردن» برای ثبت وام انتخاب کنید.</p>';
   pz_lm_form('period',$num);pz_lm_counter('new_num','شمارهٔ دوره',$next,1,99999);pz_lm_counter('period_year','سال شمسی',$year,1400,1499);pz_lm_counter('period_month','ماه (۱ تا ۱۲)',$month,1,12);pz_lm_field('title','عنوان دوره','وام '.$next);pz_lm_submit('ایجاد دوره جدید');echo '<small>دورهٔ جدید با بودجهٔ صفر ساخته می‌شود؛ افراد مجاز را می‌توانید از دورهٔ قبل کپی کنید. شمارهٔ عنوان سایت با دورهٔ فعال تغییر می‌کند، نه صرفاً با ایجاد دوره.</small></section>';
  }
  echo '<div class="lm-table-scroll"><table><thead><tr><th>شمارهٔ دوره</th><th>عنوان</th><th>سال</th><th>ماه</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>';
  foreach($periods as $p){$ym=explode('-',$p['period_code']);$active=(int)get_option('pz_lm_active_period')===(int)$p['loan_num'] && !get_option('pz_lm_period_paused',0);echo '<tr><td>'.(int)$p['loan_num'].'</td><td>'.esc_html($p['title']).'</td><td>'.esc_html($ym[0]??'').'</td><td>'.esc_html($ym[1]??'').'</td><td><span class="lm-badge">'.($active?'دورهٔ فعال':(((int)get_option('pz_lm_active_period')===(int)$p['loan_num'] && get_option('pz_lm_period_paused',0))?'غیرفعال':'آرشیو / آماده')).'</span></td><td>';
   if(pz_lm_can_manage()){echo '<div class="lm-row-actions lm-period-actions">';if(pz_lm_owner()){pz_lm_form('period_edit',$p['loan_num']);pz_lm_field('title','ویرایش عنوان',$p['title']);pz_lm_submit('ذخیره عنوان');}pz_lm_form($active?'deactivate':'activate',$p['loan_num']);echo '<button class="pzl-btn '.($active?'danger':'').'" data-lm-confirm="وضعیت دوره تغییر کند؟">'.($active?'غیرفعال کردن':'فعال کردن').'</button></form></div>';}echo '</td></tr>';
  }echo '</tbody></table></div>';
 } elseif($tab==='members') {pz_lm_members_ui($base,$num,$periods);}
 elseif($tab==='reps') {pz_lm_reps_ui($base,$num);}
 elseif($tab==='access') {pz_lm_access_ui();pz_lm_permissions_ui($num);}
 elseif($tab==='trash') {pz_lm_recycle_ui($num);}
 elseif($tab==='log') {
  $rows=$wpdb->get_results('SELECT * FROM '.pz_lm_table('audit').' ORDER BY id DESC LIMIT 500',ARRAY_A);
  echo '<p class="lm-muted">۵۰۰ رویداد آخر؛ سوابق کامل در بانک اطلاعات نگهداری می‌شود.</p><div class="lm-table-scroll"><table><thead><tr><th>زمان</th><th>کاربر</th><th>عملیات</th><th>جزئیات</th></tr></thead><tbody>';
  foreach($rows as $r)echo '<tr><td>'.esc_html($r['created_at']).'</td><td>'.esc_html($r['actor']).'</td><td>'.esc_html($r['action']).'</td><td><details><summary>مشاهده جزئیات</summary><pre>'.esc_html($r['detail']).'</pre></details></td></tr>';echo '</tbody></table></div>';
 }
 echo '</main></div>';
}
function pz_lm_members_ui($base,$num,$periods) {
 global $wpdb;
 echo '<section class="lm-box"><h3>قسمت درون‌ریزی افراد دریافت وام</h3><p class="lm-muted">فایل CSV یا XLSX انتخاب کنید؛ حداکثر ۲ مگابایت و ۵۰۰۰ ردیف. سطر اول فایل باید شامل ستون‌های زیر باشد. شماره‌ها را در اکسل به صورت متن ذخیره کنید.</p><code>nid,first_name,last_name,father,sh_num,emp_code,mobile,contract_type,province,workplace</code><form method="post" enctype="multipart/form-data" class="lm-form-row" style="margin-top:16px">';wp_nonce_field('pz_lm','pz_lm_nonce');echo '<input type="hidden" name="lm_action" value="import_members"><input type="hidden" name="period" value="'.(int)$num.'"><label>انتخاب فایل افراد مجاز<input type="file" name="members_file" accept=".csv,.xlsx" required></label><button class="pzl-btn">شروع درون‌ریزی افراد</button><a class="lm-action ghost" download="loan-members-template.csv" href="'.esc_attr(PZ_URI.'/assets/loan-members-template.csv').'">دانلود فایل نمونه CSV</a></form></section>';
 echo '<section class="lm-box"><h3>کپی افراد مجاز از دورهٔ قبل</h3>';pz_lm_form('copy',$num);$choices=[];foreach($periods as $p)if((int)$p['loan_num']!==$num)$choices[$p['loan_num']]=$p['title'];if($choices){pz_lm_select('source','دورهٔ مبدأ',$choices);pz_lm_submit('کپی افراد به این دوره');}else echo '<p>هنوز دورهٔ دیگری برای کپی وجود ندارد.</p></form>';echo '</section>';
 $edit=preg_replace('/\D/','',$_GET['person']??'');$person=$edit?pz_loan_get_person($edit):[];if($edit && !pz_lm_owner() && pz_lm_protected($edit))$person=[];
 echo '<section class="lm-box" id="lm-person-form"><h3>'.($person?'ویرایش فرد و مجوز دوره':'افزودن فرد جدید به افراد مجاز').'</h3>';
 pz_lm_form('member',$num);echo '<div class="lm-form-grid" style="width:100%">';pz_lm_field('nid','کد ملی',$person['nid']??'');
 foreach(['first_name'=>'نام','last_name'=>'نام خانوادگی','father'=>'نام پدر','sh_num'=>'شماره شناسنامه','emp_code'=>'کد پرسنلی','mobile'=>'شماره همراه','contract_type'=>'نوع قرارداد','province'=>'استان','workplace'=>'محل خدمت'] as $k=>$label)pz_lm_field($k,$label,$person[$k]??'','text',in_array($k,['first_name','last_name','province'],true));
 echo '</div><label class="lm-check"><input type="checkbox" name="active" value="1" '.checked(!$edit || pz_lm_member($edit,$num),true,false).'>مجاز در این دوره</label>';pz_lm_submit($person?'ذخیره ویرایش فرد':'افزودن فرد جدید');echo '<small>برای بازنشستگی یا استعفا، مجوز همین فرد را غیرفعال کنید. فرد جایگزین با کد ملی خودش افزوده می‌شود؛ سوابق قبلی محفوظ است.</small></section>';
 echo '<h3>فهرست افراد مجاز دوره</h3><div class="lm-table-scroll"><table><thead><tr><th>ردیف</th><th>کد ملی</th><th>نام و نام خانوادگی</th><th>استان</th><th>مجوز دوره</th><th>عملیات</th></tr></thead><tbody>';
 $rows=$wpdb->get_results($wpdb->prepare('SELECT * FROM '.pz_lm_table('members').' WHERE loan_num=%d ORDER BY id DESC',$num),ARRAY_A);
 foreach($rows as $j=>$r){$p=pz_loan_get_person($r['nid']);echo '<tr><td>'.($j+1).'</td><td dir="ltr">'.esc_html($r['nid']).'</td><td>'.esc_html(($p['first_name']??'').' '.($p['last_name']??'')).'</td><td>'.esc_html($p['province']??'').'</td><td><span class="lm-badge">'.($r['active']?'مجاز':'غیرفعال').'</span></td><td><a class="lm-action ghost" href="'.esc_url(add_query_arg(['lm'=>'members','period'=>$num,'person'=>$r['nid']],$base).'#lm-person-form').'">ویرایش / تغییر مجوز</a></td></tr>';}
 if(!$rows)echo '<tr><td colspan="6">فردی در این دوره ثبت نشده؛ از کادرهای بالای همین صفحه استفاده کنید.</td></tr>';echo '</tbody></table></div>';
}
function pz_lm_reps_ui($base,$num) {
 global $wpdb;
 $rows=$wpdb->get_results('SELECT * FROM '.pz_loan_reps_table().' WHERE is_super=0 ORDER BY province,full_name',ARRAY_A);$disabled=get_option('pz_lm_disabled_reps',[]);
 if(pz_lm_owner()){
  $edit=preg_replace('/\D/','',$_GET['rep']??'');$person=[];foreach($rows as $r)if($r['nid']===$edit)$person=$r;
  echo '<section class="lm-box" id="lm-rep-form"><h3>افزودن / ویرایش مسئول رفاهی استان</h3><p class="lm-muted">مسئول فقط از panel به پرونده‌های استان تعیین‌شده دسترسی دارد. حساب مدیریتی HR یا وردپرس به او داده نمی‌شود.</p>';
  pz_lm_form('rep',$num);foreach(['nid'=>'کد ملی','full_name'=>'نام و نام خانوادگی','mobile'=>'شماره همراه','province'=>'استان مسئولیت'] as $k=>$label)pz_lm_field($k,$label,$person[$k]??'');echo '<label class="lm-check"><input type="checkbox" name="active" value="1" '.checked(!$person || empty($disabled[$person['nid']]),true,false).'>دسترسی مسئول فعال باشد</label>';pz_lm_submit($person?'ذخیره مسئول':'افزودن مسئول استان');echo '</section>';
 }
 echo '<h3>فهرست مسئولان استانی</h3><div class="lm-table-scroll"><table><thead><tr><th>نام</th><th>کد ملی</th><th>همراه</th><th>استان مسئولیت</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>';
 foreach($rows as $r){echo '<tr><td>'.esc_html($r['full_name']).'</td><td>'.esc_html($r['nid']).'</td><td>'.esc_html($r['mobile']).'</td><td>'.esc_html($r['province']).'</td><td>'.(!empty($disabled[$r['nid']])?'غیرفعال':'فعال در panel').'</td><td>';if(pz_lm_owner())echo '<a class="lm-action ghost" href="'.esc_url(add_query_arg(['lm'=>'reps','period'=>$num,'rep'=>$r['nid']],$base).'#lm-rep-form').'">ویرایش مسئول / دسترسی استان</a>';echo '</td></tr>';}
 if(!$rows)echo '<tr><td colspan="6">مسئول استانی ثبت نشده است؛ مدیران مرکزی در صفحهٔ «سطوح دسترسی» معرفی شده‌اند.</td></tr>';echo '</tbody></table></div>';
}
function pz_lm_access_ui() {
 echo '<div class="lm-role-grid">';
 foreach(['مدیر اصلی'=>'مدیریت کامل؛ حساب‌های بالادستی محافظت می‌شوند.','مدیر اجرایی'=>'مدیریت مرکزی طبق اختیارات انتخاب‌شده؛ لغو با علت الزامی.','مسئول رفاهی استان'=>'فقط پنل و استان خودش؛ درخواست لغو با علت و تأیید مدیر.'] as $title=>$text)echo '<section class="lm-box"><h3>'.esc_html($title).'</h3><p>'.esc_html($text).'</p></section>';
 echo '</div><div class="lm-table-scroll"><table><thead><tr><th>قابلیت</th><th>مدیر اصلی</th><th>مدیر اجرایی</th><th>مسئول استان</th></tr></thead><tbody>';
 foreach(pz_lm_cap_labels() as $cap=>$label){echo '<tr><th>'.esc_html($label).'</th><td>دارد</td><td>'.(pz_lm_cap($cap,'executive')?'دارد':'ندارد').'</td><td>'.(pz_lm_cap($cap,'officer')?'فقط استان خود':'ندارد').'</td></tr>';}
 foreach(['تعیین نقش و اختیارات','سطل بازیافت و حذف دائمی'] as $label)echo '<tr><th>'.esc_html($label).'</th><td>دارد</td><td>ندارد</td><td>ندارد</td></tr>';
 echo '</tbody></table></div>';
}
function pz_lm_requests($base,$num,$compact=false) {
 if(!pz_lm_cap('view')){echo '<p>اختیار مشاهده پرونده‌ها غیرفعال است.</p>';return;}
 global $wpdb;$r=pz_loan_reqs_table();$c=pz_lm_table('cancellations');
 $search=sanitize_text_field(wp_unslash($_GET['search']??''));$pr=sanitize_text_field(wp_unslash($_GET['province']??''));$state=sanitize_key($_GET['state']??'');
 $sorts=['id'=>'r.id','borrower'=>'r.b_last_name','province'=>'r.province','amount'=>'r.amount_mln','guarantor'=>'r.g_last_name','loan'=>'r.loan_num','status'=>'r.status'];$sort=sanitize_key($_GET['sort']??'id');if(!isset($sorts[$sort]))$sort='id';$dir=strtolower($_GET['order']??'desc')==='asc'?'ASC':'DESC';
 $where=$wpdb->prepare('r.loan_num=%d',$num)." AND r.id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_recycle)";
 if($pr)$where.=$wpdb->prepare(' AND r.province=%s',$pr);
 if($search){$like='%'.$wpdb->esc_like($search).'%';$where.=$wpdb->prepare(' AND (r.b_nid LIKE %s OR r.b_first_name LIKE %s OR r.b_last_name LIKE %s OR r.g_nid LIKE %s OR r.g_last_name LIKE %s)',$like,$like,$like,$like,$like);}
 if(in_array($state,['step2_guarantor','step3_form','completed'],true))$where.=$wpdb->prepare(' AND r.status=%s AND (c.state IS NULL OR c.state!=%s)',$state,'approved');if(in_array($state,['pending','approved','rejected'],true))$where.=$wpdb->prepare(' AND c.state=%s',$state);
 $count=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$r} r LEFT JOIN {$c} c ON c.req_id=r.id WHERE {$where}");$page=max(1,absint($_GET['lp']??1));$limit=$compact?10:50;$offset=$compact?0:($page-1)*$limit;
 $rows=$wpdb->get_results("SELECT r.*,c.state AS cancel_state,c.reason FROM {$r} r LEFT JOIN {$c} c ON c.req_id=r.id WHERE {$where} ORDER BY {$sorts[$sort]} {$dir},r.id DESC LIMIT {$limit} OFFSET {$offset}",ARRAY_A);
 if(!$compact){
  echo '<section class="lm-box"><h3>ثبت وام جدید برای استان</h3>';pz_lm_get_form($base,'new');$choices=array_combine(pz_loan_provinces_list(),pz_loan_provinces_list());pz_lm_select('province','استان وام‌گیرنده',$choices);echo '<button class="pzl-btn">شروع ثبت وام در دورهٔ فعال</button></form></section><section class="lm-box"><h3>جستجو، فیلتر و مرتب‌سازی پرونده‌ها</h3>';
  pz_lm_get_form($base,'requests',$num);pz_lm_field('search','نام / کد ملی وام‌گیرنده یا ضامن',$search,'text',false);pz_lm_select('province','استان',[''=>'همه استان‌ها']+$choices,$pr);pz_lm_select('state','وضعیت پرونده',[''=>'همه وضعیت‌ها','step2_guarantor'=>'در انتظار ضامن','step3_form'=>'در انتظار مدارک','completed'=>'تکمیل‌شده','pending'=>'درخواست لغو','approved'=>'لغوشده','rejected'=>'لغو ردشده'],$state);pz_lm_select('sort','مرتب‌سازی بر اساس',['id'=>'شناسه / زمان ثبت','borrower'=>'وام‌گیرنده','loan'=>'شماره وام','amount'=>'مبلغ وام','guarantor'=>'ضامن','province'=>'استان','status'=>'وضعیت'],$sort);pz_lm_select('order','ترتیب نمایش',['desc'=>'نزولی','asc'=>'صعودی'],strtolower($dir));echo '<button class="pzl-btn">اعمال و جستجو</button></form></section>';
 }
 echo '<div class="lm-actions"><span>تعداد نتایج: '.number_format($count).' · '.($compact?'۱۰ پروندهٔ آخر':'صفحه '.$page).'</span><button type="button" class="pzl-btn ghost" onclick="window.print()">چاپ جدول</button><button type="button" class="pzl-btn ghost" data-lm-export>خروجی CSV این صفحه (Excel)</button></div><div class="lm-table-scroll"><table class="lm-requests-table" data-lm-export-table><thead><tr>';
 foreach(['id'=>'شناسه','loan'=>'نوبت وام','borrower'=>'وام‌گیرنده','province'=>'استان','amount'=>'مبلغ وام','guarantor'=>'ضامن','status'=>'وضعیت','actions'=>'عملیات'] as $key=>$label){echo '<th>';if(isset($sorts[$key]))echo '<a href="'.esc_url(add_query_arg(['lm'=>'requests','period'=>$num,'sort'=>$key,'order'=>$sort===$key && $dir==='ASC'?'desc':'asc','lp'=>1],$_SERVER['REQUEST_URI']??$base)).'">'.esc_html($label).' '.($sort===$key?($dir==='ASC'?'↑':'↓'):'↕').'</a>';else echo esc_html($label);echo '</th>';}
 echo '</tr></thead><tbody>';
 $statuses=['step2_guarantor'=>'در انتظار ضامن','step3_form'=>'در انتظار مدارک','completed'=>'تکمیل‌شده','pending'=>'در انتظار تأیید لغو','approved'=>'لغوشده','rejected'=>'لغو رد شده'];
 foreach($rows as $row){$status=$statuses[$row['cancel_state']?:$row['status']]??$row['status'];echo '<tr><td>'.(int)$row['id'].'</td><td>وام '.(int)$row['loan_num'].'</td><td><b>'.esc_html($row['b_first_name'].' '.$row['b_last_name']).'</b><small dir="ltr">'.esc_html($row['b_nid']).'</small></td><td>'.esc_html($row['province']).'</td><td>'.pz_lm_money($row['amount_mln']).'</td><td><b>'.esc_html(trim($row['g_first_name'].' '.$row['g_last_name'])?:'ثبت نشده').'</b><small dir="ltr">'.esc_html($row['g_nid']).'</small></td><td><span class="lm-badge">'.esc_html($status).'</span></td><td><div class="lm-row-actions">';
  $url=add_query_arg(['lm'=>'edit','period'=>$num,'req_id'=>$row['id'],'step'=>'borrower','b_nid'=>$row['b_nid']],$base);
  $protected=!pz_lm_owner() && (pz_lm_protected($row['b_nid']) || pz_lm_protected($row['g_nid']));
  if($protected){echo '<span class="lm-badge">حساب بالادستی · فقط مشاهده</span>';} elseif($row['cancel_state']!=='approved'){
   echo '<a class="lm-action ghost" href="'.esc_url($url).'">ویرایش پرونده</a><a class="lm-action ghost" href="'.esc_url(add_query_arg(['step'=>'form','b_nid'=>false],$url)).'">مدارک / فرم تعهد / چاپ</a>';
   if($row['signed_form_path'])echo '<a class="lm-action ghost" target="_blank" rel="noopener" href="'.esc_url($row['signed_form_path']).'">مشاهده مدرک امضاشده</a>';
   pz_lm_form('cancel',$num);echo '<input type="hidden" name="req_id" value="'.(int)$row['id'].'"><input type="hidden" name="decision" value="'.(pz_lm_owner()?'direct':'reasoned').'">';
   if(!pz_lm_owner())pz_lm_field('reason','علت لغو (الزامی)');
   echo '<button class="pzl-btn danger" data-lm-confirm="پرونده لغو و مبلغ به بودجهٔ استان برگردانده شود؟ سابقه حفظ می‌شود.">'.(pz_lm_owner()?'لغو مستقیم':'لغو با ثبت علت').'</button></form>';
   if($row['cancel_state']==='pending'){pz_lm_form('cancel',$num);echo '<input type="hidden" name="req_id" value="'.(int)$row['id'].'"><input type="hidden" name="decision" value="rejected">';pz_lm_submit('رد درخواست لغو');echo '<small>علت درخواست مسئول: '.esc_html($row['reason']).'</small>';}
  }else echo '<span class="lm-badge">سابقه محفوظ · مبلغ آزاد شده</span>';
  if(pz_lm_owner()){pz_lm_form('trash_request',$num);echo '<input type="hidden" name="req_id" value="'.(int)$row['id'].'"><button class="pzl-btn danger" data-lm-confirm="پرونده به سطل بازیافت منتقل شود؟ مدارک و اطلاعات حفظ می‌شوند و امکان بازگردانی وجود دارد.">انتقال به سطل بازیافت</button></form>';}
  echo '</div></td></tr>';
 }
 if(!$rows)echo '<tr><td colspan="8">پرونده‌ای با این شرایط پیدا نشد.</td></tr>';echo '</tbody></table></div>';
 if($compact)echo '<div class="lm-actions" style="margin-top:18px"><a class="pzl-btn" href="'.esc_url(add_query_arg(['lm'=>'requests','period'=>$num],$base)).'">مشاهده و مدیریت همه پرونده‌ها</a></div>';
 else{echo '<nav class="lm-pagination">';if($page>1)echo '<a class="pzl-btn ghost" href="'.esc_url(add_query_arg('lp',$page-1,$_SERVER['REQUEST_URI'])).'">صفحه قبل</a>';echo '<span>صفحه '.$page.' از '.max(1,(int)ceil($count/50)).'</span>';if($page*50<$count)echo '<a class="pzl-btn ghost" href="'.esc_url(add_query_arg('lp',$page+1,$_SERVER['REQUEST_URI'])).'">صفحه بعد</a>';echo '</nav>';}
}
add_action('admin_menu',function(){
 add_menu_page('مدیریت وام رفاهی','وام رفاهی کارکنان','manage_options','pz-loan',function(){pz_lm_dashboard(admin_url('admin.php?page=pz-loan'));},'dashicons-money-alt',27);
 foreach(['requests'=>'پرونده‌های وام','quota'=>'بودجهٔ استان‌ها','members'=>'افراد مجاز','periods'=>'دوره‌های وام','reps'=>'مسئولان رفاهی','access'=>'سطوح دسترسی'] as $tab=>$label)add_submenu_page('pz-loan',$label,$label,'manage_options','pz-loan&lm='.$tab,function()use($tab){$_GET['lm']=$tab;pz_lm_dashboard(admin_url('admin.php?page=pz-loan'));});
});
