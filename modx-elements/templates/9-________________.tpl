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
				{set $rows = json_decode($_modx->resource.contactList, true)}
				{foreach $rows as $row}
				<div class="mb80">
					<h2 class="page-h3"><span>{$row.title}</span></h2>
					{$row.desc}
				</div>
				{/foreach}
			</div>
		</div>
	</div>
</div>
{include 'b.form.tpl'}
{/block}