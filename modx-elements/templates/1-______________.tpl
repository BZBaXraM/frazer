{*
. в сниппете getLanguages изменить протокол при ssl
. sitemap не работает
*}


<!DOCTYPE html>
<html lang="{$_modx->config.cultureKey}">
<head>
	{include '_head.tpl'}
</head>
<body>
	{include '_header.tpl'}
	{block 'content'}
	
	{*Slider*}
	<div class="container first mb80">
		<div class="row">
			<div class="col-md-12">
				<div class="mouse-parallax">
					<div class="mouse-parallax-bg"></div>
				</div>
				<div class="first__block">
					<h1 class="first__h">{$_modx->resource.baseSliderTitle}</h1>
					{$_modx->resource.baseSliderDesc | replace : "<ul>" : "<ul class=\"first__ul\">"}
					<a href="#" class="nmain-btn" data-bs-toggle="modal" data-bs-target="#callModal">{$_modx->resource.baseSliderBtn}</a>
				</div>
				<div class="first-slider slick-slider slick-theme">
					{set $rows = json_decode($_modx->resource.baseSlider, true)}
					{foreach $rows as $row}
						<div class="item">
							<div class="first-slider__item">
								<img src="{$row.ico}" alt="{$row.title}">
								<a href="{$row.link | url}" class="first-slider__capt"><b>{$row.title}</b></a>
							</div>
						</div>
					{/foreach}
				</div>
			</div>
		</div>
	</div>

	{*Blog*}
	<div class="container mb80 fnews">
		<div class="row">
			<div class="col-md-3">
				<h3 class="page-h3 first-page-h3"><span>{'loc_1' | lexicon}</span></h3>
				<a href="{11 | url}" class="nmain-btn">{'loc_2' | lexicon}</a>
			</div>
			<div class="col-md-9">
				<div class="row">
					{'Localizator' | snippet : [
					'snippet' => 'pdoResources',
					'parents' => 11,
					'limit' => 2,
					'includeTVs' => 'postPrewiev',
					'tvPrefix' => '',
					'sortby' => '{"menuindex":"ASC"}',
					'tpl' => 'postItem.tpl'
					]}
				</div>
			</div>
		</div>
	</div>

	{*Products*}
	<div class="prods mb80">
		<div class="container">
			<div class="row">
				<div class="col-md-4">
					<h3 class="page-h3 first-page-h3"><span>{'loc_5' | lexicon}</span></h3>
					<div class="mouse-parallax1">
						<div class="mouse-parallax-bg1"></div>
					</div>
				</div>
				{'Localizator' | snippet : [
				'snippet' => 'pdoResources',
				'parents' => 6,
				'limit' => 0,
				'where' => '{"template:=":2}'
				'includeTVs' => 'productPrewiev',
				'tvPrefix' => '',
				'sortby' => '{"menuindex":"ASC"}',
				'tpl' => 'baseCategoryItem.tpl'
				]}
			</div>
		</div>
	</div>

	{include 'b.form.tpl'}

	{/block}
	{include '_footer.tpl'}

	<div class="modal fade" id="callModal" tabindex="-1" aria-labelledby="callback-title" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'loc_close' | lexicon}">
					<img src="assets/apps/img/close.svg" alt="">
				</button>
				<div class="call-modal-inner">
					{'!FlazerForm' | snippet : ['kind'=>'callback']}
					<p class="cmi-p">{'loc_35' | lexicon}</p>
					<p class="cmi-phone"><a href="tel:{'loc_14' | lexicon | call}">{'loc_14' | lexicon}</a></p>
					<p class="cmi-mail"><a href="mailto:{'loc_30' | lexicon}">{'loc_30' | lexicon}</a></p>
				</div>
			</div>
		</div>
	</div>

	<script src='https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js'></script>
	<script src='assets/apps/js/bootstrap.min.js'></script>
	<script src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.js" integrity="sha512-uURl+ZXMBrF4AwGaWmEetzrd+J5/8NRkWAvJx5sbPSSuOb0bZLqf+tOzniObO00BjHa/dD7gub9oCGMLPQHtQA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
	<script src='assets/apps/js/jquery.inputmask.min.js'></script>
	<script src='assets/apps/js/scripts.js?v=20261215-mobile'></script>
</body>
</html>