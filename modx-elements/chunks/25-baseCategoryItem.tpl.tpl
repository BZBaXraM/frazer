<div class="col-md-4">
	<div class="prods__block">
		{*if $idx == 1}
		<a href="{6 | url}" class="nmain-btn-yellow">{'loc_6' | lexicon}</a>
		{/if*}
		<div class="prods__block__inner">
			<a href="{$id | url}">
				<img src="{$productPrewiev}" alt="{$pagetitle}">
			</a>
			<p class="prods__capt"><a class="btn-arrow" href="{$id | url}">{$pagetitle}</a></p>
		</div>
	</div>
</div>