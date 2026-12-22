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
				
				<div class="mb30">
					<h2 class="page-h3"><span>{$_modx->resource.clientsStepTitle}</span></h2>
					<div class="row">
						{set $rows = json_decode($_modx->resource.clientsStep, true)}
						{foreach $rows as $_last => $row}
						<div class="col-md-4 mb30">
							<div class="page-block2__inner">
								{if $_last == 0}
								<div class="page-block4__arrow-right"></div>
								{/if}
								<h4 class="page-h4">{$row.title}</h4>
								{$row.desc}
							</div>
						</div>
						{/foreach}
					</div>
				</div>
				
				{set $rows = json_decode($_modx->resource.clientsList, true)}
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