{extends 'template:1'}
{block 'content'}
<div class="main">
	<div class="container">
		<div class="row">
			<div class="col-md-12">
				{include '_crumbs.tpl'}
				<h1 class="page-h1">{$_modx->resource.longtitle ?: $_modx->resource.pagetitle}</h1>
			</div>
		</div>
		<div class="row">
			<div class="col-md-4">
				<img src="{$_modx->resource.productPrewiev}" alt="{$_modx->resource.pagetitle}" class="prod__img" style="width: 100%">
			</div>
			<div class="col-md-8 content">
				{$_modx->resource.localizator_content}
				<a href="#" data-bs-toggle="modal" data-bs-target="#callModal" class="nmain-btn">{'loc_23' | lexicon}</a>
			</div>
		</div>
	</div>
</div>
{/block}