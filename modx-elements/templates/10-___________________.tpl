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
				
				{set $rows = json_decode($_modx->resource.companyList, true)}
				{foreach $rows as $row}
				<div class="row mb80">
					<div class="col-md-12">
						<h3 class="page-h3"><span>{$row.title}</span></h3>
						{$row.desc}
					</div>
				</div>
				{/foreach}
				
			</div>
		</div>
	</div>
</div>

<div class="mb80">
	{include 'b.form.tpl'}
</div>

<div class="container">
	<div class="row">
		<div class="col-md-12 content">
			<div class="mb80 scrollspy-item" id="a1b3">
				<div class="page-block3">
					<div class="page-block3__inner">
						<div class="page-block3__left">
							<h5 class="page-h5">{$_modx->resource.companyTabTile}</h5>
							{set $rows = json_decode($_modx->resource.companyTab, true)}
							{foreach $rows as $idx => $row}
								{set $idx = $idx++}
								<p class="page-block3__name {if $idx == 0}active{/if}" data-name="p_{$idx}">{$row.title}</p>
							{/foreach}
						</div>
						<div class="page-block3__right">
							{set $rows = json_decode($_modx->resource.companyTab, true)}
							{foreach $rows as $idx => $row}
								<div class="page-block3__content" {if $idx == 0}style="display: block;"{/if} data-content="p_{$idx}">
									{$row.desc}
								</div>
							{/foreach}
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

{/block}