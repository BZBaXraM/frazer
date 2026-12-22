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
				<div class="row prod-page-list">
					{$_modx->resource.localizator_content}
					{'Localizator' | snippet : [
					'snippet' => 'pdoResources',
					'parents' => $_modx->resource.id,
					'limit' => 0,
					'depth' => 0,
					'includeTVs' => 'productPrewiev',
					'tvPrefix' => '',
					'sortby' => '{"menuindex":"ASC"}',
					'tpl' => 'categoryItem.tpl'
					]}
				</div>
			</div>
		</div>
	</div>
</div>
{/block}