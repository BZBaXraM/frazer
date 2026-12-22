{if $_modx->resource.formOn == 1}
<div class="yform-bg">
	<div class="container">
		<div class="row">
			<div class="col-md-12">
				{'!FlazerForm' | snippet : ['kind'=>'enquiry']}
			</div>
		</div>
	</div>
</div>
{/if}