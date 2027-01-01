<?php
/** فهرست عمومی اخبار تصویری. */
if ( ! defined( 'ABSPATH' ) ) exit;
$title_filter = sanitize_text_field( wp_unslash( $_GET['title'] ?? '' ) );
$lead_filter  = sanitize_text_field( wp_unslash( $_GET['lead'] ?? '' ) );
$body_filter  = sanitize_text_field( wp_unslash( $_GET['body'] ?? '' ) );
$paged = max( 1, absint( $_GET['paged'] ?? get_query_var( 'paged' ) ) );
$filters = [ 'title' => $title_filter, 'lead' => $lead_filter, 'body' => $body_filter ];
$category = sanitize_key( get_query_var( 'pz_news_category' ) );
$categories = pz_news_categories();
if ( ! isset( $categories[ $category ] ) ) $category = 'image';
$section_title = $categories[ $category ];
$result = pz_news_archive_items( $filters, $paged, 12, $category );
get_header();
?>
<main class="page pz-news-page">
	<div class="container pz-news-container">
		<section class="pz-news-shell" aria-labelledby="pz-news-heading">
			<header class="pz-news-heading">
				<span class="pz-news-kicker">رفاه‌یار خدمات اول سازمان</span>
				<h1 id="pz-news-heading"><?php echo esc_html( $section_title ); ?></h1>
			</header>

			<nav class="pz-news-sections" aria-label="دسته‌بندی اخبار">
				<?php foreach ( $categories as $slug => $label ) : ?>
					<a href="<?php echo esc_url( pz_news_archive_url( $slug ) ); ?>" class="<?php echo $category === $slug ? 'is-active' : ''; ?>" <?php echo $category === $slug ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<form class="pz-news-search" method="get" action="<?php echo esc_url( pz_news_archive_url( $category ) ); ?>" role="search" aria-label="جست‌وجوی اخبار">
				<label class="screen-reader-text" for="pz-news-search-title">جست‌وجو در تیتر</label>
				<input id="pz-news-search-title" type="search" name="title" value="<?php echo esc_attr( $title_filter ); ?>" placeholder="تیتر…">
				<label class="screen-reader-text" for="pz-news-search-lead">جست‌وجو در لید</label>
				<input id="pz-news-search-lead" type="search" name="lead" value="<?php echo esc_attr( $lead_filter ); ?>" placeholder="لید…">
				<label class="screen-reader-text" for="pz-news-search-body">جست‌وجو در متن خبر</label>
				<input id="pz-news-search-body" type="search" name="body" value="<?php echo esc_attr( $body_filter ); ?>" placeholder="متن…">
				<button type="submit" class="pz-news-search-button">جست‌وجو</button>
			</form>

			<?php if ( $result['items'] ) : ?>
				<div class="pz-news-grid">
					<?php foreach ( $result['items'] as $item ) :
						$url = pz_news_item_url( $item->id );
						$is_video_card = ( ( $item->featured_media ?? 'image' ) === 'video' && ! empty( $item->video_id ) );
						$image = $item->image_id ? wp_get_attachment_image_url( (int) $item->image_id, 'large' ) : '';
					?>
					<a class="pz-news-card" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( 'مطالعهٔ خبر: ' . wp_strip_all_tags( $item->title ) ); ?>">
						<div class="pz-news-card-image<?php echo $is_video_card ? ' is-video' : ''; ?>">
							<?php if ( $is_video_card && $image ) : ?>
								<img src="<?php echo esc_url( $image ); ?>" alt="" loading="lazy" decoding="async">
								<span class="pz-news-card-play" aria-hidden="true"></span>
							<?php elseif ( ! $is_video_card && $image ) : ?>
								<img src="<?php echo esc_url( $image ); ?>" alt="" loading="lazy" decoding="async">
							<?php else : ?>
								<span class="pz-news-video-placeholder" aria-hidden="true"><span></span></span>
							<?php endif; ?>
						</div>
						<div class="pz-news-card-body">
							<div class="pz-news-card-title" role="heading" aria-level="2"><?php echo pz_news_kses_rich( $item->title ); ?></div>
							<div class="pz-news-lead"><?php echo pz_news_kses_rich( $item->lead_text ); ?></div>
							<time class="pz-news-date" datetime="<?php echo esc_attr( mysql2date( 'c', $item->published_at ) ); ?>">
								<span class="pz-news-calendar" aria-hidden="true">▦</span>
								<?php echo esc_html( pz_news_format_date( $item->published_at ) ); ?>
							</time>
						</div>
					</a>
					<?php endforeach; ?>
				</div>
				<?php if ( $result['pages'] > 1 ) : ?>
					<nav class="pz-news-pagination" aria-label="صفحه‌بندی اخبار">
						<?php for ( $p = 1; $p <= $result['pages']; $p++ ) :
							$query = array_filter( [ 'title' => $title_filter, 'lead' => $lead_filter, 'body' => $body_filter, 'paged' => $p ], static function ( $v ) { return $v !== '' && $v !== 0; } );
							$page_url = add_query_arg( $query, pz_news_archive_url( $category ) );
						?>
							<a href="<?php echo esc_url( $page_url ); ?>" class="<?php echo $p === $paged ? 'is-current' : ''; ?>" <?php echo $p === $paged ? 'aria-current="page"' : ''; ?>><?php echo esc_html( (string) $p ); ?></a>
						<?php endfor; ?>
					</nav>
				<?php endif; ?>
			<?php else : ?>
				<div class="pz-news-empty">
					<span aria-hidden="true">⌕</span>
					<p><?php echo ( $title_filter || $lead_filter || $body_filter ) ? 'خبری با این مشخصات پیدا نشد.' : 'هنوز خبری منتشر نشده است.'; ?></p>
				</div>
			<?php endif; ?>
		</section>
	</div>
</main>
<?php get_footer(); ?>
