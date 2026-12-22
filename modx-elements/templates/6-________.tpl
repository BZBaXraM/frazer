{extends 'template:1'}
{block 'content'}
<div class="mouse-parallax2">
	<div class="mouse-parallax-bg2"></div>
</div>
<div class="main">
	<div class="container">
		<div class="row">
			<div class="col-md-12">
				{include '_crumbs.tpl'}
				<h1 class="page-h1">{$_modx->resource.longtitle ?: $_modx->resource.pagetitle}</h1>
			</div>
		</div>
		<div class="row">
			<div class="col-md-12 content">
				{if $_modx->resource.introtext}
				<div class="mb80">
					<h2 class="page-h3"><span>{$_modx->resource.introtext}</span></h2>
				</div>
				{/if}
				<div class="row mb80">
					{'Localizator' | snippet : [
					'snippet' => 'pdoResources',
					'parents' => $_modx->resource.id,
					'limit' => 0,
					'includeTVs' => 'postPrewiev',
					'tvPrefix' => '',
					'sortby' => '{"menuindex":"ASC"}',
					'tpl' => 'postItem.tpl'
					]}
				</div>
			</div>
		</div>
	</div>
</div>
{/block}