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
				
				{$_modx->resource.localizator_content}
				
				{set $rows = json_decode($_modx->resource.serviceList, true)}
				{foreach $rows as $row}
				<div class="mb30">
					<div class="block7 block10">
						<div class="block7__inner">
							<span class="block10__toggle"></span>
							<h5 class="block7__h block10__h">{$row.title}</h5>
							{$row.desc}
						</div>
					</div>
				</div>
				{/foreach}
				
			</div>
		</div>
	</div>
</div>
{include 'b.form.tpl'}
{/block}