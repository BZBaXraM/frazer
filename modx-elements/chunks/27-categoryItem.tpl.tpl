<div class="col-md-4">
	<div class="prod-block">
		{if $productPrewiev}
		<a href="{$id | url}" class="prod-block-img-a">
			<img src="{$productPrewiev}" class="prod-block-img" alt="{$pagetitle}">
		</a>
		{/if}
		<h3 class="prod-block-h"><a href="{$id | url}">{$pagetitle}</a></h3>
		<br>
		<a href="{$id | url}" class="btn-arrow">{'loc_3' | lexicon}</a>
	</div>
</div>