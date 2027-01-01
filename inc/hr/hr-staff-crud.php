<?php
/**
 * افزودن، ویرایش و حذف کارکنان
 *
 * خواستهٔ کارفرما:
 *   «قابلیت حذف و اضافه بزار شاید کسی جدید اضافه یا حذف بشه»
 *
 * 🔴 مهم‌ترین تصمیم طراحی — حذف نرم (soft delete):
 *
 *   وقتی کارمندی از شرکت می‌رود، ارزیابی‌های قبلی‌اش نباید
 *   پاک شوند. دلایل:
 *     · گزارش‌های دوره‌های گذشته خراب می‌شود
 *     · میانگین واحدها عوض می‌شود
 *     · سابقهٔ قانونی از بین می‌رود
 *     · اگر دوباره استخدام شود، تاریخچه‌اش هست
 *
 *   پس «حذف» یعنی active = 0 :
 *     · وارد سامانه نمی‌شود
 *     · در فهرست ارزیابی نمی‌آید
 *     · ولی سوابقش در گزارش‌ها می‌ماند
 *
 *   حذف واقعی فقط با تأیید دوگانه و فقط اگر هیچ ارزیابی نداشته باشد.
 *
 * @package RefahYar
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * افزودن یا ویرایش یک کارمند
 *
 * @param array $data   داده‌های خام (از فرم)
 * @param int   $id     ۰ = افزودن · غیرصفر = ویرایش
 * @return array [ ok, message, id ]
 */
function pz_hr_save_staff( $data, $id = 0 ) {
	global $wpdb;

	$id    = (int) $id;
	$table = pz_hr_table( 'staff' );

	/* ---------- کد ملی ---------- */
	$nid = pz_hr_valid_nid( $data['nid'] ?? '' );
	if ( ! $nid ) {
		return [ false, 'کد ملی نامعتبر است. (رقم کنترل نمی‌خواند)', 0 ];
	}

	/* تکراری نباشد */
	$dup = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$table} WHERE nid = %s AND id <> %d", $nid, $id
	) );
	if ( $dup ) {
		$other = pz_hr_staff( $nid );
		return [ false, sprintf(
			'این کد ملی قبلاً برای «%s» ثبت شده است.',
			pz_hr_name( $other )
		), 0 ];
	}

	/* ---------- نام ---------- */
	$first = trim( (string) ( $data['first_name'] ?? '' ) );
	$last  = trim( (string) ( $data['last_name'] ?? '' ) );

	if ( $first === '' && $last === '' ) {
		return [ false, 'نام و نام خانوادگی نمی‌تواند خالی باشد.', 0 ];
	}

	/* ---------- سرپرست‌ها ---------- */
	$m1 = pz_hr_digits( $data['manager_nid'] ?? '' );
	$m2 = pz_hr_digits( $data['manager2_nid'] ?? '' );

	if ( $m1 ) $m1 = str_pad( $m1, 10, '0', STR_PAD_LEFT );
	if ( $m2 ) $m2 = str_pad( $m2, 10, '0', STR_PAD_LEFT );

	/* سرپرست خودش نباشد */
	if ( $m1 === $nid ) {
		return [ false, 'کسی نمی‌تواند سرپرست خودش باشد.', 0 ];
	}
	if ( $m2 === $nid ) $m2 = '';
	if ( $m2 === $m1 )  $m2 = '';   // دو سرپرست یکسان بی‌معنی است

	/* سرپرست باید وجود داشته باشد */
	foreach ( [ 'اول' => $m1, 'دوم' => $m2 ] as $lbl => $m ) {
		if ( $m && ! pz_hr_staff( $m ) ) {
			return [ false, "سرپرست {$lbl} با کد ملی {$m} در فهرست کارکنان نیست.", 0 ];
		}
	}

	/* 🔴 حلقهٔ سرپرستی — الف سرپرست ب، ب سرپرست الف */
	if ( $m1 && pz_hr_makes_loop( $nid, $m1 ) ) {
		return [ false, 'این انتخاب حلقهٔ سرپرستی می‌سازد. '
		              . 'یعنی این شخص در زنجیرهٔ مدیران خودش قرار می‌گیرد.', 0 ];
	}

	/* ---------- نقش ---------- */
	$role = $data['role'] ?? 'staff';
	if ( ! array_key_exists( $role, pz_hr_roles() ) ) $role = 'staff';

	/* ---------- تیک‌های ارزیابی ---------- */
	$post = trim( (string) ( $data['post'] ?? '' ) );

	if ( isset( $data['self_eval'] ) || isset( $data['mgr_eval'] ) ) {
		$se = ! empty( $data['self_eval'] ) ? 1 : 0;
		$me = ! empty( $data['mgr_eval'] )  ? 1 : 0;
	} else {
		list( $se, $me ) = pz_hr_default_flags( $role, $post );
	}

	$row = [
		'emp_code'     => mb_substr( trim( (string) ( $data['emp_code'] ?? '' ) ), 0, 20 ),
		'nid'          => $nid,
		'first_name'   => mb_substr( $first, 0, 60 ),
		'last_name'    => mb_substr( $last, 0, 80 ),
		'mobile'       => pz_hr_norm_mobile( $data['mobile'] ?? '' ),
		'unit'         => mb_substr( trim( (string) ( $data['unit'] ?? '' ) ), 0, 120 ),
		'post'         => mb_substr( $post, 0, 160 ),
		'manager_nid'  => $m1,
		'manager2_nid' => $m2,
		'role'         => $role,
		'self_eval'    => $se,
		'mgr_eval'     => $me,
		'active'       => isset( $data['active'] ) ? ( $data['active'] ? 1 : 0 ) : 1,
	];

	if ( $id ) {
		$wpdb->update( $table, $row, [ 'id' => $id ] );
		pz_hr_log( 'edit_staff', 'staff', $id, $nid . ' — ' . $first . ' ' . $last );
		return [ true, 'اطلاعات به‌روزرسانی شد.', $id ];
	}

	$row['created_at'] = current_time( 'mysql' );
	$wpdb->insert( $table, $row );
	$new_id = (int) $wpdb->insert_id;

	pz_hr_log( 'add_staff', 'staff', $new_id, $nid . ' — ' . $first . ' ' . $last );

	return [ true, 'کارمند جدید افزوده شد.', $new_id ];
}

/**
 * 🔴 آیا این انتخاب حلقهٔ سرپرستی می‌سازد؟
 *
 * مثال خطرناک:
 *   احمد سرپرست رضا است
 *   حالا رضا را سرپرست احمد کنیم → حلقهٔ بی‌نهایت
 *
 * زنجیرهٔ مدیران را بالا می‌رویم و می‌بینیم به خودمان
 * می‌رسیم یا نه. سقف ۲۰ مرحله برای اطمینان.
 *
 * @param string $staff_nid   شخص
 * @param string $manager_nid سرپرست پیشنهادی
 * @return bool
 */
function pz_hr_makes_loop( $staff_nid, $manager_nid ) {
	$seen  = [];
	$cur   = $manager_nid;
	$guard = 0;

	while ( $cur && $guard++ < 20 ) {

		if ( $cur === $staff_nid ) return true;   // به خودمان رسیدیم
		if ( isset( $seen[ $cur ] ) ) return true; // حلقهٔ موجود

		$seen[ $cur ] = true;

		$m = pz_hr_staff( $cur );
		if ( ! $m ) break;

		$cur = $m['manager_nid'];
	}

	return false;
}

/**
 * غیرفعال کردن (حذف نرم)
 *
 * سوابق ارزیابی دست‌نخورده می‌ماند.
 */
function pz_hr_deactivate( $id ) {
	global $wpdb;

	$id  = (int) $id;
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'staff' ) . " WHERE id = %d", $id
	), ARRAY_A );

	if ( ! $row ) return [ false, 'کارمند پیدا نشد.' ];

	/* 👑 مدیرعامل محافظت‌شده است — نسخه ۲.۹.۰
	   محافظت سمت سرور، نه فقط غیرفعال کردن دکمه در مرورگر. */
	if ( ( $row['role'] ?? '' ) === 'ceo'
	  && ( ! function_exists( 'pz_hr_opt' ) || pz_hr_opt( 'ceo_hidden_admin' ) ) ) {
		return [ false, '👑 مدیرعامل محافظت‌شده است و غیرفعال نمی‌شود. '
		              . 'اگر لازم است، اول تنظیم «در پیشخوان هم پنهان باشد» را خاموش کنید.' ];
	}

	/* اگر زیرمجموعه دارد، اول باید تکلیفشان روشن شود */
	$subs = pz_hr_count_subordinates( $row['nid'] );
	if ( $subs ) {
		return [ false, sprintf(
			'این شخص سرپرست %d نفر است. اول سرپرست آن‌ها را عوض کنید.',
			$subs
		) ];
	}

	$wpdb->update( pz_hr_table( 'staff' ), [ 'active' => 0 ], [ 'id' => $id ] );

	/* 🚀 ۳.۷۳.۰ — حافظهٔ موقت کارکنان باید تازه شود */
	if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();
	pz_hr_log( 'deactivate', 'staff', $id, $row['nid'] );

	return [ true, sprintf(
		'«%s» غیرفعال شد. سوابق ارزیابی‌اش حفظ شد.',
		pz_hr_name( $row )
	) ];
}

/**
 * فعال کردن دوباره
 */
function pz_hr_activate( $id ) {
	global $wpdb;
	$id = (int) $id;

	$wpdb->update( pz_hr_table( 'staff' ), [ 'active' => 1 ], [ 'id' => $id ] );

	/* 🚀 ۳.۷۳.۰ — حافظهٔ موقت کارکنان باید تازه شود */
	if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();
	pz_hr_log( 'activate', 'staff', $id );

	return [ true, 'دوباره فعال شد.' ];
}

/**
 * تعداد زیرمجموعهٔ فعال (سرپرست اول یا دوم)
 */
function pz_hr_count_subordinates( $nid ) {
	global $wpdb;
	$nid = pz_hr_digits( $nid );
	if ( ! $nid ) return 0;

	return (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM " . pz_hr_table( 'staff' ) . "
		 WHERE active = 1 AND ( manager_nid = %s OR manager2_nid = %s )",
		$nid, $nid
	) );
}

/**
 * تعداد ارزیابی‌های ثبت‌شدهٔ یک نفر
 *
 * هم ارزیابی‌هایی که دربارهٔ اوست، هم آن‌هایی که خودش داده.
 */
function pz_hr_count_evals( $nid ) {
	global $wpdb;
	$nid = pz_hr_digits( $nid );
	if ( ! $nid ) return 0;

	return (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM " . pz_hr_table( 'evals' ) . "
		 WHERE staff_nid = %s OR rater_nid = %s",
		$nid, $nid
	) );
}

/**
 * 🔴 حذف کامل و همیشگی
 *
 * فقط وقتی مجاز است که:
 *   ۱ هیچ ارزیابی نداشته باشد (نه دربارهٔ او، نه از او)
 *   ۲ زیرمجموعه نداشته باشد
 *   ۳ کاربر عبارت تأیید را دقیق تایپ کرده باشد
 *
 * چرا این‌قدر سخت‌گیرانه؟ چون برگشت‌پذیر نیست.
 *
 * @param int    $id
 * @param string $confirm باید دقیقاً «حذف کامل» باشد
 */
function pz_hr_delete_forever( $id, $confirm = '' ) {
	global $wpdb;

	if ( trim( $confirm ) !== 'حذف کامل' ) {
		return [ false, 'برای حذف همیشگی باید عبارت «حذف کامل» را تایپ کنید.' ];
	}

	$id  = (int) $id;
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'staff' ) . " WHERE id = %d", $id
	), ARRAY_A );

	if ( ! $row ) return [ false, 'کارمند پیدا نشد.' ];

	$n = pz_hr_count_evals( $row['nid'] );
	if ( $n ) {
		return [ false, sprintf(
			'این شخص %d ارزیابی ثبت‌شده دارد. حذف کامل ممکن نیست — '
			. 'به‌جایش «غیرفعال» کنید تا سوابق حفظ شود.',
			$n
		) ];
	}

	$subs = pz_hr_count_subordinates( $row['nid'] );
	if ( $subs ) {
		return [ false, sprintf( 'سرپرست %d نفر است. اول آن‌ها را جابه‌جا کنید.', $subs ) ];
	}

	$name = pz_hr_name( $row );

	$wpdb->delete( pz_hr_table( 'staff' ), [ 'id' => $id ] );

	/* 🚀 ۳.۷۳.۰ — حافظهٔ موقت کارکنان باید تازه شود */
	if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();
	pz_hr_log( 'delete_forever', 'staff', $id, $row['nid'] . ' — ' . $name );

	return [ true, sprintf( '«%s» برای همیشه حذف شد.', $name ) ];
}

/**
 * جابه‌جایی گروهی سرپرست
 *
 * وقتی سرپرستی می‌رود، همهٔ زیرمجموعه‌اش باید به یکی دیگر
 * منتقل شوند. بدون این، باید ۳۰ نفر را دستی عوض کرد.
 *
 * @param string $from کد ملی سرپرست قبلی
 * @param string $to   کد ملی سرپرست جدید (خالی = بدون سرپرست)
 * @return array [ ok, message, count ]
 */
function pz_hr_reassign( $from, $to ) {
	global $wpdb;

	$from = pz_hr_digits( $from );
	$to   = pz_hr_digits( $to );

	if ( ! $from ) return [ false, 'سرپرست قبلی مشخص نیست.', 0 ];
	if ( $from === $to ) return [ false, 'سرپرست جدید با قبلی یکی است.', 0 ];

	if ( $to && ! pz_hr_staff( $to ) ) {
		return [ false, 'سرپرست جدید در فهرست کارکنان نیست.', 0 ];
	}

	$table = pz_hr_table( 'staff' );

	/* حلقه نسازد */
	if ( $to ) {
		$kids = $wpdb->get_col( $wpdb->prepare(
			"SELECT nid FROM {$table} WHERE manager_nid = %s", $from
		) );
		foreach ( (array) $kids as $k ) {
			if ( $k === $to || pz_hr_makes_loop( $k, $to ) ) {
				return [ false, 'این جابه‌جایی حلقهٔ سرپرستی می‌سازد.', 0 ];
			}
		}
	}

	$n1 = $wpdb->query( $wpdb->prepare(
		"UPDATE {$table} SET manager_nid = %s WHERE manager_nid = %s", $to, $from
	) );
	$n2 = $wpdb->query( $wpdb->prepare(
		"UPDATE {$table} SET manager2_nid = %s WHERE manager2_nid = %s", $to, $from
	) );

	/* اگر سرپرست دوم با اول یکی شد، دومی پاک شود */
	$wpdb->query( "UPDATE {$table} SET manager2_nid = '' WHERE manager2_nid = manager_nid" );

	$total = (int) $n1 + (int) $n2;
	pz_hr_log( 'reassign', 'staff', 0, "{$from} → {$to} ({$total} نفر)" );

	return [ true, sprintf( '%d نفر منتقل شدند.', $total ), $total ];
}

/**
 * ساخت رمز اولیه برای یک نفر
 *
 * ⭐ نسخه ۲.۷.۰ — رمز اولیه دیگر تصادفی نیست، همان کد ملی است.
 *    دلیل: کارمند بدون گرفتن هیچ کاغذی می‌تواند وارد شود.
 *    امنیت: must_change = 1 → اولین ورود اجباراً رمز عوض می‌شود.
 *
 * @return array [ ok, message, password ]
 */
function pz_hr_make_password( $id ) {
	global $wpdb;

	$id  = (int) $id;
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM " . pz_hr_table( 'staff' ) . " WHERE id = %d", $id
	), ARRAY_A );

	if ( ! $row ) return [ false, 'کارمند پیدا نشد.', '' ];

	/* رمز اولیه = کد ملی خود شخص */
	$plain = (string) $row['nid'];

	if ( $plain === '' ) {
		return [ false, 'این کارمند کد ملی ندارد — اول کد ملی را وارد کنید.', '' ];
	}

	$wpdb->update( pz_hr_table( 'staff' ), [
		'pass_hash'   => pz_hr_hash( $plain ),
		'must_change' => 1,
	], [ 'id' => $id ] );

	/* 🚀 ۳.۷۳.۰ — حافظهٔ موقت کارکنان تازه شود */
	if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();

	pz_hr_log( 'reset_pass_nid', 'staff', $id, $row['nid'] );

	return [ true, 'رمز روی کد ملی تنظیم شد.', $plain ];
}

/**
 * 🔑 بازنشانی رمز **همهٔ** کارکنان فعال — نسخه ۶.۱۴.۰
 *
 * خواستهٔ کارفرما: «قابلیت ریست کردن همهٔ رمزها را بگذار».
 * این نسخه برای پیشخوان وردپرس است (همتای pz_hr_do_reset_all در سامانه).
 *
 * رمز هر کس روی **کد ملی خودش** می‌رود و در ورود بعدی مجبور است
 * رمز تازه بسازد. کسی که کد ملی ندارد رد می‌شود.
 *
 * ⏳ ساخت هر هش امن ≈ ۰٫۲۵ ثانیه؛ برای ۳۳۰ نفر نزدیک یک دقیقه.
 *
 * @return array [ ok, message ]
 */
function pz_hr_make_password_all() {

	global $wpdb;

	if ( ! current_user_can( 'manage_options' ) ) {
		return [ false, 'دسترسی ندارید.' ];
	}

	/* 🔴 بدون این‌ها اجرا وسط کار می‌برید و فقط بخشی از رمزها عوض می‌شد */
	@set_time_limit( 600 );
	ignore_user_abort( true );

	$st   = pz_hr_table( 'staff' );
	$rows = (array) $wpdb->get_results(                      // phpcs:ignore WordPress.DB.PreparedSQL
		"SELECT id, nid FROM {$st} WHERE active = 1", ARRAY_A );

	$n = 0;
	$skipped = 0;

	foreach ( $rows as $row ) {

		$nid = (string) $row['nid'];
		if ( $nid === '' ) { $skipped++; continue; }

		$wpdb->update( $st, [
			'pass_hash'   => pz_hr_hash( $nid ),
			'must_change' => 1,
		], [ 'id' => (int) $row['id'] ] );

		$n++;
	}

	if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();

	pz_hr_log( 'reset_pass_all', 'staff', 0, sprintf(
		'بازنشانی گروهی از پیشخوان — %d نفر (%d بدون کد ملی رد شد)', $n, $skipped
	) );

	return [ true, sprintf(
		'🔑 رمز %s نفر روی کد ملی خودشان بازنشانی شد. '
		. 'هر کس با کد ملی وارد می‌شود و در همان ورود اول رمز تازه می‌سازد.%s',
		function_exists( 'pz_sv_fa_num' ) ? pz_sv_fa_num( $n ) : $n,
		$skipped ? sprintf( ' (%d نفر کد ملی نداشتند و رد شدند.)', $skipped ) : ''
	) ];
}


/**
 * ساخت رمز برای کسانی که هنوز رمز ندارند
 *
 * ⭐ نسخه ۲.۷.۰ — رمز = کد ملی
 *
 * @return array [ nid => [ name, pass ] ]
 */
function pz_hr_make_all_passwords() {
	global $wpdb;

	$rows = $wpdb->get_results(
		"SELECT id, nid, first_name, last_name FROM " . pz_hr_table( 'staff' ) . "
		 WHERE active = 1 AND pass_hash = ''", ARRAY_A
	);

	$out = [];
	foreach ( (array) $rows as $r ) {
		$plain = (string) $r['nid'];
		if ( $plain === '' ) continue;   /* بدون کد ملی رمز نمی‌سازیم */

		$wpdb->update( pz_hr_table( 'staff' ), [
			'pass_hash'   => pz_hr_hash( $plain ),
			'must_change' => 1,
		], [ 'id' => $r['id'] ] );

		if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();

		$out[ $r['nid'] ] = [
			'name' => trim( $r['first_name'] . ' ' . $r['last_name'] ),
			'pass' => $plain,
		];
	}

	if ( $out ) {
		pz_hr_log( 'bulk_pass_nid', 'staff', 0, count( $out ) . ' نفر' );
	}

	return $out;
}

/**
 * بازنشانی رمز همهٔ کارکنان فعال روی کد ملی
 *
 * ⚠️ خطرناک — رمز کسانی که خودشان رمز عوض کرده‌اند هم برمی‌گردد.
 *    فقط با تأیید دومرحله‌ای در پیشخوان فراخوانی می‌شود.
 *
 * ⭐ نسخه ۲.۷.۰
 *
 * @return array [ ok, message, count ]
 */
function pz_hr_reset_all_to_nid( $confirm = '' ) {
	global $wpdb;

	if ( trim( (string) $confirm ) !== 'بازنشانی همه' ) {
		return [ false, 'برای بازنشانی همه باید عبارت «بازنشانی همه» را دقیقاً تایپ کنید.', 0 ];
	}

	$rows = $wpdb->get_results(
		"SELECT id, nid FROM " . pz_hr_table( 'staff' ) . "
		 WHERE active = 1 AND nid <> ''", ARRAY_A
	);

	$n = 0;
	foreach ( (array) $rows as $r ) {
		$plain = (string) $r['nid'];
		if ( $plain === '' ) continue;

		$wpdb->update( pz_hr_table( 'staff' ), [
			'pass_hash'   => pz_hr_hash( $plain ),
			'must_change' => 1,
		], [ 'id' => (int) $r['id'] ] );

		if ( function_exists( 'pz_hr_staff_cache_clear' ) ) pz_hr_staff_cache_clear();
		$n++;
	}

	pz_hr_log( 'reset_all_nid', 'staff', 0, $n . ' نفر' );

	return [ true, sprintf(
		'رمز %s نفر روی کد ملی خودشان بازنشانی شد. همه در اولین ورود باید رمز عوض کنند.',
		pz_sv_fa_num( $n )
	), $n ];
}

/**
 * جستجو و فهرست کارکنان — برای صفحهٔ مدیریت
 *
 * @param array $args
 * @return array [ rows, total ]
 */
function pz_hr_list_staff( $args = [] ) {
	global $wpdb;

	$a = wp_parse_args( $args, [
		'search'   => '',
		'unit'     => '',
		'role'     => '',
		'active'   => 1,     // 1 · 0 · -1 (همه)
		'per_page' => 50,
		'page'     => 1,
	] );

	$table = pz_hr_table( 'staff' );
	$where = [ '1=1' ];
	$prep  = [];

	if ( (int) $a['active'] >= 0 ) {
		$where[] = 'active = %d';
		$prep[]  = (int) $a['active'];
	}

	if ( $a['search'] !== '' ) {
		$like    = '%' . $wpdb->esc_like( trim( $a['search'] ) ) . '%';
		$where[] = '( first_name LIKE %s OR last_name LIKE %s
		              OR nid LIKE %s OR emp_code LIKE %s OR mobile LIKE %s )';
		array_push( $prep, $like, $like, $like, $like, $like );
	}

	if ( $a['unit'] !== '' ) {
		$where[] = 'unit = %s';
		$prep[]  = $a['unit'];
	}

	if ( $a['role'] !== '' ) {
		$where[] = 'role = %s';
		$prep[]  = $a['role'];
	}

	$w = implode( ' AND ', $where );

	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$w}";
	$total = (int) ( $prep
		? $wpdb->get_var( $wpdb->prepare( $count_sql, $prep ) )
		: $wpdb->get_var( $count_sql ) );

	$per  = max( 1, min( 500, (int) $a['per_page'] ) );
	$page = max( 1, (int) $a['page'] );
	$off  = ( $page - 1 ) * $per;

	$sql  = "SELECT * FROM {$table} WHERE {$w}
	         ORDER BY unit, last_name, first_name LIMIT %d OFFSET %d";
	$rows = $wpdb->get_results(
		$wpdb->prepare( $sql, array_merge( $prep, [ $per, $off ] ) ),
		ARRAY_A
	);

	return [ 'rows' => $rows, 'total' => $total, 'pages' => (int) ceil( $total / $per ) ];
}
