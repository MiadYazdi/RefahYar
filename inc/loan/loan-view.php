<?php
/**
 * سامانهٔ تسهیلات و وام رفاهی کارکنان — نمای کاربر در پنل (/panel/?loan=1) و کارتابل (/hr/?view=svc&t=loan) — نسخه ۶.۱۷.۱
 *
 * هماهنگ ۱۰۰٪ با طراحی کارت ثبت‌نام خودرو (نوار مراحل دایره‌ای نقطه‌چین، کادرهای هم‌اندازه،
 * دکمه‌های گرادیان سبز جمع‌وجور، حالت شب و روز استاندارد قالب و ارقام انگلیسی).
 *
 * @package RefahYar
 * @since   6.17.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * پردازش ارسال فرم‌های سامانهٔ وام رفاهی (گام ۱، گام ۲، ویرایش، بارگذاری فرم تعهد)
 */
function pz_loan_handle_post_actions( $rep_ctx, $base_url ) {
 if ($_SERVER['REQUEST_METHOD']!=='POST') return ['err'=>'','ok'=>'','redirect'=>''];
 global $wpdb;
 // قفل نوشتن برای جلوگیری از ثبت هم‌زمان بیش از بودجه.
 $lock=$wpdb->prefix.'pz_loan_write';
 if (!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,10)',$lock))) return ['err'=>'سامانه مشغول است، دوباره تلاش کنید.','ok'=>'','redirect'=>''];
 try { return pz_loan_handle_post_actions_locked($rep_ctx,$base_url); }
 finally { $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock)); }
}
function pz_loan_handle_post_actions_locked( $rep_ctx, $base_url ) {
 if(function_exists('pz_lr_live') && pz_lr_live() && !pz_lr_allowed($rep_ctx['nid']??''))return ['err'=>'مجوز ثبت اطلاعات وام ندارید.','ok'=>'','redirect'=>''];
	if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || empty( $_POST['pz_loan_action'] ) ) {
		return [ 'err' => '', 'ok' => '', 'redirect' => '' ];
	}

	if ( ! wp_verify_nonce( $_POST['pz_loan_nonce'] ?? '', 'pz_loan_front' ) ) {
		return [ 'err' => 'نشست شما منقضی شده است. لطفاً صفحه را تازه کنید.', 'ok' => '', 'redirect' => '' ];
	}

	global $wpdb;
	$act      = sanitize_key( wp_unslash( $_POST['pz_loan_action'] ) );
	$cap_role=pz_lm_can_manage()?null:'officer';
 if(!pz_lm_cap(in_array($act,['request_cancel','direct_cancel'],true)?'cancel':'write',$cap_role))return ['err'=>'این اختیار برای نقش شما غیرفعال است.','ok'=>'','redirect'=>''];
	$rep_nid  = $rep_ctx['nid'];
	$rep_prov = $rep_ctx['province'];
	$l_info   = pz_loan_current_info();
 if (!empty($_POST['req_id'])) {
  $id=absint($_POST['req_id']);
  $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.pz_loan_reqs_table().' WHERE id=%d',$id),ARRAY_A);
  if (!$row || pz_lm_is_trashed($id) || !pz_lm_scope($row,$rep_ctx)) return ['err'=>'دسترسی به پرونده مجاز نیست.','ok'=>'','redirect'=>''];
  if (!pz_lm_owner() && pz_lm_can_manage() && (pz_lm_protected($row['b_nid']) || pz_lm_protected($row['g_nid']))) return ['err'=>'ویرایش حساب‌های بالادستی مجاز نیست.','ok'=>'','redirect'=>''];
  $state=$wpdb->get_var($wpdb->prepare('SELECT state FROM '.pz_lm_table('cancellations').' WHERE req_id=%d',$id));
  if ($state==='approved') return ['err'=>'این پرونده لغو شده و فقط برای حفظ سابقه نگهداری می‌شود.','ok'=>'','redirect'=>''];
  if ($act==='submit_borrower' && preg_replace('/\D/','',$_POST['b_nid']??'')!==$row['b_nid']) return ['err'=>'تغییر هویت پرونده مجاز نیست؛ فرد جایگزین باید پروندهٔ مستقل داشته باشد.','ok'=>'','redirect'=>''];
  $l_info['num']=(int)$row['loan_num'];
  $l_info['period_code']=$row['period_code'];
 }
 if ($act==='request_cancel' || $act==='direct_cancel') {
  $err=pz_lm_cancel(absint($_POST['req_id']??0),sanitize_text_field(wp_unslash($_POST['reason']??'')),$rep_ctx,$act==='direct_cancel'?'direct':'request');
  return ['err'=>$err,'ok'=>$err?'':($act==='direct_cancel'?'پرونده لغو شد و مبلغ به بودجهٔ استان بازگشت.':'درخواست لغو ثبت شد و منتظر تأیید مدیریت است.'),'redirect'=>''];
 }
 if (!pz_lm_owner() && $act==='save_user_edit') {
  foreach (['edit_nid'] as $key) if (!empty($_POST[$key]) && pz_lm_protected(preg_replace('/\D/','',$_POST[$key]))) return ['err'=>'ویرایش مشخصات هویتی این حساب فقط توسط مدیر اصلی مجاز است؛ برای ثبت وام از فرم وام‌گیرنده استفاده کنید.','ok'=>'','redirect'=>''];
 }


	/* ─── ۱) ذخیرهٔ ویرایش اطلاعات (وام‌گیرنده یا ضامن) در جدول useredite ─── */
	if ( $act === 'save_user_edit' ) {
		$target_nid = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $_POST['edit_nid'] ?? '' ) : preg_replace( '/\D+/', '', (string) ( $_POST['edit_nid'] ?? '' ) );
		$role       = sanitize_key( $_POST['edit_role'] ?? 'borrower' );
		$req_id     = (int) ( $_POST['req_id'] ?? 0 );

		if ( strlen( $target_nid ) !== 10 ) {
			return [ 'err' => 'کد ملی معتبر نیست.', 'ok' => '', 'redirect' => '' ];
		}

		$person = pz_loan_get_person( $target_nid );
		if ( ! $person ) {
			return [ 'err' => 'کد ملی در بانک اطلاعات یافت نشد.', 'ok' => '', 'redirect' => '' ];
		}
		if ( $person['province'] !== '' && $rep_prov !== '' && ! pz_loan_same_prov( $person['province'], $rep_prov ) ) {
			return [ 'err' => 'شما مجاز به ویرایش اطلاعات کارکنان سایر استان‌ها نیستید.', 'ok' => '', 'redirect' => '' ];
		}

		$edit_data = [
			'first_name'    => sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ),
			'last_name'     => sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ),
			'father'        => sanitize_text_field( wp_unslash( $_POST['father'] ?? '' ) ),
			'sh_num'        => pz_loan_en_num( sanitize_text_field( wp_unslash( $_POST['sh_num'] ?? '' ) ) ),
			'emp_code'      => pz_loan_en_num( sanitize_text_field( wp_unslash( $_POST['emp_code'] ?? '' ) ) ),
			'mobile'        => pz_loan_en_num( sanitize_text_field( wp_unslash( $_POST['mobile'] ?? '' ) ) ),
			'contract_type' => sanitize_text_field( wp_unslash( $_POST['contract_type'] ?? '' ) ),
			'province'      => $person['province'] !== '' ? $person['province'] : $rep_prov,
			'workplace'     => sanitize_text_field( wp_unslash( $_POST['workplace'] ?? '' ) ),
		];

		if ( $edit_data['first_name'] === '' || $edit_data['last_name'] === '' || $edit_data['father'] === '' || $edit_data['sh_num'] === '' || $edit_data['emp_code'] === '' || $edit_data['mobile'] === '' || $edit_data['contract_type'] === '' ) {
			return [ 'err' => 'لطفاً تمام فیلدهای ستاره‌دار را به صورت کامل وارد کنید.', 'ok' => '', 'redirect' => '' ];
		}

		pz_loan_save_user_edit( $target_nid, $edit_data, $role, $rep_nid );

		if ( $role === 'guarantor' && $req_id > 0 ) {
			pz_lm_audit('portal_'.$act,['actor'=>$rep_nid,'req_id'=>(int)($_POST['req_id']??0)]);
		$redir = add_query_arg(
				[
					'step'     => 'guarantor',
					'req_id'   => $req_id,
					'g_nid'    => $target_nid,
					'loan_msg' => 'edited_g',
				],
				$base_url
			);
		} else {
			pz_lm_audit('portal_'.$act,['actor'=>$rep_nid,'req_id'=>(int)($_POST['req_id']??0)]);
		$redir = add_query_arg(
				[
					'step'     => 'borrower',
                    'req_id'   => $req_id,
					'b_nid'    => $target_nid,
					'loan_msg' => 'edited_b',
				],
				$base_url
			);
		}
		return [ 'err' => '', 'ok' => 'اطلاعات با موفقیت ذخیره شد.', 'redirect' => $redir ];
	}

	/* ─── ۲) ثبت گام ۱ (وام‌گیرنده) و رفتن به گام ۲ (ضامن) ─── */
	if ( $act === 'submit_borrower' ) {
		$b_nid      = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $_POST['b_nid'] ?? '' ) : preg_replace( '/\D+/', '', (string) ( $_POST['b_nid'] ?? '' ) );
		$amount_mln = (int) ( $_POST['amount_mln'] ?? 0 );
		$bank_name  = sanitize_text_field( wp_unslash( $_POST['bank_name'] ?? 'وام بانک ملت' ) );
		$contract   = sanitize_text_field( wp_unslash( $_POST['b_contract'] ?? '' ) );
		$req_id_in  = (int) ( $_POST['req_id'] ?? 0 );

		$chk = pz_loan_check_borrower( $b_nid, $rep_prov, false, $req_id_in );
		if ( ! $chk['ok'] || empty( $chk['person'] ) ) {
			return [ 'err' => $chk['msg'], 'ok' => '', 'redirect' => '' ];
		}

		$p = $chk['person'];
		if ( (pz_lm_owner() || !pz_lm_protected($b_nid)) && $contract !== '' && in_array( $contract, pz_loan_contract_types(), true ) ) {
			$p['contract_type'] = $contract;
			pz_loan_save_user_edit( $b_nid, $p, 'borrower', $rep_nid );
		}

		$allowed_amounts = array_keys( pz_loan_amount_options() );
		if ( ! in_array( $amount_mln, $allowed_amounts, true ) ) {
			return [ 'err' => 'مبلغ وام انتخابی معتبر نیست. فقط مبالغ 100، 200 یا 300 میلیون تومان مجاز است.', 'ok' => '', 'redirect' => '' ];
		}

		$req_fields = [
			'نام'                    => $p['first_name'],
			'نام خانوادگی'           => $p['last_name'],
			'نام پدر'                => $p['father'],
			'شماره شناسنامه'         => $p['sh_num'],
			'کد ملی'                 => $p['nid'],
			'کد پرسنلی'              => $p['emp_code'],
			'شماره همراه'            => $p['mobile'],
			'نوع قرارداد'            => $p['contract_type'],
			'استان / منطقه / معاونت' => $p['province'],
		];
		$missing = [];
		foreach ( $req_fields as $lbl => $val ) {
			if ( trim( (string) $val ) === '' ) $missing[] = $lbl;
		}
		if ( ! empty( $missing ) ) {
			return [
				'err'      => 'اطلاعات وام‌گیرنده ناقص است (' . implode( '، ', $missing ) . '). ابتدا روی دکمهٔ «ویرایش» کلیک کنید و اطلاعات را تکمیل نمایید.',
				'ok'       => '',
				'redirect' => '',
			];
		}

		$prov_for_quota = $p['province'] !== '' ? $p['province'] : $rep_prov;
		$quota          = pz_loan_prov_quota_info( $prov_for_quota, $l_info['num'], $req_id_in );

		if ( $quota['remaining_mln'] <= 0 ) {
			return [
				'err'      => sprintf( 'خطای اتمام سهمیه: «مقدار مجاز» بودجهٔ وام استان «%s» در این دوره به پایان رسیده است (باقی‌مانده: 0 تومان).', $prov_for_quota ),
				'ok'       => '',
				'redirect' => '',
			];
		}

		if ( $amount_mln > $quota['remaining_mln'] ) {
			return [
				'err'      => sprintf(
					'خطای سقف بودجهٔ استان: مبلغ انتخابی (%d میلیون تومان) بیشتر از «مقدار مجاز» باقی‌ماندهٔ استان «%s» (%d میلیون تومان) است.',
					$amount_mln,
					$prov_for_quota,
					(int) $quota['remaining_mln']
				),
				'ok'       => '',
				'redirect' => '',
			];
		}

		$t_reqs = pz_loan_reqs_table();
		if ( $req_id_in > 0 ) {
			$wpdb->update(
				$t_reqs,
				[
					'b_nid'        => $p['nid'],
					'b_first_name' => $p['first_name'],
					'b_last_name'  => $p['last_name'],
					'b_father'     => $p['father'],
					'b_sh_num'     => pz_loan_en_num( $p['sh_num'] ),
					'b_emp_code'   => pz_loan_en_num( $p['emp_code'] ),
					'b_mobile'     => pz_loan_en_num( $p['mobile'] ),
					'b_contract'   => $p['contract_type'],
					'b_province'   => $p['province'],
					'amount_mln'   => $amount_mln,
					'bank_name'    => $bank_name !== '' ? $bank_name : 'وام بانک ملت',
					'updated_at'   => current_time( 'mysql' ),
				],
				[ 'id' => $req_id_in ],
				[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' ],
				[ '%d' ]
			);
			$new_id = $req_id_in;
		} else {
			$wpdb->insert(
				$t_reqs,
				[
					'loan_num'     => (int) $l_info['num'],
					'period_code'  => (string) $l_info['period_code'],
					'province'     => $prov_for_quota,
					'rep_nid'      => $rep_nid,
					'b_nid'        => $p['nid'],
					'b_first_name' => $p['first_name'],
					'b_last_name'  => $p['last_name'],
					'b_father'     => $p['father'],
					'b_sh_num'     => pz_loan_en_num( $p['sh_num'] ),
					'b_emp_code'   => pz_loan_en_num( $p['emp_code'] ),
					'b_mobile'     => pz_loan_en_num( $p['mobile'] ),
					'b_contract'   => $p['contract_type'],
					'b_province'   => $p['province'],
					'amount_mln'   => $amount_mln,
					'bank_name'    => $bank_name !== '' ? $bank_name : 'وام بانک ملت',
					'status'       => 'step2_guarantor',
					'created_at'   => current_time( 'mysql' ),
					'updated_at'   => current_time( 'mysql' ),
				],
				[ '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' ]
			);
			$new_id = (int) $wpdb->insert_id;
		}

		pz_lm_audit('portal_'.$act,['actor'=>$rep_nid,'req_id'=>(int)($_POST['req_id']??0)]);
		$redir = add_query_arg(
			[
				'step'     => 'guarantor',
				'req_id'   => $new_id,
				'loan_msg' => 'b_saved',
			],
			$base_url
		);
		return [ 'err' => '', 'ok' => 'اطلاعات وام‌گیرنده ثبت شد.', 'redirect' => $redir ];
	}

	/* ─── ۳) ثبت گام ۲ (ضامن) و هدایت به گام ۳ (چاپ فرم تعهد و بارگذاری) ─── */
	if ( $act === 'submit_guarantor' ) {
		$req_id     = (int) ( $_POST['req_id'] ?? 0 );
		$g_nid      = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $_POST['g_nid'] ?? '' ) : preg_replace( '/\D+/', '', (string) ( $_POST['g_nid'] ?? '' ) );
		$g_contract = sanitize_text_field( wp_unslash( $_POST['g_contract'] ?? '' ) );

		$t_reqs = pz_loan_reqs_table();
		$req    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_reqs} WHERE id = %d LIMIT 1", $req_id ), ARRAY_A );
		if ( ! $req ) {
			return [ 'err' => 'پروندهٔ وام یافت نشد.', 'ok' => '', 'redirect' => '' ];
		}
		if ( ! pz_loan_same_prov( $req['province'], $rep_prov ) ) {
			return [ 'err' => 'شما به این پرونده دسترسی ندارید.', 'ok' => '', 'redirect' => '' ];
		}

		$chk = pz_loan_check_guarantor( $g_nid, $req['b_nid'], $req['province'], $req_id );
		if ( ! $chk['ok'] || empty( $chk['person'] ) ) {
			return [ 'err' => $chk['msg'], 'ok' => '', 'redirect' => '' ];
		}

		$gp = $chk['person'];
		if ( $g_contract !== '' && in_array( $g_contract, pz_loan_contract_types(), true ) ) {
			$gp['contract_type'] = $g_contract;
			pz_loan_save_user_edit( $g_nid, $gp, 'guarantor', $rep_nid );
		}

		$g_fields = [
			'نام'            => $gp['first_name'],
			'نام خانوادگی'   => $gp['last_name'],
			'نام پدر'        => $gp['father'],
			'شماره شناسنامه' => $gp['sh_num'],
			'کد ملی'         => $gp['nid'],
			'کد پرسنلی'      => $gp['emp_code'],
			'شماره همراه'    => $gp['mobile'],
			'نوع قرارداد'    => $gp['contract_type'],
			'محل خدمت'       => $gp['workplace'],
		];
		$missing = [];
		foreach ( $g_fields as $lbl => $val ) {
			if ( trim( (string) $val ) === '' ) $missing[] = $lbl;
		}
		if ( ! empty( $missing ) ) {
			return [
				'err'      => 'اطلاعات ضامن ناقص است (' . implode( '، ', $missing ) . '). ابتدا روی دکمهٔ «ویرایش» کلیک کنید و موارد ناقص را تکمیل نمایید.',
				'ok'       => '',
				'redirect' => '',
			];
		}

		$wpdb->update(
			$t_reqs,
			[
				'g_nid'        => $gp['nid'],
				'g_first_name' => $gp['first_name'],
				'g_last_name'  => $gp['last_name'],
				'g_father'     => $gp['father'],
				'g_sh_num'     => pz_loan_en_num( $gp['sh_num'] ),
				'g_emp_code'   => pz_loan_en_num( $gp['emp_code'] ),
				'g_mobile'     => pz_loan_en_num( $gp['mobile'] ),
				'g_contract'   => $gp['contract_type'],
				'g_workplace'  => $gp['workplace'],
				'status'       => $req['signed_form_path'] !== '' ? 'completed' : 'step3_form',
				'updated_at'   => current_time( 'mysql' ),
			],
			[ 'id' => $req_id ],
			[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ],
			[ '%d' ]
		);

		pz_lm_audit('portal_'.$act,['actor'=>$rep_nid,'req_id'=>(int)($_POST['req_id']??0)]);
		$redir = add_query_arg(
			[
				'step'     => 'form',
				'req_id'   => $req_id,
				'loan_msg' => 'g_saved',
			],
			$base_url
		);
		return [ 'err' => '', 'ok' => 'اطلاعات ضامن ثبت شد.', 'redirect' => $redir ];
	}

	/* ─── ۴) بارگذاری فرم تعهد و کسر از حقوق امضاشده ─── */
	if ( $act === 'upload_signed_form' ) {
		$req_id = (int) ( $_POST['req_id'] ?? 0 );
		$t_reqs = pz_loan_reqs_table();
		$req    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_reqs} WHERE id = %d LIMIT 1", $req_id ), ARRAY_A );
		if ( ! $req ) {
			return [ 'err' => 'پروندهٔ وام یافت نشد.', 'ok' => '', 'redirect' => '' ];
		}
		if ( ! pz_loan_same_prov( $req['province'], $rep_prov ) ) {
			return [ 'err' => 'شما به این پرونده دسترسی ندارید.', 'ok' => '', 'redirect' => '' ];
		}

		$res = pz_loan_upload_signed_form( $req_id, $_FILES['signed_form'] ?? [] );
		if ( ! $res['ok'] ) {
			return [ 'err' => $res['msg'], 'ok' => '', 'redirect' => '' ];
		}

		pz_lm_audit('portal_'.$act,['actor'=>$rep_nid,'req_id'=>(int)($_POST['req_id']??0)]);
		$redir = add_query_arg(
			[
				'step'     => 'form',
				'req_id'   => $req_id,
				'loan_msg' => 'form_uploaded',
			],
			$base_url
		);
		return [ 'err' => '', 'ok' => $res['msg'], 'redirect' => $redir ];
	}

	return [ 'err' => '', 'ok' => '', 'redirect' => '' ];
}

/**
 * رندر کامل سامانهٔ تسهیلات و وام رفاهی کارکنان
 *
 * @param array $args [ 'nid' => string, 'back_url' => string, 'base_url' => string, 'is_hr' => bool ]
 */
function pz_loan_render_portal( $args = [] ) {
	pz_loan_ensure_tables();
	global $wpdb;

	$rep_nid  = (string) ( $args['nid'] ?? '' );
	$back_url = (string) ( $args['back_url'] ?? home_url( '/panel/' ) );
	$base_url = (string) ( $args['base_url'] ?? add_query_arg( 'loan', '1', $back_url ) );
	$is_hr    = ! empty( $args['is_hr'] );

 if(function_exists('pz_lr_live') && pz_lr_live() && !pz_lr_allowed($rep_nid)){echo '<p>دسترسی به وام مجاز نیست.</p>';return;}
	$rep_ctx = pz_loan_get_rep_context( $rep_nid, current_user_can( 'manage_options' ) );
 $rep_table=pz_loan_reps_table();
 $is_rep=$wpdb->get_var($wpdb->prepare("SELECT id FROM {$rep_table} WHERE nid=%s",$rep_nid));
 $disabled=get_option('pz_lm_disabled_reps',[]);
 if ((!$is_rep || !empty($disabled[$rep_nid])) && !pz_lm_can_manage()) { echo '<p>این بخش ویژهٔ مسئول رفاهی استان است.</p>'; return; }
 if ($is_hr && pz_lm_can_manage() && !empty($args['province'])) $rep_ctx['province']=$args['province'];
	$prov    = $rep_ctx['province'];
 if(!pz_lm_cap('view',pz_lm_can_manage()?null:'officer')){echo '<p>اختیار مشاهدهٔ پرونده‌ها غیرفعال است.</p>';return;}

	$post_res = pz_loan_handle_post_actions( $rep_ctx, $base_url );
	if ( ! empty( $post_res['redirect'] ) ) {
		if ( ! headers_sent() ) {
			wp_safe_redirect( $post_res['redirect'] );
			exit;
		}
		echo '<script>window.location.href=' . wp_json_encode( $post_res['redirect'] ) . ';</script>';
		return;
	}

	$l_info = pz_loan_current_info();
	$quota  = pz_loan_prov_quota_info( $prov, $l_info['num'] );

	// phpcs:ignore WordPress.Security.NonceVerification
	$step     = sanitize_key( $_GET['step'] ?? 'borrower' );
	// phpcs:ignore WordPress.Security.NonceVerification
	$req_id   = (int) ( $_GET['req_id'] ?? 0 );
	// phpcs:ignore WordPress.Security.NonceVerification
	$b_nid_in = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $_GET['b_nid'] ?? ( $_POST['b_nid'] ?? '' ) ) : preg_replace( '/\D+/', '', (string) ( $_GET['b_nid'] ?? ( $_POST['b_nid'] ?? '' ) ) );
	// phpcs:ignore WordPress.Security.NonceVerification
	$g_nid_in = function_exists( 'pz_clean_nid' ) ? pz_clean_nid( $_GET['g_nid'] ?? ( $_POST['g_nid'] ?? '' ) ) : preg_replace( '/\D+/', '', (string) ( $_GET['g_nid'] ?? ( $_POST['g_nid'] ?? '' ) ) );
	// phpcs:ignore WordPress.Security.NonceVerification
	$loan_msg = sanitize_key( $_GET['loan_msg'] ?? '' );

	$err_msg = $post_res['err'];
	$ok_msg  = $post_res['ok'];
	if ( $ok_msg === '' && $loan_msg !== '' ) {
		$msgs = [
			'edited_b'      => 'اطلاعات وام‌گیرنده ذخیره شد.',
			'edited_g'      => 'اطلاعات ضامن ذخیره شد.',
			'b_saved'       => 'اطلاعات وام‌گیرنده ثبت شد. اکنون کد ملی ضامن هم‌استان را وارد کنید.',
			'g_saved'       => 'اطلاعات ضامن ثبت شد. فرم تعهد و کسر از حقوق آمادهٔ پرینت و بارگذاری است.',
			'form_uploaded' => 'فرم تعهد و کسر از حقوق امضاشده با موفقیت ارسال شد.',
		];
		$ok_msg = $msgs[ $loan_msg ] ?? '';
	}

	$t_reqs  = pz_loan_reqs_table();
	$cur_req = null;
	if ( $req_id > 0 ) {
		$cur_req = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_reqs} WHERE id = %d LIMIT 1", $req_id ), ARRAY_A );
		if ($cur_req && (pz_lm_is_trashed($req_id) || !pz_lm_scope($cur_req,$rep_ctx))) { echo '<p>دسترسی به پرونده مجاز نیست.</p>'; return; }
		if ( $cur_req ) {
			$quota = pz_loan_prov_quota_info( $cur_req['province'], (int) $cur_req['loan_num'], ( $step === 'borrower' ? (int) $cur_req['id'] : 0 ) );
			if ( $step === 'borrower' && $b_nid_in === '' ) {
				$b_nid_in = (string) $cur_req['b_nid'];
			}
		}
	}

	$ep = null;
	if ( $step === 'edit_b' || $step === 'edit_g' ) {
		$ep = pz_loan_get_person( $step === 'edit_g' ? $g_nid_in : $b_nid_in );
		if ($ep && !pz_loan_same_prov($ep['province'],$prov)) $ep=null;
		if ( ! $ep ) $err_msg = 'کد ملی مورد نظر یافت نشد.';
	}
	if ( $step === 'guarantor' && ! $cur_req ) {
		$err_msg = 'پروندهٔ وام یافت نشد. به صفحهٔ نخست وام بازگردید.';
	}

	$contracts = pz_loan_contract_types();
	$amounts   = pz_loan_amount_options();
	$banks     = pz_loan_bank_options();

	$active_step_num = 1;
	if ( $step === 'guarantor' || $step === 'edit_g' ) $active_step_num = 2;
	elseif ( $step === 'form' ) $active_step_num = 3;

	/* پیش‌محاسبهٔ وضعیت وام‌گیرنده و ضامن تا تمام پیام‌ها بیرون از کادر اصلی (زیر نوار مراحل) نمایش داده شوند */
	$b_chk       = null;
	$b_person    = null;
	$has_empty   = false;
	$g_chk       = null;
	$g_person    = null;
	$g_has_empty = false;

	if ( $step === 'borrower' && $b_nid_in !== '' ) {
		$b_chk    = pz_loan_check_borrower( $b_nid_in, $prov, false, $req_id );
		$b_person = $b_chk['person'] ?? null;
		if ( $b_chk && $b_chk['ok'] && $b_person ) {
			$has_empty = (
				trim( $b_person['first_name'] ) === '' ||
				trim( $b_person['last_name'] ) === '' ||
				trim( $b_person['father'] ) === '' ||
				trim( $b_person['sh_num'] ) === '' ||
				trim( $b_person['nid'] ) === '' ||
				trim( $b_person['emp_code'] ) === '' ||
				trim( $b_person['mobile'] ) === '' ||
				trim( $b_person['contract_type'] ) === '' ||
				trim( $b_person['province'] ) === ''
			);
		}
	} elseif ( $step === 'guarantor' && $cur_req ) {
		if ( $g_nid_in === '' && ! empty( $cur_req['g_nid'] ) ) {
			$g_nid_in = (string) $cur_req['g_nid'];
		}
		if ( $g_nid_in !== '' ) {
			$g_chk    = pz_loan_check_guarantor( $g_nid_in, $cur_req['b_nid'], $cur_req['province'], (int) $cur_req['id'] );
			$g_person = $g_chk['person'] ?? null;
			if ( $g_chk && $g_chk['ok'] && $g_person ) {
				$g_has_empty = (
					trim( $g_person['first_name'] ) === '' ||
					trim( $g_person['last_name'] ) === '' ||
					trim( $g_person['father'] ) === '' ||
					trim( $g_person['sh_num'] ) === '' ||
					trim( $g_person['nid'] ) === '' ||
					trim( $g_person['emp_code'] ) === '' ||
					trim( $g_person['mobile'] ) === '' ||
					trim( $g_person['contract_type'] ) === '' ||
					trim( $g_person['workplace'] ) === ''
				);
			}
		}
	}
	?>
	<style>
		/* ═══ استایل یکپارچهٔ وام رفاهی — هماهنگ ۱۰۰٪ با کارت ثبت‌نام خودرو در حالت شب و روز ═══ */
		.pzl-wrap{display:flex;flex-direction:column;gap:16px;color:var(--ink)}

		/* نوار مراحل دایره‌ای نقطه‌چین — بیرون از کادر فرم در بالای صفحه (مشابه ثبت‌نام خودرو) */
		.pzl-stepsbox{border:1.5px solid var(--line);border-radius:18px;background:var(--surface);padding:20px 14px 15px;margin-bottom:4px}
		html[data-theme="light"] .pzl-stepsbox{border-color:rgba(19,92,125,.36);background:#f7fbfc}
		.pzl-steps{display:flex;align-items:flex-start;justify-content:center;margin:0 auto;max-width:580px;padding:0 6px}
		.pzl-step-i{flex:1 1 0;text-align:center;position:relative;min-width:0;background:transparent;border:0;font:inherit;padding:0}
		.pzl-step-i::before{content:"";position:absolute;top:18px;right:50%;width:100%;height:0;border-top:3px dashed var(--line);border-radius:3px}
		.pzl-step-i:last-child::before{display:none}
		.pzl-step-i.done::before{border-top-style:solid;border-top-color:var(--brand)}
		.pzl-dot{position:relative;z-index:1;width:36px;height:36px;margin:0 auto 8px;border-radius:50%;display:grid;place-items:center;background:var(--surface);border:2.5px solid var(--line);color:var(--muted);font-size:14px;font-weight:700;direction:ltr}
		.pzl-step-i.on .pzl-dot{background:linear-gradient(135deg,var(--brand),var(--brand-3));border-color:var(--brand);color:#fff;transform:scale(1.1);box-shadow:0 6px 18px rgba(46,159,139,.34)}
		.pzl-step-i.done .pzl-dot{background:var(--brand);border-color:var(--brand);color:#fff}
		.pzl-step-i.locked .pzl-dot{opacity:.48;border-style:dashed}
		.pzl-slabel{display:block;font-size:12.5px;color:var(--muted);line-height:1.6}
		.pzl-step-i.on .pzl-slabel{color:var(--brand);font-weight:700}
		html[data-theme="dark"] .pzl-step-i.on .pzl-slabel{color:var(--brand-2)}
		.pzl-step-i.done .pzl-slabel{color:var(--ink)}

		/* هدر بالای کادر: سمت راست «وام گیرنده» + سمت چپ «مقدار مجاز» (بدون هیچ خطی زیر عنوان) */
		.pzl-headbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:0;margin:0 0 18px;border:0 !important}
		.pzl-head-r{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
		.pzl-head-title{margin:0 !important;padding:0 !important;border:0 !important;font-size:17px;font-weight:800;color:var(--ink)}
		.pzl-quota{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:12px;background:color-mix(in srgb,var(--brand) 11%,transparent);border:1.5px solid color-mix(in srgb,var(--brand) 38%,transparent);font-size:13px;font-weight:700;color:var(--ink)}
		.pzl-quota b{color:var(--brand);font-size:14.5px;direction:ltr;unicode-bidi:embed}
		html[data-theme="dark"] .pzl-quota b{color:var(--brand-2)}
		.pzl-quota.is-zero{background:color-mix(in srgb,#e0564f 12%,transparent);border-color:color-mix(in srgb,#e0564f 45%,transparent)}
		.pzl-quota.is-zero b{color:#e0564f}

		/* ردیف جستجوی کد ملی: کادر ورودی و دکمه دقیقاً هم‌اندازه و در یک راستا */
		.pzl-search-row{display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:6px}
		.pzl-search-col{flex:1 1 240px;min-width:200px}
		.pzl-flbl{display:block;font-size:12.5px;font-weight:600;color:var(--muted);margin:0 0 6px}
		html[data-theme="light"] .pzl-flbl{color:#334e58}

		/* شبکهٔ فیلدها — دقیقاً مشابه ثبت‌نام خودرو، همه به یک اندازه و در یک راستا */
		.pzl-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px 16px;margin-top:14px}
		@media(max-width:820px){.pzl-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
		@media(max-width:560px){.pzl-grid{grid-template-columns:1fr}}
		.pzl-fitem{display:flex;flex-direction:column;min-width:0}

		/* کادر یکسان برای input و select و کشویی سفارشی */
		.pzl-wrap input.pzl-fbox,
		.pzl-wrap select:not([data-pzc-sel]){
			width:100%;height:46px;padding:0 14px;font:inherit;font-size:14px;font-weight:600;
			border:1.5px solid var(--line);border-radius:12px;background:var(--bg);color:var(--ink);
			transition:border-color .2s,box-shadow .2s;box-sizing:border-box;margin:0;
		}
		.pzl-wrap .pzl-fitem .pzc-sel{width:100%;min-width:0;margin:0}
		.pzl-wrap .pzc-sel select{position:absolute !important;opacity:0 !important;pointer-events:none !important;width:1px !important;height:1px !important;clip-path:inset(50%) !important;overflow:hidden !important;border:0 !important;padding:0 !important}
		.pzl-wrap .pzl-fitem .pzc-sel-btn{width:100%;height:46px !important;min-height:46px !important;padding:0 14px !important;border-radius:12px !important;font-size:14px !important;font-weight:600 !important;box-sizing:border-box !important}
		html[data-theme="light"] .pzl-wrap input.pzl-fbox,
		html[data-theme="light"] .pzl-wrap select:not([data-pzc-sel]){
			border:1.5px solid rgba(19,92,125,.42);background-color:#f6fbfc;color:#0f2933;
		}
		html[data-theme="light"] .pzl-wrap .pzl-fitem .pzc-sel-btn{
			border:1.5px solid rgba(19,92,125,.42) !important;background:linear-gradient(180deg,#ffffff,#eef6f8) !important;color:#0f2933 !important;
		}
		html[data-theme="dark"] .pzl-wrap input.pzl-fbox,
		html[data-theme="dark"] .pzl-wrap select:not([data-pzc-sel]){
			border:1.5px solid rgba(255,255,255,.18);background-color:var(--bg);color:var(--ink);
		}
		html[data-theme="dark"] .pzl-wrap .pzl-fitem .pzc-sel-btn{
			border:1.5px solid rgba(255,255,255,.18) !important;background:linear-gradient(180deg,color-mix(in srgb,var(--brand) 8%,var(--bg)),var(--bg)) !important;color:var(--ink) !important;
		}
		.pzl-wrap input.pzl-fbox:focus,
		.pzl-wrap select.pzl-fbox:focus{
			outline:0;border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 18%,transparent);
		}
		.pzl-wrap input.pzl-fbox[readonly]{cursor:default}
		.pzl-wrap input.pzl-fbox.is-missing{border-color:#f59e0b;color:#d97706}
		html[data-theme="dark"] .pzl-wrap input.pzl-fbox.is-missing{border-color:#f59e0b;color:#fbbf24}

		/* دکمه‌های جمع‌وجور با گرادیان استاندارد قالب (هرگز عریض و تمام‌صفحه نشوند) */
		.pzl-btn{
			height:46px;padding:0 22px;border:0;border-radius:12px;cursor:pointer;
			font:inherit;font-weight:700;font-size:13.5px;color:#eafff9 !important;width:auto;margin:0;
			background:linear-gradient(135deg,var(--brand),var(--brand-3));
			box-shadow:0 6px 18px color-mix(in srgb,var(--brand) 30%,transparent);
			display:inline-flex;align-items:center;justify-content:center;gap:8px;
			text-decoration:none !important;white-space:nowrap;transition:filter .2s,transform .2s,box-shadow .2s;box-sizing:border-box;
		}
		.pzl-btn:hover{filter:brightness(1.08);transform:translateY(-1px);box-shadow:0 8px 22px color-mix(in srgb,var(--brand) 38%,transparent)}
		.pzl-btn:disabled{opacity:.48;cursor:not-allowed;transform:none;box-shadow:none;filter:none}
		.pzl-btn.ghost{
			background:transparent;border:1.5px solid var(--line);color:var(--ink) !important;box-shadow:none;
		}
		html[data-theme="light"] .pzl-btn.ghost{border-color:rgba(19,92,125,.42);background:#f4fafb;color:#0f2933 !important}
		html[data-theme="dark"] .pzl-btn.ghost{border-color:rgba(255,255,255,.22);background:rgba(255,255,255,.03);color:var(--ink) !important}
		.pzl-btn.ghost:hover{border-color:var(--brand);background:color-mix(in srgb,var(--brand) 12%,transparent)}
		.pzl-btn.sm{height:38px;padding:0 16px;font-size:12.5px;border-radius:10px}

		/* نوار دکمه‌های پایین کارت — مرتب در گوشهٔ پایین */
		.pzl-foot{display:flex;align-items:center;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:22px;padding-top:16px;border-top:1px solid var(--line)}
		html[data-theme="light"] .pzl-foot{border-top-color:rgba(19,92,125,.24)}
		.pzl-foot.between{justify-content:space-between}

		/* پیام‌های هشدار و تایید — بیرون از کادر، دقیقاً زیر نوار مراحل */
		.pzl-top-msgs{display:flex;flex-direction:column;gap:10px}
		.pzl-top-msgs:empty{display:none}
		.pzl-alert{padding:12px 16px;border-radius:12px;font-size:13px;font-weight:600;line-height:1.85;margin:0;transition:opacity .3s,transform .3s}
		.pzl-alert.err{background:color-mix(in srgb,#e0564f 13%,transparent);border:1.5px solid color-mix(in srgb,#e0564f 45%,transparent);color:#e0564f}
		html[data-theme="dark"] .pzl-alert.err{color:#ff8f8f}
		.pzl-alert.ok{background:color-mix(in srgb,var(--brand) 13%,transparent);border:1.5px solid color-mix(in srgb,var(--brand) 45%,transparent);color:var(--brand)}
		html[data-theme="dark"] .pzl-alert.ok{color:var(--brand-2)}
		.pzl-alert.warn{background:rgba(245,166,35,.12);border:1.5px solid rgba(245,166,35,.42);color:#c98a1f}
		html[data-theme="dark"] .pzl-alert.warn{color:#f5bf63}

		/* جدول صفحهٔ اول (فهرست پرونده‌های ثبت‌شده) */
		.pzl-tbl-wrap{overflow-x:auto;margin-top:10px;border:1.5px solid var(--line);border-radius:13px;background:var(--bg)}
		html[data-theme="light"] .pzl-tbl-wrap{border-color:rgba(19,92,125,.32);background:#f9fcfd}
		.pzl-tbl{width:100%;border-collapse:collapse;font-size:13px}
		.pzl-tbl th,.pzl-tbl td{padding:11px 12px;text-align:right;border-bottom:1px solid var(--line);color:var(--ink)}
		.pzl-tbl th{background:color-mix(in srgb,var(--brand) 9%,transparent);font-weight:700;font-size:12.5px;color:var(--muted)}
		.pzl-tbl tr:last-child td{border-bottom:none}

		/* استایل رسمی فرم چاپی A4 «فرم تعهد و کسر از حقوق» (دقیقاً مطابق PDF ویرایش‌شدهٔ کارفرما) */
		.pz-ln-paper{background:#fff;color:#000;border:2.5px solid #000;padding:20px 24px;max-width:860px;margin:0 auto;font-family:'B Nazanin','Vazirmatn',Tahoma,sans-serif;line-height:1.95;direction:rtl}
		.pz-ln-paper-hdr{display:grid;grid-template-columns:120px 1fr 120px;align-items:center;margin-bottom:8px}
		.pz-ln-paper-logo{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}
		.pz-ln-paper-logo img{max-height:78px;width:auto;object-fit:contain}
		.pz-ln-paper-center{text-align:center}
		.pz-ln-paper-besm{font-size:14.5px;font-weight:800;margin-bottom:6px;color:#000}
		.pz-ln-paper-title{font-size:20px;font-weight:900;margin:0;color:#000}
		.pz-ln-paper-frame{border:1.5px solid #000;background:#fff;color:#000}
		.pz-ln-paper-box{padding:14px 18px;border-bottom:1.5px solid #000;color:#000;background:#fff}
		.pz-ln-paper-box:last-child{border-bottom:none}
		/* ردیف ۴ ستونی بالای کادر اول و دوم — با اندازهٔ متناسب و بدون شکست خط تا شماره پرسنلی دقیقاً جلوی عنوانش قرار بگیرد */
		.pz-ln-paper-row4{display:flex;justify-content:space-between;align-items:baseline;flex-wrap:nowrap;gap:10px;margin-bottom:10px;font-size:12.8px;font-weight:800;color:#000}
		.pz-ln-paper-row4 > div{white-space:nowrap}
		.pz-ln-paper-row2{display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:12px;margin-bottom:8px;font-size:13.2px;font-weight:800;color:#000}
		@media(max-width:680px){.pz-ln-paper-row4{flex-wrap:wrap}}
		.pz-ln-paper-p{margin:0 0 12px;font-size:13.4px;font-weight:700;text-align:justify;line-height:2.05;color:#000}
		.pz-ln-paper-val{font-weight:900;color:#000;padding:0 3px;direction:ltr;unicode-bidi:embed}
		.pz-ln-paper-val-rtl{font-weight:900;color:#000;padding:0 3px}
		.pz-ln-paper-sign-row{display:flex;justify-content:space-between;align-items:flex-start;margin-top:18px;padding:0 32px 6px;font-size:13.2px;font-weight:800;color:#000}
		.pz-ln-paper-sign-col{min-width:200px;text-align:center}
		.pz-ln-paper-sign-row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;align-items:center;margin-top:36px;padding:0 20px 8px;font-size:13.2px;font-weight:800;color:#000;text-align:center}
		@media print{
			body *{visibility:hidden !important}
			#pz-loan-printable-area,#pz-loan-printable-area *{visibility:visible !important}
			#pz-loan-printable-area{position:fixed !important;left:0 !important;top:0 !important;width:100% !important;max-width:none !important;margin:0 !important;padding:8mm !important;border:2px solid #000 !important;box-shadow:none !important;background:#fff !important}
			.pz-ln-paper-row4{flex-wrap:nowrap !important;font-size:12.5px !important}
			.no-print{display:none !important}
		}
	</style>

	<div class="pzl-wrap">

		<!-- ۱) نوار مرحله‌ها (دایره‌ای با خط‌چین — بیرون از کادر فرم در بالای صفحه، دقیقاً مشابه ثبت‌نام خودرو) -->
		<div class="pzl-stepsbox no-print">
			<div class="pzl-steps">
				<div class="pzl-step-i <?php echo $active_step_num === 1 ? 'on' : 'done'; ?>">
					<span class="pzl-dot">1</span>
					<span class="pzl-slabel">وام گیرنده</span>
				</div>
				<div class="pzl-step-i <?php echo $active_step_num === 2 ? 'on' : ( $active_step_num > 2 ? 'done' : 'locked' ); ?>">
					<span class="pzl-dot">2</span>
					<span class="pzl-slabel">ضامن</span>
				</div>
				<div class="pzl-step-i <?php echo $active_step_num === 3 ? 'on' : 'locked'; ?>">
					<span class="pzl-dot">3</span>
					<span class="pzl-slabel">فرم تعهد و کسر از حقوق</span>
				</div>
			</div>
		</div>

		<!-- ۲) تمام پیام‌ها بیرون از کادر فرم، دقیقاً زیر نوار مراحل (پیام‌های ثبت ۲ ثانیه‌ای هستند و خودکار محو می‌شوند) -->
		<div class="pzl-top-msgs no-print" id="pz-ln-top-msgs">
			<?php if ( $ok_msg !== '' ) : ?>
				<div class="pzl-alert ok" data-autohide="2000"><?php echo esc_html( $ok_msg ); ?></div>
			<?php endif; ?>

			<?php if ( $err_msg !== '' ) : ?>
				<div class="pzl-alert err"><?php echo esc_html( $err_msg ); ?></div>
			<?php endif; ?>

			<?php if ( $step === 'borrower' && $b_chk && ! $b_chk['ok'] ) : ?>
				<div class="pzl-alert err" data-autohide="3000"><?php echo esc_html( $b_chk['msg'] ); ?></div>
			<?php endif; ?>

			<?php if ( $step === 'borrower' && $b_chk && $b_chk['ok'] && $b_person && $has_empty ) : ?>
				<div class="pzl-alert warn">
					برخی اطلاعات پرسنلی ناقص است. ابتدا روی دکمهٔ «ویرایش» کلیک کنید و اطلاعات را تکمیل نمایید تا دکمهٔ «ثبت» فعال شود.
				</div>
			<?php endif; ?>

			<?php if ( $step === 'guarantor' && $g_chk && ! $g_chk['ok'] ) : ?>
				<div class="pzl-alert err"><?php echo esc_html( $g_chk['msg'] ); ?></div>
			<?php endif; ?>

			<?php if ( $step === 'guarantor' && $g_chk && $g_chk['ok'] && $g_person && $g_has_empty ) : ?>
				<div class="pzl-alert warn">
					برخی اطلاعات ضامن ناقص است. ابتدا روی دکمهٔ «ویرایش» کلیک کنید و اطلاعات را تکمیل نمایید تا دکمهٔ «ثبت» فعال شود.
				</div>
			<?php endif; ?>

			<div id="pz-ln-quota-err" class="pzl-alert err" style="display:none"></div>
		</div>

		<script>
		(function(){
			var items = document.querySelectorAll('.pzl-alert[data-autohide]');
			if (!items.length) return;
			items.forEach(function(el){
				var ms = parseInt(el.getAttribute('data-autohide') || '2000', 10);
				setTimeout(function(){
					el.style.opacity = '0';
					el.style.transform = 'translateY(-6px)';
					setTimeout(function(){
						if (el.parentNode) el.parentNode.removeChild(el);
					}, 300);
				}, ms);
			});
			if (window.history && window.history.replaceState) {
				try {
					var u = new URL(window.location.href);
					if (u.searchParams.has('loan_msg')) {
						u.searchParams.delete('loan_msg');
						window.history.replaceState({}, document.title, u.toString());
					}
				} catch(e){}
			}
		})();
		</script>

		<!-- ۳) کادر اصلی فرم -->
		<section class="pz-hr-card reveal">
            <h2 class="pzl-portal-title">تسهیلات و وام رفاهی کارکنان · وام <?php echo (int)($cur_req['loan_num'] ?? $l_info['num']); ?></h2>

			<!-- هدر بخش: سمت راست «وام گیرنده» (یا مرحلهٔ فعلی، بدون خط زیرین) + سمت چپ «مقدار مجاز» -->
			<div class="pzl-headbar no-print">
				<div class="pzl-head-r">
					<div class="pzl-head-title">
						<?php
						if ( $step === 'guarantor' || $step === 'edit_g' ) {
							echo 'ضامن';
						} elseif ( $step === 'form' ) {
							echo 'فرم تعهد و کسر از حقوق';
						} else {
							echo 'وام گیرنده';
						}
						?>
					</div>
				</div>

				<div class="pzl-quota <?php echo $quota['remaining_mln'] <= 0 ? 'is-zero' : ''; ?>" id="pz-ln-quota-box" data-rem-mln="<?php echo (int) $quota['remaining_mln']; ?>">
					<span>مقدار مجاز :</span>
					<b id="pz-ln-quota-display"><?php echo esc_html( number_format( (int) $quota['remaining_toman'] ) ); ?> تومان</b>
				</div>
			</div>

		<?php
		/* ══════════════════════════════════════════════════════════════════
		 *  صفحهٔ ویرایش اطلاعات (وام‌گیرنده یا ضامن)
		 * ══════════════════════════════════════════════════════════════════ */
		if ( $step === 'edit_b' || $step === 'edit_g' ) :
			$is_g_edit = ( $step === 'edit_g' );
			$edit_nid  = $is_g_edit ? $g_nid_in : $b_nid_in;
			$back_step = $is_g_edit
				? add_query_arg( [ 'step' => 'guarantor', 'req_id' => $req_id, 'g_nid' => $edit_nid ], $base_url )
				: add_query_arg( [ 'step' => 'borrower', 'b_nid' => $edit_nid, 'req_id' => $req_id ], $base_url );
			?>
			<?php if ($ep && !pz_lm_owner() && pz_lm_protected($ep['nid'])) : ?>
                <p class="pzl-alert">ویرایش مشخصات هویتی این حساب فقط توسط مدیر اصلی مجاز است. ثبت وام با مشخصات فعلی از فرم وام‌گیرنده انجام می‌شود.</p>
                <a class="pzl-btn ghost" href="<?php echo esc_url($back_step); ?>">بازگشت به فرم وام</a>
            <?php elseif ( $ep ) : ?>
				<form method="post" action="<?php echo esc_url( $base_url ); ?>">
					<?php wp_nonce_field( 'pz_loan_front', 'pz_loan_nonce' ); ?>
					<input type="hidden" name="pz_loan_action" value="save_user_edit">
					<input type="hidden" name="edit_nid" value="<?php echo esc_attr( pz_loan_en_num( $ep['nid'] ) ); ?>">
					<input type="hidden" name="edit_role" value="<?php echo $is_g_edit ? 'guarantor' : 'borrower'; ?>">
					<input type="hidden" name="req_id" value="<?php echo (int) $req_id; ?>">

					<div class="pzl-grid">
						<div class="pzl-fitem">
							<label class="pzl-flbl">نام *</label>
							<input type="text" name="first_name" class="pzl-fbox" value="<?php echo esc_attr( $ep['first_name'] ); ?>" required>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">نام خانوادگی *</label>
							<input type="text" name="last_name" class="pzl-fbox" value="<?php echo esc_attr( $ep['last_name'] ); ?>" required>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">نام پدر *</label>
							<input type="text" name="father" class="pzl-fbox" value="<?php echo esc_attr( $ep['father'] ); ?>" required>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">شماره شناسنامه *</label>
							<input type="text" name="sh_num" class="pzl-fbox" dir="ltr" value="<?php echo esc_attr( pz_loan_en_num( $ep['sh_num'] ) ); ?>" required>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">کد ملی</label>
							<input type="text" class="pzl-fbox" dir="ltr" value="<?php echo esc_attr( pz_loan_en_num( $ep['nid'] ) ); ?>" readonly>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">کد پرسنلی *</label>
							<input type="text" name="emp_code" class="pzl-fbox" dir="ltr" value="<?php echo esc_attr( pz_loan_en_num( $ep['emp_code'] ) ); ?>" required>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">شماره همراه *</label>
							<input type="text" name="mobile" class="pzl-fbox" dir="ltr" value="<?php echo esc_attr( pz_loan_en_num( $ep['mobile'] ) ); ?>" required>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">نوع قرارداد *</label>
							<select name="contract_type" required>
								<?php foreach ( $contracts as $ct ) : ?>
									<option value="<?php echo esc_attr( $ct ); ?>" <?php selected( $ep['contract_type'], $ct ); ?>><?php echo esc_html( $ct ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">استان / منطقه / معاونت</label>
							<input type="text" name="province" class="pzl-fbox" value="<?php echo esc_attr( $ep['province'] ); ?>" readonly>
						</div>
						<div class="pzl-fitem">
							<label class="pzl-flbl">محل خدمت *</label>
							<input type="text" name="workplace" class="pzl-fbox" value="<?php echo esc_attr( $ep['workplace'] ); ?>" required>
						</div>
					</div>

					<div class="pzl-foot">
						<a class="pzl-btn ghost" href="<?php echo esc_url( $back_step ); ?>">انصراف</a>
						<button type="submit" class="pzl-btn">ذخیره</button>
					</div>
				</form>
			<?php endif; ?>

		<?php
		/* ══════════════════════════════════════════════════════════════════
		 *  گام ۱: وام‌گیرنده
		 * ══════════════════════════════════════════════════════════════════ */
		elseif ( $step === 'borrower' ) :
			?>
			<form method="get" action="<?php echo esc_url( $base_url ); ?>" class="pzl-search-row">
				<?php
				// phpcs:ignore WordPress.Security.NonceVerification
				foreach ( $_GET as $gk => $gv ) {
					if ( in_array( $gk, [ 'b_nid', 'step', 'loan_msg', 'req_id' ], true ) || ! is_scalar( $gv ) ) continue;
					echo '<input type="hidden" name="' . esc_attr( $gk ) . '" value="' . esc_attr( $gv ) . '">';
				}
				?>
				<input type="hidden" name="step" value="borrower">
				<div class="pzl-search-col">
					<label class="pzl-flbl">کد ملی وام گیرنده</label>
					<input type="text" name="b_nid" class="pzl-fbox" dir="ltr" maxlength="10" placeholder="کد ملی 10 رقمی..." value="<?php echo esc_attr( pz_loan_en_num( $b_nid_in ) ); ?>" required>
				</div>
				<button type="submit" class="pzl-btn">بررسی کد ملی</button>
				<?php if ( $b_nid_in !== '' ) : ?>
					<a class="pzl-btn ghost" href="<?php echo esc_url( remove_query_arg( [ 'b_nid', 'step', 'req_id', 'loan_msg' ], $base_url ) ); ?>">پاک کردن</a>
				<?php endif; ?>
			</form>

			<?php if ( $b_chk && $b_chk['ok'] && $b_person ) :
				$edit_b_url = add_query_arg(
					[
						'step'   => 'edit_b',
						'b_nid'  => $b_person['nid'],
						'req_id' => $req_id,
					],
					$base_url
				);
				$sel_amt = $cur_req ? (int) $cur_req['amount_mln'] : 100;
				?>
				<form method="post" action="<?php echo esc_url( $base_url ); ?>" id="pz-ln-borrower-form">
					<?php wp_nonce_field( 'pz_loan_front', 'pz_loan_nonce' ); ?>
					<input type="hidden" name="pz_loan_action" value="submit_borrower">
					<input type="hidden" name="b_nid" value="<?php echo esc_attr( pz_loan_en_num( $b_person['nid'] ) ); ?>">
					<input type="hidden" name="req_id" value="<?php echo (int) $req_id; ?>">

					<div class="pzl-grid">
						<div class="pzl-fitem">
							<label class="pzl-flbl">نام</label>
							<input type="text" class="pzl-fbox <?php echo $b_person['first_name'] === '' ? 'is-missing' : ''; ?>" value="<?php echo esc_attr( $b_person['first_name'] !== '' ? $b_person['first_name'] : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">نام خانوادگی</label>
							<input type="text" class="pzl-fbox <?php echo $b_person['last_name'] === '' ? 'is-missing' : ''; ?>" value="<?php echo esc_attr( $b_person['last_name'] !== '' ? $b_person['last_name'] : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">نام پدر</label>
							<input type="text" class="pzl-fbox <?php echo $b_person['father'] === '' ? 'is-missing' : ''; ?>" value="<?php echo esc_attr( $b_person['father'] !== '' ? $b_person['father'] : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">شماره شناسنامه</label>
							<input type="text" class="pzl-fbox <?php echo $b_person['sh_num'] === '' ? 'is-missing' : ''; ?>" dir="ltr" value="<?php echo esc_attr( $b_person['sh_num'] !== '' ? pz_loan_en_num( $b_person['sh_num'] ) : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">کد ملی</label>
							<input type="text" class="pzl-fbox" dir="ltr" value="<?php echo esc_attr( pz_loan_en_num( $b_person['nid'] ) ); ?>" readonly>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">کد پرسنلی</label>
							<input type="text" class="pzl-fbox <?php echo $b_person['emp_code'] === '' ? 'is-missing' : ''; ?>" dir="ltr" value="<?php echo esc_attr( $b_person['emp_code'] !== '' ? pz_loan_en_num( $b_person['emp_code'] ) : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">شماره همراه</label>
							<input type="text" class="pzl-fbox <?php echo $b_person['mobile'] === '' ? 'is-missing' : ''; ?>" dir="ltr" value="<?php echo esc_attr( $b_person['mobile'] !== '' ? pz_loan_en_num( $b_person['mobile'] ) : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">مبلغ وام</label>
							<select name="amount_mln" id="pz-ln-amount-sel" required>
								<?php foreach ( $amounts as $m_val => $m_lbl ) : ?>
									<option value="<?php echo (int) $m_val; ?>" <?php selected( $sel_amt, (int) $m_val ); ?>><?php echo esc_html( $m_lbl ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">وام بانک ملت</label>
							<select name="bank_name" required>
								<?php foreach ( $banks as $b_val => $b_lbl ) : ?>
									<option value="<?php echo esc_attr( $b_val ); ?>"><?php echo esc_html( $b_lbl ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">نوع قرارداد</label>
							<select name="b_contract" required>
								<?php foreach ( $contracts as $ct ) : ?>
									<option value="<?php echo esc_attr( $ct ); ?>" <?php selected( $b_person['contract_type'], $ct ); ?>><?php echo esc_html( $ct ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="pzl-fitem">
							<label class="pzl-flbl">استان / منطقه / معاونت</label>
							<input type="text" class="pzl-fbox <?php echo $b_person['province'] === '' ? 'is-missing' : ''; ?>" value="<?php echo esc_attr( $b_person['province'] !== '' ? $b_person['province'] : 'ناقص' ); ?>" readonly>
						</div>
					</div>

					<div class="pzl-foot">
						<?php if(pz_lm_owner() || !pz_lm_protected($b_person['nid'])) : ?><a class="pzl-btn ghost" href="<?php echo esc_url( $edit_b_url ); ?>">ویرایش مشخصات</a><?php endif; ?>
						<button type="submit" id="pz-ln-b-submit" class="pzl-btn" <?php echo ( $has_empty || $quota['remaining_mln'] <= 0 ) ? 'disabled' : ''; ?>>
							ثبت
						</button>
					</div>
				</form>

				<script>
				(function(){
					var sel = document.getElementById('pz-ln-amount-sel');
					var box = document.getElementById('pz-ln-quota-box');
					var err = document.getElementById('pz-ln-quota-err');
					var btn = document.getElementById('pz-ln-b-submit');
					var hasEmpty = <?php echo $has_empty ? 'true' : 'false'; ?>;
					if(!sel || !box || !btn || !err) return;
					var remMln = parseInt(box.getAttribute('data-rem-mln') || '0', 10);
					function checkQuota(){
						var val = parseInt(sel.value || '0', 10);
						if(remMln <= 0){
							err.style.display = 'block';
							err.textContent = 'خطا: «مقدار مجاز» بودجهٔ این استان به پایان رسیده است (0 تومان). امکان ثبت وام وجود ندارد.';
							btn.disabled = true;
						} else if(val > remMln){
							err.style.display = 'block';
							err.textContent = 'خطا: مبلغ انتخابی (' + val + ' میلیون تومان) بیشتر از «مقدار مجاز» باقی‌ماندهٔ استان (' + remMln + ' میلیون تومان) است.';
							btn.disabled = true;
						} else {
							err.style.display = 'none';
							btn.disabled = hasEmpty;
						}
					}
					sel.addEventListener('change', checkQuota);
					checkQuota();
				})();
				</script>
			<?php endif; ?>

			<?php
			/* ── فهرست پرونده‌های وام ثبت‌شده: فقط در صفحهٔ اول (قبل از وارد کردن کد ملی) نمایش داده می‌شود ── */
			if ( $b_nid_in === '' ) :
				$all_prov_reqs = $wpdb->get_results( $wpdb->prepare("SELECT * FROM {$t_reqs} WHERE province=%s AND id NOT IN (SELECT req_id FROM {$wpdb->prefix}pz_loan_recycle) ORDER BY id DESC",$prov), ARRAY_A );
				$prov_reqs     = [];
				foreach ( (array) $all_prov_reqs as $pr_r ) {
					if ( pz_loan_same_prov( $pr_r['province'], $prov ) ) {
						$prov_reqs[] = $pr_r;
					}
				}
				?>
				<div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--line)">
					<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px">
						<b style="font-size:14.5px;color:var(--ink)">
							فهرست پرونده‌های وام ثبت‌شدهٔ استان <?php echo esc_html( $prov ); ?> (<?php echo (int) count( $prov_reqs ); ?> مورد)
						</b>
					</div>

					<?php if ( empty( $prov_reqs ) ) : ?>
						<div style="padding:16px;text-align:center;color:var(--muted);font-size:13px;border:1.5px dashed var(--line);border-radius:12px">
							هنوز پروندهٔ وامی برای استان «<?php echo esc_html( $prov ); ?>» ثبت نشده است.
						</div>
					<?php else : ?>
						<div class="pzl-tbl-wrap">
							<table class="pzl-tbl">
								<thead>
									<tr>
										<th>ردیف</th>
										<th>نوبت</th>
										<th>وام گیرنده (کد ملی)</th>
										<th>مبلغ وام</th>
										<th>ضامن هم‌استان (کد ملی)</th>
										<th>وضعیت پرونده</th>
										<th>عملیات</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $prov_reqs as $idx => $r ) :
										$step2_url = add_query_arg( [ 'step' => 'guarantor', 'req_id' => (int) $r['id'], 'g_nid' => $r['g_nid'] ], $base_url );
										$step3_url = add_query_arg( [ 'step' => 'form', 'req_id' => (int) $r['id'] ], $base_url );
                                        $cancel=$wpdb->get_row($wpdb->prepare('SELECT state,reason FROM '.pz_lm_table('cancellations').' WHERE req_id=%d',$r['id']),ARRAY_A);
										?>
										<tr>
											<td dir="ltr"><?php echo (int) ( $idx + 1 ); ?></td>
											<td>وام <?php echo (int) $r['loan_num']; ?></td>
											<td>
												<b><?php echo esc_html( $r['b_first_name'] . ' ' . $r['b_last_name'] ); ?></b>
												<div style="font-size:11.5px;color:var(--muted)" dir="ltr"><?php echo esc_html( pz_loan_en_num( $r['b_nid'] ) ); ?></div>
											</td>
											<td><b style="color:var(--brand)"><?php echo (int) $r['amount_mln']; ?> میلیون تومان</b></td>
											<td>
												<?php if ( $r['g_nid'] !== '' ) : ?>
													<b><?php echo esc_html( $r['g_first_name'] . ' ' . $r['g_last_name'] ); ?></b>
													<div style="font-size:11.5px;color:var(--muted)" dir="ltr"><?php echo esc_html( pz_loan_en_num( $r['g_nid'] ) ); ?></div>
												<?php else : ?>
													<span style="color:#d97706">ثبت‌نشده</span>
												<?php endif; ?>
											</td>
											<td>
												<?php if ($cancel && $cancel['state']==='approved') : ?><span>لغوشده · مبلغ آزاد شده</span><?php elseif ($cancel && $cancel['state']==='pending') : ?><span>در انتظار تأیید لغو</span><?php elseif ( ! empty( $r['signed_form_path'] ) ) : ?>
													<span style="color:var(--brand);font-weight:700">تکمیل‌شده</span>
												<?php elseif ( $r['g_nid'] !== '' ) : ?>
													<span>آمادهٔ پرینت / بارگذاری فرم</span>
												<?php else : ?>
													<span style="color:#d97706">در انتظار ثبت ضامن</span>
												<?php endif; ?>
											</td>
											<td>
<?php
 if ($cancel) echo '<p>'.esc_html(['pending'=>'در انتظار تأیید لغو','approved'=>'لغوشده؛ بودجه برگشت داده شد','rejected'=>'درخواست لغو رد شد'][$cancel['state']]??$cancel['state']).'</p>';
 echo '<div class="pzl-row-actions">';
 if ((!$cancel || $cancel['state']!=='approved') && pz_lm_can_manage()) {
  echo '<form method="post">';wp_nonce_field('pz_loan_front','pz_loan_nonce');
  if(!pz_lm_owner())echo '<label>علت لغو (الزامی)<input name="reason" required></label>';
  echo '<input type="hidden" name="pz_loan_action" value="direct_cancel"><input type="hidden" name="req_id" value="'.(int)$r['id'].'"><button class="pzl-btn sm" type="submit" data-lm-confirm="پرونده لغو و مبلغ به بودجه برگردد؟ سابقه حفظ می‌شود.">لغو مستقیم</button></form>';
 } elseif (!$cancel || $cancel['state']==='rejected') {
  echo '<form method="post" class="pzl-cancel-request">';wp_nonce_field('pz_loan_front','pz_loan_nonce');
  echo '<input type="hidden" name="pz_loan_action" value="request_cancel"><input type="hidden" name="req_id" value="'.(int)$r['id'].'"><input name="reason" required placeholder="علت درخواست لغو" aria-label="علت درخواست لغو"><button class="pzl-btn sm" type="submit">ارسال درخواست لغو</button></form>';
 }

?>
<?php if (!$cancel || $cancel['state']!=='approved') : ?>
												<?php if ( $r['g_nid'] === '' ) : ?>
													<a class="pzl-btn sm" href="<?php echo esc_url( $step2_url ); ?>">ثبت ضامن</a>
												<?php else : ?>
													<a class="pzl-btn sm" href="<?php echo esc_url( $step3_url ); ?>">فرم تعهد / بارگذاری</a>
												<?php endif; ?>
											<?php endif; ?></div></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

		<?php
		/* ══════════════════════════════════════════════════════════════════
		 *  گام ۲: ضامن
		 * ══════════════════════════════════════════════════════════════════ */
		elseif ( $step === 'guarantor' ) :
			if ( $cur_req ) :
				$prev_step1_url = add_query_arg(
					[
						'step'   => 'borrower',
						'b_nid'  => $cur_req['b_nid'],
						'req_id' => (int) $cur_req['id'],
					],
					$base_url
				);
				?>
				<!-- جستجوی کد ملی ضامن -->
				<form method="get" action="<?php echo esc_url( $base_url ); ?>" class="pzl-search-row">
					<?php
					// phpcs:ignore WordPress.Security.NonceVerification
					foreach ( $_GET as $gk => $gv ) {
						if ( in_array( $gk, [ 'g_nid', 'step', 'req_id', 'loan_msg' ], true ) || ! is_scalar( $gv ) ) continue;
						echo '<input type="hidden" name="' . esc_attr( $gk ) . '" value="' . esc_attr( $gv ) . '">';
					}
					?>
					<input type="hidden" name="step" value="guarantor">
					<input type="hidden" name="req_id" value="<?php echo (int) $cur_req['id']; ?>">
					<div class="pzl-search-col">
						<label class="pzl-flbl">کد ملی ضامن</label>
						<input type="text" name="g_nid" class="pzl-fbox" dir="ltr" maxlength="10" placeholder="کد ملی 10 رقمی ضامن..." value="<?php echo esc_attr( pz_loan_en_num( $g_nid_in ) ); ?>" required>
					</div>
					<button type="submit" class="pzl-btn">بررسی ضامن</button>
				</form>

				<?php if ( $g_chk && $g_chk['ok'] && $g_person ) :
					$edit_g_url = add_query_arg(
						[
							'step'   => 'edit_g',
							'req_id' => (int) $cur_req['id'],
							'g_nid'  => $g_person['nid'],
						],
						$base_url
					);
					?>
					<form method="post" action="<?php echo esc_url( $base_url ); ?>">
						<?php wp_nonce_field( 'pz_loan_front', 'pz_loan_nonce' ); ?>
						<input type="hidden" name="pz_loan_action" value="submit_guarantor">
						<input type="hidden" name="req_id" value="<?php echo (int) $cur_req['id']; ?>">
						<input type="hidden" name="g_nid" value="<?php echo esc_attr( pz_loan_en_num( $g_person['nid'] ) ); ?>">

						<div class="pzl-grid">
							<div class="pzl-fitem">
								<label class="pzl-flbl">نام</label>
								<input type="text" class="pzl-fbox <?php echo $g_person['first_name'] === '' ? 'is-missing' : ''; ?>" value="<?php echo esc_attr( $g_person['first_name'] !== '' ? $g_person['first_name'] : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
							</div>

							<div class="pzl-fitem">
								<label class="pzl-flbl">نام خانوادگی</label>
								<input type="text" class="pzl-fbox <?php echo $g_person['last_name'] === '' ? 'is-missing' : ''; ?>" value="<?php echo esc_attr( $g_person['last_name'] !== '' ? $g_person['last_name'] : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
							</div>

							<div class="pzl-fitem">
								<label class="pzl-flbl">نام پدر</label>
								<input type="text" class="pzl-fbox <?php echo $g_person['father'] === '' ? 'is-missing' : ''; ?>" value="<?php echo esc_attr( $g_person['father'] !== '' ? $g_person['father'] : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
							</div>

							<div class="pzl-fitem">
								<label class="pzl-flbl">شماره شناسنامه</label>
								<input type="text" class="pzl-fbox <?php echo $g_person['sh_num'] === '' ? 'is-missing' : ''; ?>" dir="ltr" value="<?php echo esc_attr( $g_person['sh_num'] !== '' ? pz_loan_en_num( $g_person['sh_num'] ) : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
							</div>

							<div class="pzl-fitem">
								<label class="pzl-flbl">کد ملی</label>
								<input type="text" class="pzl-fbox" dir="ltr" value="<?php echo esc_attr( pz_loan_en_num( $g_person['nid'] ) ); ?>" readonly>
							</div>

							<div class="pzl-fitem">
								<label class="pzl-flbl">کد پرسنلی</label>
								<input type="text" class="pzl-fbox <?php echo $g_person['emp_code'] === '' ? 'is-missing' : ''; ?>" dir="ltr" value="<?php echo esc_attr( $g_person['emp_code'] !== '' ? pz_loan_en_num( $g_person['emp_code'] ) : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
							</div>

							<div class="pzl-fitem">
								<label class="pzl-flbl">شماره همراه</label>
								<input type="text" class="pzl-fbox <?php echo $g_person['mobile'] === '' ? 'is-missing' : ''; ?>" dir="ltr" value="<?php echo esc_attr( $g_person['mobile'] !== '' ? pz_loan_en_num( $g_person['mobile'] ) : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
							</div>

							<div class="pzl-fitem">
								<label class="pzl-flbl">نوع قرارداد</label>
								<select name="g_contract" required>
									<?php foreach ( $contracts as $ct ) : ?>
										<option value="<?php echo esc_attr( $ct ); ?>" <?php selected( $g_person['contract_type'], $ct ); ?>><?php echo esc_html( $ct ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="pzl-fitem">
								<label class="pzl-flbl">محل خدمت</label>
								<input type="text" class="pzl-fbox <?php echo $g_person['workplace'] === '' ? 'is-missing' : ''; ?>" value="<?php echo esc_attr( $g_person['workplace'] !== '' ? $g_person['workplace'] : 'ناقص (نیاز به ویرایش)' ); ?>" readonly>
							</div>
						</div>

						<div class="pzl-foot between">
							<a class="pzl-btn ghost" href="<?php echo esc_url( $prev_step1_url ); ?>">مرحله قبل</a>
							<div style="display:flex;gap:10px;align-items:center">
								<a class="pzl-btn ghost" href="<?php echo esc_url( $edit_g_url ); ?>">ویرایش</a>
								<button type="submit" class="pzl-btn" <?php echo $g_has_empty ? 'disabled' : ''; ?>>ثبت</button>
							</div>
						</div>
					</form>
				<?php else : ?>
					<div class="pzl-foot between">
						<a class="pzl-btn ghost" href="<?php echo esc_url( $prev_step1_url ); ?>">مرحله قبل</a>
						<span></span>
					</div>
				<?php endif; ?>
			<?php endif; ?>

		<?php
		/* ══════════════════════════════════════════════════════════════════
		 *  گام ۳: فرم چاپی رسمی «فرم تعهد و کسر از حقوق» + بارگذاری فرم امضاشده
		 * ══════════════════════════════════════════════════════════════════ */
		elseif ( $step === 'form' && $cur_req ) :
			$logo_alt  = PZ_URI . '/assets/img/loan-logo-alt.png';
			$logo_pz   = PZ_URI . '/assets/img/loan-logo.png';
			$b_full    = trim( $cur_req['b_first_name'] . ' ' . $cur_req['b_last_name'] );
			$g_full    = trim( $cur_req['g_first_name'] . ' ' . $cur_req['g_last_name'] );
			$bank_lbl  = preg_replace( '/^وام\s+/u', '', (string) $cur_req['bank_name'] );
			$bank_lbl  = preg_replace( '/^بانک\s+/u', '', trim( $bank_lbl ) );
			if ( $bank_lbl === '' ) $bank_lbl = 'ملت';
			$amt_toman = number_format( ( (int) $cur_req['amount_mln'] ) * 1000000 );
			$home_loan = remove_query_arg( [ 'step', 'req_id', 'b_nid', 'g_nid', 'loan_msg' ], $base_url );
			$prev_g    = add_query_arg( [ 'step' => 'guarantor', 'req_id' => (int) $cur_req['id'], 'g_nid' => $cur_req['g_nid'] ], $base_url );
			?>
			<!-- برگهٔ رسمی A4 «فرم تعهد و کسر از حقوق» (دقیقاً مطابق فایل PDF ویرایش‌شدهٔ کارفرما) -->
			<div class="pz-ln-paper" id="pz-loan-printable-area">
				<div class="pz-ln-paper-hdr">
					<div class="pz-ln-paper-logo">
						<img src="<?php echo esc_url( $logo_alt ); ?>" alt="لوگوی سازمان نمونه">
					</div>
					<div class="pz-ln-paper-center">
						<div class="pz-ln-paper-besm">بسمه تعالی</div>
						<h2 class="pz-ln-paper-title">فرم تعهد و کسر از حقوق</h2>
					</div>
					<div class="pz-ln-paper-logo">
						<img src="<?php echo esc_url( $logo_pz ); ?>" alt="رفاه‌یار">
					</div>
				</div>

				<div class="pz-ln-paper-frame">
					<!-- کادر اول: تعهد متقاضی (وام‌گیرنده) -->
					<div class="pz-ln-paper-box">
						<div class="pz-ln-paper-row4">
							<div>اینجانب : <span class="pz-ln-paper-val-rtl"><?php echo esc_html( $b_full ); ?></span></div>
							<div>شماره پرسنلی : <span class="pz-ln-paper-val"><?php echo esc_html( pz_loan_en_num( $cur_req['b_emp_code'] ) ); ?></span></div>
							<div>کد ملی: <span class="pz-ln-paper-val"><?php echo esc_html( pz_loan_en_num( $cur_req['b_nid'] ) ); ?></span></div>
							<div>منطقه /معاونت /اداره: <span class="pz-ln-paper-val-rtl"><?php echo esc_html( $cur_req['b_province'] ); ?></span></div>
						</div>

						<div class="pz-ln-paper-row2">
							<div>متقاضی دریافت وام از بانک: <span class="pz-ln-paper-val-rtl"><?php echo esc_html( 'بانک ' . $bank_lbl ); ?></span></div>
							<div>می باشم و متعهد می گردم شخصاً اقساط وام به مبلغ : <span class="pz-ln-paper-val"><?php echo esc_html( $amt_toman ); ?></span> تومان</div>
						</div>

						<p class="pz-ln-paper-p">
							مذکور را به موقع پرداخت نمایم درصورت عدم پرداخت به موقع اقساط به معاونت مالی و پشتیبانی شرکت سازمان وکالت تام و بلاعزل می دهم به محض اعلام بانک وام دهنده کلیه اقساط معوقه و جاری را از حقوق و مزایای ماهانه و هرگونه مطالبات اینجانب دفعتاً و یکجا کسر نماید . ضمناً با علم به اینکه کسر و ارسال اقساط از طریق اداری مستلزم طی مراحل اداری بوده و نیاز به زمان دارد پرداخت هرگونه جریمه تاخیر و یا دیرکرد ناشی از تاخیر در ارسال اقساط بعهده اینجانب بوده ؛ لذا خواهشمنداست با عنایت به تعهد فوق دستورفرمائید درخصوص صدور گواهی حقوق باتعهد کسر اقساط معوقه از حساب اینجانب و پرداخت در وجه بانک <span class="pz-ln-paper-val-rtl"><?php echo esc_html( $bank_lbl ); ?></span> اقدام لازم مبذول دارند .
						</p>

						<div class="pz-ln-paper-sign-row">
							<div class="pz-ln-paper-sign-col">
								<div>نام و نام خانوادگی متقاضی : <strong><?php echo esc_html( $b_full ); ?></strong></div>
								<div style="margin-top:24px">امضاء و اثرانگشت</div>
							</div>
							<div class="pz-ln-paper-sign-col">
								<div>مهر و امضاء اداره مربوطه</div>
								<div style="height:40px"></div>
							</div>
						</div>
					</div>

					<!-- کادر دوم: تعهد ضامن -->
					<div class="pz-ln-paper-box">
						<div class="pz-ln-paper-row4">
							<div>اینجانب : <span class="pz-ln-paper-val-rtl"><?php echo esc_html( $g_full ); ?></span></div>
							<div>شماره پرسنلی : <span class="pz-ln-paper-val"><?php echo esc_html( pz_loan_en_num( $cur_req['g_emp_code'] ) ); ?></span></div>
							<div>کد ملی: <span class="pz-ln-paper-val"><?php echo esc_html( pz_loan_en_num( $cur_req['g_nid'] ) ); ?></span></div>
							<div>منطقه /معاونت /اداره: <span class="pz-ln-paper-val-rtl"><?php echo esc_html( $cur_req['g_workplace'] !== '' ? $cur_req['g_workplace'] : $cur_req['province'] ); ?></span></div>
						</div>

						<div class="pz-ln-paper-row2">
							<div>بدینوسیله بازپرداخت اقساط وام دریافتی آقای /خانم : <span class="pz-ln-paper-val-rtl"><?php echo esc_html( $b_full ); ?></span></div>
							<div>از بانک /صندوق: <span class="pz-ln-paper-val-rtl"><?php echo esc_html( 'بانک ' . $bank_lbl ); ?></span></div>
						</div>

						<p class="pz-ln-paper-p">
							مشروحه فوق را کلاً تضمین و کلیه تعهدات وام گیرنده به شرح فوق در مورد اینجانب نیز عیناً صادق و جاری بوده و به اداره کل امور مالی شرکت سازمان وکالت می دهم درصورت عدم پرداخت اقساط با اعلام بانک وام دهنده کلیه اقساط را از حقوق و مزایای ماهیانه و سایر مطالبات اینجانب کسر نمایند
						</p>

						<div class="pz-ln-paper-sign-row">
							<div class="pz-ln-paper-sign-col">
								<div>نام و نام خانوادگی ضامن : <strong><?php echo esc_html( $g_full ); ?></strong></div>
								<div style="margin-top:24px">امضاء و اثرانگشت</div>
							</div>
							<div class="pz-ln-paper-sign-col">
								<div>مهر و امضاء اداره مربوطه</div>
								<div style="height:40px"></div>
							</div>
						</div>
					</div>

					<!-- کادر سوم: رفاه‌یار خدمات اول سازمان -->
					<div class="pz-ln-paper-box">
						<div style="font-size:14.5px;font-weight:900;margin-bottom:10px;color:#000">
							رفاه‌یار خدمات اول سازمان
						</div>
						<p class="pz-ln-paper-p" style="margin-bottom:18px">
							با عنایت به مراتب فوق خواهشمند است دستورفرمائید درخصوص پرداخت وام مورد تقاضای نامبرده اقدام مقتضی مبذول دارند .
						</p>
						<div class="pz-ln-paper-sign-row3">
							<div style="text-align:right">نام و نام خانوادگی :</div>
							<div>سمت :</div>
							<div>مهر و امضاء</div>
						</div>
						<div style="height:30px"></div>
					</div>
				</div>
			</div>

			<!-- بخش بارگذاری فرم تعهد امضاشده و نوار دکمه‌های پایین (خانه · مرحله قبل · پرینت · ثبت) -->
			<form method="post" action="<?php echo esc_url( $base_url ); ?>" enctype="multipart/form-data" class="no-print" style="margin-top:18px">
				<?php wp_nonce_field( 'pz_loan_front', 'pz_loan_nonce' ); ?>
				<input type="hidden" name="pz_loan_action" value="upload_signed_form">
				<input type="hidden" name="req_id" value="<?php echo (int) $cur_req['id']; ?>">

				<div style="padding:16px 18px;border-radius:14px;border:1.5px solid var(--line);background:var(--bg)">
					<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
						<b style="font-size:14px;color:var(--ink)">بارگذاری فرم تعهد و کسر از حقوق امضاشده</b>
						<?php if ( ! empty( $cur_req['signed_form_path'] ) ) : ?>
							<a class="pzl-btn sm ghost" href="<?php echo esc_url( $cur_req['signed_form_path'] ); ?>" target="_blank" rel="noopener">مشاهده فایل بارگذاری‌شده</a>
						<?php endif; ?>
					</div>
					<input type="file" name="signed_form" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*" class="pzl-fbox" style="padding-top:9px" required>
				</div>

				<div class="pzl-foot between">
					<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
						<a class="pzl-btn ghost" href="<?php echo esc_url( $home_loan ); ?>">خانه</a>
						<a class="pzl-btn ghost" href="<?php echo esc_url( $prev_g ); ?>">مرحله قبل</a>
					</div>
					<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
						<button type="button" class="pzl-btn ghost" onclick="window.print()">پرینت</button>
						<button type="submit" class="pzl-btn">ثبت</button>
					</div>
				</div>
			</form>
		<?php endif; ?>

		</section>
	</div>
	<?php
}
