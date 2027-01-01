<?php
/** متن کامل یک خبر تصویری یا ویدیویی. */
if ( ! defined( 'ABSPATH' ) ) exit;
$item = $GLOBALS['pz_news_current_item'] ?? null;
if ( ! $item ) return;
get_header();
$image = ! empty( $item->image_id ) ? wp_get_attachment_image_url( (int) $item->image_id, 'full' ) : '';
$video = ! empty( $item->video_id ) ? wp_get_attachment_url( (int) $item->video_id ) : '';
$video_mime = ! empty( $item->video_id ) ? (string) get_post_mime_type( (int) $item->video_id ) : '';
/* در صفحهٔ کامل، ویدئوی پیوست‌شده جای تصویر را می‌گیرد؛ تصویر برای کارت آرشیو حفظ می‌شود. */
$video_featured = (bool) $video;
?>
<main class="page pz-news-page pz-news-detail-page">
	<div class="container pz-news-container">
		<div class="pz-news-back-row"><?php echo pz_back_link( pz_news_archive_url( $item->category ?? 'image' ), 'بازگشت به اخبار' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="pz-news-article-shell">
		<article class="pz-news-detail">
			<div class="pz-news-detail-overview">
				<?php if ( $video_featured ) : ?>
					<div class="pz-news-detail-video"><video controls playsinline preload="metadata"><source src="<?php echo esc_url( $video ); ?>" type="<?php echo esc_attr( $video_mime ); ?>">مرورگر شما از پخش این ویدئو پشتیبانی نمی‌کند.</video></div>
				<?php elseif ( $image ) : ?>
					<figure class="pz-news-detail-image pz-news-zoomable"><img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $item->title ) ); ?>"><button type="button" class="pz-news-zoom-trigger" aria-label="بزرگ‌نمایی تصویر خبر" title="بزرگ‌نمایی تصویر"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3M21 16v3a2 2 0 0 1-2 2h-3"></path></svg></button></figure>
				<?php endif; ?>
				<header class="pz-news-detail-head">
					<div class="pz-news-detail-title" role="heading" aria-level="1"><?php echo pz_news_kses_rich( $item->title ); ?></div>
					<time class="pz-news-date" datetime="<?php echo esc_attr( mysql2date( 'c', $item->published_at ) ); ?>">
						<span class="pz-news-calendar" aria-hidden="true">▦</span>
						<?php echo esc_html( pz_news_format_date( $item->published_at ) ); ?>
					</time>
					<div class="pz-news-detail-lead"><?php echo pz_news_kses_rich( $item->lead_text ); ?></div>
				</header>
			</div>
			<div class="pz-news-content"><?php echo pz_news_kses_rich( wpautop( $item->content ) ); ?></div>
			<?php if ( $video && ! $video_featured ) : ?>
				<section class="pz-news-secondary-media"><h2>ویدئوی خبر</h2><video controls playsinline preload="metadata"><source src="<?php echo esc_url( $video ); ?>" type="<?php echo esc_attr( $video_mime ); ?>">مرورگر شما از پخش این ویدئو پشتیبانی نمی‌کند.</video></section>
			<?php endif; ?>
			<?php $source = trim( (string) ( $item->source_text ?? '' ) ); if ( $source !== '' ) : ?>
				<footer class="pz-news-source"><strong>منبع:</strong><div><?php echo pz_news_kses_rich( $source ); ?></div></footer>
			<?php endif; ?>
		</article>
		</div>
	</div>
</main>
<div class="pz-news-lightbox" id="pz-news-lightbox" role="dialog" aria-modal="true" aria-label="نمایش بزرگ تصویر خبر" hidden>
	<div class="pz-news-lightbox-backdrop" data-pz-lightbox-close></div>
	<div class="pz-news-lightbox-panel" role="document">
		<button type="button" class="pz-news-lightbox-close" aria-label="بستن تصویر" title="بستن">&times;</button>
		<img class="pz-news-lightbox-image" src="" alt="">
		<div class="pz-news-zoom-controls" role="group" aria-label="کنترل بزرگ‌نمایی تصویر">
			<button type="button" class="pz-news-zoom-out" aria-label="کوچک‌نمایی" title="کوچک‌نمایی">−</button>
			<output class="pz-news-zoom-level" aria-live="polite">100%</output>
			<button type="button" class="pz-news-zoom-reset" aria-label="بازگشت به اندازهٔ اولیه" title="بازگشت به اندازهٔ اولیه">۱:۱</button>
			<button type="button" class="pz-news-zoom-in" aria-label="بزرگ‌نمایی" title="بزرگ‌نمایی">+</button>
		</div>
	</div>
</div>
<style>
.pz-news-back-row{width:100%;max-width:1180px;box-sizing:border-box;display:flex;justify-content:flex-start;direction:rtl;margin:0 auto 12px}.pz-news-back-row .pz-back{display:inline-flex;align-items:center;gap:8px;margin-bottom:16px;padding:10px 18px;border-radius:12px;font-size:13.5px;font-weight:600;text-decoration:none;color:var(--ink);background:var(--surface);border:1px solid var(--line);transition:border-color .2s,background .2s,transform .2s,box-shadow .2s}.pz-news-back-row .pz-back:hover{border-color:var(--brand);transform:translateX(3px);background:color-mix(in srgb,var(--brand) 8%,transparent);box-shadow:0 4px 14px color-mix(in srgb,var(--brand) 14%,transparent)}.pz-news-back-row .pz-back:focus-visible{outline:2px solid var(--brand);outline-offset:2px}.pz-news-back-row .pz-back .pz-ar{width:16px;height:16px;flex:0 0 auto;stroke:currentColor;stroke-width:2.2;fill:none;stroke-linecap:round;stroke-linejoin:round;transition:transform .2s}.pz-news-back-row .pz-back:hover .pz-ar{transform:translateX(3px)}html[data-theme="dark"] .pz-news-back-row .pz-back:hover{color:var(--brand-2)}.pz-news-article-shell{width:100%;max-width:1180px;box-sizing:border-box;margin:0 auto;padding:26px;background:var(--surface-2);border:1px solid var(--line);border-radius:18px;box-shadow:var(--shadow)}.pz-news-detail{width:100%;max-width:none;margin:0;padding:0;background:transparent;border:0;box-shadow:none}.pz-news-detail-overview{display:grid;grid-template-columns:minmax(270px,360px) minmax(0,1fr);grid-template-areas:"image head";gap:30px;align-items:start;direction:ltr;padding:0;background:transparent;border:0;border-radius:0;box-shadow:none}
.pz-news-detail-overview .pz-news-detail-image,.pz-news-detail-overview .pz-news-detail-video{grid-area:image;width:100%;box-sizing:border-box;margin:0;padding:7px;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:0 3px 8px rgba(0,0,0,.12);overflow:hidden}.pz-news-detail-overview .pz-news-detail-video{aspect-ratio:4/3}
.pz-news-detail-overview .pz-news-detail-image img{display:block;width:100%;height:auto;max-height:560px;margin:0;object-fit:contain;border-radius:2px}.pz-news-detail-overview .pz-news-detail-video video{display:block;width:100%;height:100%;max-height:none;margin:0;object-fit:cover;border-radius:2px}
.pz-news-detail-overview .pz-news-detail-head{grid-area:head;min-width:0;direction:rtl;text-align:right;margin:0}
.pz-news-detail-title{margin:0 0 10px;color:var(--ink);font-size:clamp(22px,2.4vw,30px);font-weight:800;line-height:1.8}.pz-news-detail-title p{margin:0}.pz-news-detail-title h1,.pz-news-detail-title h2,.pz-news-detail-title h3{margin:0;font:inherit}
.pz-news-detail-overview .pz-news-date{margin:0 0 14px;padding-bottom:11px;border-bottom:1px dashed var(--line)}
.pz-news-detail-overview .pz-news-detail-lead{margin:0;color:var(--muted);font-size:15px;line-height:2.2;text-align:justify}.pz-news-detail-lead p{margin:0 0 .5em}
.pz-news-detail-page .pz-news-content{margin-top:25px;padding:0 4px}.pz-news-content [style*="font-size"]{line-height:1.8}
.pz-news-secondary-media{margin-top:28px}.pz-news-secondary-media h2{margin:0 0 12px;color:var(--ink);font-size:18px}.pz-news-secondary-media video{display:block;width:min(100%,900px);max-height:620px;background:#000;border-radius:12px}.pz-news-secondary-media .pz-news-detail-image{max-width:900px;margin:0;padding:8px;background:#fff;border:1px solid var(--line);border-radius:10px}.pz-news-secondary-media .pz-news-detail-image img{display:block;width:100%;height:auto;max-height:680px;object-fit:contain}
.pz-news-source{display:flex;align-items:flex-start;gap:14px;margin-top:28px;padding:14px 18px;border:2px solid color-mix(in srgb,var(--brand) 48%,var(--line));border-radius:12px;background:linear-gradient(135deg,color-mix(in srgb,var(--brand) 11%,var(--surface)),var(--surface));box-shadow:0 4px 14px color-mix(in srgb,var(--brand) 12%,transparent);color:var(--ink);font-size:14px}.pz-news-source strong{flex:0 0 auto;color:var(--brand);font-size:14px}.pz-news-source p{margin:0}html[data-theme="light"] .pz-news-source{border-color:rgba(19,92,125,.56);background:linear-gradient(135deg,#e8f2f6,#f7fbfc);box-shadow:0 4px 14px rgba(19,92,125,.15)}html[data-theme="light"] .pz-news-source strong{color:#135c7d}
@media(max-width:760px){.pz-news-article-shell{padding:16px}.pz-news-detail-overview{grid-template-columns:minmax(0,1fr);grid-template-areas:"head" "image";gap:18px}.pz-news-detail-overview .pz-news-detail-image,.pz-news-detail-overview .pz-news-detail-video{max-width:500px;margin-inline:auto}.pz-news-detail-overview .pz-news-detail-video{aspect-ratio:16/10}.pz-news-detail-overview .pz-news-detail-image img{max-height:620px}.pz-news-detail-title{font-size:22px}.pz-news-detail-page .pz-news-content{margin-top:20px}.pz-news-source{gap:8px;flex-direction:column}.pz-news-back-row{margin-bottom:10px}}
.pz-news-zoomable{position:relative}.pz-news-zoom-trigger{position:absolute;top:auto;left:auto;right:14px;bottom:14px;z-index:2;display:grid;place-items:center;width:36px;height:36px;padding:8px;border:1px solid rgba(255,255,255,.78);border-radius:50%;background:rgba(8,24,32,.84);color:#fff;box-shadow:0 3px 14px rgba(0,0,0,.38);cursor:zoom-in;opacity:0;transform:scale(.92);transition:opacity .18s ease,transform .18s ease,background .18s ease}.pz-news-zoom-trigger svg{width:100%;height:100%;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}.pz-news-zoomable:hover .pz-news-zoom-trigger,.pz-news-zoom-trigger:focus-visible{opacity:1;transform:scale(1)}.pz-news-zoom-trigger:hover{background:rgba(15,126,114,.96)}.pz-news-zoom-trigger:focus-visible,.pz-news-lightbox-close:focus-visible{outline:3px solid #55e0c0;outline-offset:3px}.pz-news-lightbox[hidden]{display:none!important}.pz-news-lightbox{position:fixed;inset:0;z-index:999999;display:grid;place-items:center;padding:0;box-sizing:border-box;overflow:hidden}.pz-news-lightbox-backdrop{position:absolute;inset:0;background:rgba(3,9,14,.91);backdrop-filter:blur(5px)}.pz-news-lightbox-panel{position:relative;z-index:1;display:grid;place-items:center;width:100vw;height:100vh;height:100dvh;max-width:100vw;max-height:100vh;max-height:100dvh;overflow:hidden}.pz-news-lightbox .pz-news-lightbox-panel img.pz-news-lightbox-image{display:block!important;width:auto!important;height:auto!important;max-width:calc(100vw - 48px)!important;max-height:calc(100vh - 48px)!important;max-height:calc(100dvh - 48px)!important;object-fit:contain!important;border-radius:8px;box-shadow:0 18px 70px rgba(0,0,0,.5)}.pz-news-lightbox-close{position:fixed;top:max(14px,env(safe-area-inset-top));right:max(14px,env(safe-area-inset-right));z-index:2;display:grid;place-items:center;width:40px;height:40px;padding:0;border:1px solid rgba(255,255,255,.5);border-radius:50%;background:rgba(10,24,32,.92);color:#fff;font:400 28px/1 Arial,sans-serif;cursor:pointer;box-shadow:0 3px 14px rgba(0,0,0,.35)}.pz-news-lightbox-close:hover{background:#138c7a}@media(hover:none){.pz-news-zoom-trigger{opacity:1;transform:none}}@media(max-width:600px){.pz-news-zoom-trigger{right:max(14px,env(safe-area-inset-right));bottom:max(14px,env(safe-area-inset-bottom))}.pz-news-lightbox-panel{width:100vw;height:100vh;height:100dvh}.pz-news-lightbox .pz-news-lightbox-panel img.pz-news-lightbox-image{max-width:calc(100vw - 24px)!important;max-height:calc(100vh - 24px)!important;max-height:calc(100dvh - 24px)!important;border-radius:4px}.pz-news-lightbox-close{top:max(12px,env(safe-area-inset-top));right:max(12px,env(safe-area-inset-right));width:40px;height:40px}}
.pz-news-lightbox-image{transform-origin:center center;will-change:transform;touch-action:none}.pz-news-zoom-controls{position:fixed;left:50%;bottom:max(18px,env(safe-area-inset-bottom));z-index:4;display:flex;align-items:center;gap:6px;direction:ltr;padding:6px;border:1px solid rgba(255,255,255,.24);border-radius:999px;background:rgba(8,20,28,.88);box-shadow:0 6px 24px rgba(0,0,0,.4);backdrop-filter:blur(10px);transform:translateX(-50%)}.pz-news-zoom-controls button{display:grid;place-items:center;min-width:34px;width:34px;height:34px;padding:0;border:1px solid rgba(255,255,255,.18);border-radius:50%;background:rgba(255,255,255,.1);color:#fff;font:600 20px/1 Arial,sans-serif;cursor:pointer;transition:background .15s ease,opacity .15s ease}.pz-news-zoom-controls button:hover:not(:disabled){background:rgba(24,157,137,.9)}.pz-news-zoom-controls button:focus-visible{outline:2px solid #55e0c0;outline-offset:2px}.pz-news-zoom-controls button:disabled{opacity:.4;cursor:not-allowed}.pz-news-zoom-controls .pz-news-zoom-reset{width:auto;min-width:36px;padding:0 8px;border-radius:999px;font-size:12px}.pz-news-zoom-level{min-width:42px;color:#fff;text-align:center;font:600 12px/1.2 Arial,sans-serif}.pz-news-lightbox-image[style*="scale"]{cursor:grab}.pz-news-lightbox-image[style*="scale(1)"]{cursor:default}
</style>
<script>
(function(){
	var box=document.getElementById('pz-news-lightbox');
	if(!box)return;
	var big=box.querySelector('.pz-news-lightbox-image');
	var close=box.querySelector('.pz-news-lightbox-close');
	var zoomIn=box.querySelector('.pz-news-zoom-in');
	var zoomOut=box.querySelector('.pz-news-zoom-out');
	var zoomReset=box.querySelector('.pz-news-zoom-reset');
	var zoomLevel=box.querySelector('.pz-news-zoom-level');
	var panel=box.querySelector('.pz-news-lightbox-panel');
	var lastFocus=null;
	var oldBodyOverflow='';
	var oldHtmlOverflow='';
	var zoom=1, panX=0, panY=0, dragging=false, dragX=0, dragY=0, startX=0, startY=0;
	function updateZoom(){
		var boundX=Math.max(0,(big.offsetWidth*zoom-panel.clientWidth)/2);
		var boundY=Math.max(0,(big.offsetHeight*zoom-panel.clientHeight)/2);
		panX=Math.max(-boundX,Math.min(boundX,panX));
		panY=Math.max(-boundY,Math.min(boundY,panY));
		big.style.transform='translate3d('+panX+'px,'+panY+'px,0) scale('+zoom+')';
		big.style.cursor=zoom>1?'grab':'default';
		zoomLevel.textContent=Math.round(zoom*100)+'%';
		zoomOut.disabled=zoom<=1;
		zoomIn.disabled=zoom>=4;
		zoomReset.disabled=zoom===1;
	}
	function setZoom(next){zoom=Math.max(1,Math.min(4,Math.round(next*100)/100));updateZoom();}
	function openImage(button){
		var figure=button.closest('.pz-news-zoomable');
		var image=figure&&figure.querySelector('img');
		if(!image)return;
		lastFocus=button;
		zoom=1;panX=0;panY=0;
		big.style.transform='translate3d(0,0,0) scale(1)';
		big.alt=image.alt||'';
		big.onload=updateZoom;
		big.src=image.currentSrc||image.src;
		oldBodyOverflow=document.body.style.overflow;
		oldHtmlOverflow=document.documentElement.style.overflow;
		box.hidden=false;
		document.body.style.overflow='hidden';
		document.documentElement.style.overflow='hidden';
		if(big.complete)updateZoom();
		close.focus();
	}
	function closeImage(){
		if(box.hidden)return;
		box.hidden=true;
		big.removeAttribute('src');
		big.style.transform='translate3d(0,0,0) scale(1)';
		zoom=1;panX=0;panY=0;
		document.body.style.overflow=oldBodyOverflow;
		document.documentElement.style.overflow=oldHtmlOverflow;
		if(lastFocus&&document.contains(lastFocus))lastFocus.focus();
	}
	zoomIn.addEventListener('click',function(){setZoom(zoom+.25);});
	zoomOut.addEventListener('click',function(){setZoom(zoom-.25);});
	zoomReset.addEventListener('click',function(){zoom=1;panX=0;panY=0;updateZoom();});
	big.addEventListener('pointerdown',function(event){
		if(zoom<=1)return;
		dragging=true;dragX=event.clientX;dragY=event.clientY;startX=panX;startY=panY;
		big.style.cursor='grabbing';
		if(big.setPointerCapture)big.setPointerCapture(event.pointerId);
		event.preventDefault();
	});
	big.addEventListener('pointermove',function(event){if(!dragging)return;panX=startX+event.clientX-dragX;panY=startY+event.clientY-dragY;updateZoom();big.style.cursor='grabbing';});
	function stopDrag(){dragging=false;if(!box.hidden)updateZoom();}
	big.addEventListener('pointerup',stopDrag);
	big.addEventListener('pointercancel',stopDrag);
	window.addEventListener('resize',function(){if(!box.hidden)updateZoom();});
	document.addEventListener('click',function(event){
		var trigger=event.target.closest('.pz-news-zoom-trigger');
		if(trigger){openImage(trigger);return;}
		if(event.target.closest('.pz-news-lightbox-close')||event.target.hasAttribute('data-pz-lightbox-close'))closeImage();
	});
	document.addEventListener('keydown',function(event){if(!box.hidden&&event.key==='Escape'){event.preventDefault();closeImage();}});
})();
</script>
<?php get_footer(); ?>
