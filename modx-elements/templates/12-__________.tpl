{extends 'template:1'}
{block 'content'}
<div class="main"><div class="container"><div class="row"><div class="col-md-12">
{include '_crumbs.tpl'}
<h1 class="page-h1">{$_modx->resource.longtitle ?: $_modx->resource.pagetitle}</h1>
{'!FlazerSearch' | snippet}
</div></div></div></div>
{/block}