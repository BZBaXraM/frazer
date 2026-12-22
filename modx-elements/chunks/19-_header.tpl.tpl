<button type="button" class="scrolled-menu" aria-controls="site-menu" aria-expanded="false" aria-label="{'loc_menu' | lexicon}">
	<img src="assets/apps/img/menu.svg" alt="">
</button>
<div class="mob-header container">
	<div class="row">
		<div class="col-md-12">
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
	</div>
</div>

<header class="header" id="site-menu" tabindex="-1" aria-label="{'loc_navigation' | lexicon}">
	<button type="button" class="header-close" aria-label="{'loc_menu_close' | lexicon}">
		<img src="assets/apps/img/close.svg" alt="">
	</button>
	<div class="header__center">
		<div class="container">
			<div class="row">
				<div class="header__left">
					<div class="header__logo">
						{if $_modx->resource.id !== 1}
						<a href="{$_modx->config.site_url}">
							<img src="assets/apps/img/logo2.svg" alt="{$_modx->config.site_name}">
						</a>
						{else}
						<span>
							<img src="assets/apps/img/logo2.svg" alt="{$_modx->config.site_name}">
						</span>
						{/if}
					</div>
				</div>
				<div class="header__right">
					<div class="header__right_top">
						<div class="header-search">
							{'!FlazerSearchForm' | snippet : ['header'=>1]}
						</div>
						<div class="header-lng">
							<button type="button" class="header-lng__span" aria-controls="site-languages" aria-expanded="false" aria-label="{'loc_language' | lexicon}">
								<img class="imglang {$active}" src="assets/apps/img/flags/flag_{$_modx->config.cultureKey}.png" alt="{$_modx->config.cultureKey}">
								{*switch $_modx->config.cultureKey}
								{case 'az'}
									Azərbaycan
								{case 'en'}
									English
								{case 'tr'}
									Türkiye
								{case 'ru'}
									Русский
								{/switch*}
							</button>
							<ul class="header-lng__ul" id="site-languages">
								{'!getLanguages' | snippet : ['tpl' => 'langList.tpl']}
							</ul>
						</div>
					</div>
					<div class="header__right_bottom">
						{'!Localizator' | snippet : [
						'snippet' => 'pdoMenu',
						'parents' => 0,
						'level' => 1,
						'limit' => 0,
						'tplOuter' => '@INLINE <ul class="header__right_ul">{$wrapper}</ul>',
						'tpl' => '@INLINE <li {$classes}><a href="{$link}" {$classes}>{$menutitle}</a></li>',
						'firstClass' => '',
						'lastClass' => ''
						]}
					</div>
				</div>
			</div>
		</div>
	</div>
</header>