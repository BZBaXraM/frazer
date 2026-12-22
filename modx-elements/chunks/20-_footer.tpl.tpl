<footer class="footer">
	<div class="footer-top">
		<div class="container">
			<div class="row">
				<div class="col-md-3">
					<div class="footer-top__inner">
						<div class="footer-top__left">
							<img src="assets/apps/img/footer1.svg" alt="">
						</div>
						<div class="footer-top__right">
							<p class="footer-top__h">{'loc_15' | lexicon}</p>
							<p class="footer-top__p">{'loc_16' | lexicon}</p>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="footer-top__inner">
						<div class="footer-top__left">
							<img src="assets/apps/img/footer2.svg" alt="">
						</div>
						<div class="footer-top__right">
							<p class="footer-top__h">{'loc_17' | lexicon}</p>
							<p class="footer-top__p">{'loc_18' | lexicon}</p>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="footer-top__inner">
						<div class="footer-top__left">
							<img src="assets/apps/img/footer3.svg" alt="">
						</div>
						<div class="footer-top__right">
							<p class="footer-top__h">{'loc_19' | lexicon}</p>
							<p class="footer-top__p">{'loc_20' | lexicon}</p>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="footer-top__inner">
						<div class="footer-top__left">
							<img src="assets/apps/img/footer4.svg" alt="">
						</div>
						<div class="footer-top__right">
							<p class="footer-top__h">{'loc_21' | lexicon}</p>
							<p class="footer-top__p">{'loc_22' | lexicon}</p>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="footer-center">
		<div class="container">
			<div class="row">
				<div class="col-md-3">
					<div class="footer__logo">
						{if $_modx->resource.id !== 1}
						<a href="{$_modx->config.site_url}">
							<img src="assets/apps/img/logo.svg" alt="{$_modx->config.site_name}">
						</a>
						{else}
						<span>
							<img src="assets/apps/img/logo.svg" alt="{$_modx->config.site_name}">
						</span>
						{/if}
					</div>
					<button class="footer__call" data-bs-toggle="modal" data-bs-target="#callModal">{'loc11' | lexicon}</button>
					<p class="footer__phone"><a href="tel:{'loc_14' | lexicon | call}">{'loc_14' | lexicon}</a></p>
				</div>
				<div class="col-md-9">
					<div class="row">
						<div class="col-md-12">
							<p class="footer__capt"><b>{'loc_13' | lexicon}</b></p>
						</div>
						<div class="col-md-6">
							<div class="footer-address">
								<p class="footer-address__h f-adress">{'loc_11' | lexicon}</p>
								<p class="footer-address__p">{'loc_12' | lexicon}</p>
							</div>
							<div class="footer-address">
								<p class="footer-address__h f-shedule">{'loc_9' | lexicon}</p>
								<p class="footer-address__p">{'loc_10' | lexicon}</p>
							</div>
						</div>
						<div class="col-md-6">
							{'!Localizator' | snippet : [
							'snippet' => 'pdoMenu',
							'parents' => 0,
							'level' => 1,
							'limit' => 0,
							'tplOuter' => '@INLINE <ul class="footer-ul">{$wrapper}</ul>',
							'tpl' => '@INLINE <li {$classes}><a href="{$link}" {$classes}>{$menutitle}</a></li>',
							'firstClass' => '',
							'lastClass' => ''
							]}
						</div>
					</div>
				</div>
				<div class="col-md-6">
					<div class="footer-bottom footer-bottom-mob" style="display: none;">
						<p>{'loc_8' | lexicon}</p>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="footer-bottom">
		<div class="container">
			<div class="row">
				<div class="col-md-12">
					<p>{'loc_8' | lexicon}</p>
				</div>
			</div>
		</div>
	</div>
</footer>




