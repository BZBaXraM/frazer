<form action="" method="post" class="yform row">
	<input type="hidden" name="pagetitle" value="{$_modx->resource.pagetitle}">
	<input type="hidden" name="id" value="{$_modx->resource.id}">
	<div class="col-md-4">
		<p class="yform__h">{$_modx->resource.formTitle}</p>
		<p class="yform__capt">{$_modx->resource.formDesc} <br><b><a href="tel:{'loc_14' | lexicon | call}">{'loc_14' | lexicon}</a></b></p>
	</div>
	<div class="col-md-4">
		<div class="calc-row">
			<label for="" class="calc__label">{'loc_24' | lexicon}</label>
			<input type="text" name="name" value="{$_pls['fi.name']}" class="{$_pls['fi.error.name']}">
		</div>
		<div class="calc-row">
			<label for="" class="calc__label">{'loc_25' | lexicon}</label>
			<input type="text" name="message" value="{$_pls['fi.message']}" class="{$_pls['fi.error.message']}">
		</div>
		<div class="calc-row hid-767">
			<button type="submit" class="nmain-btn">{'loc_26' | lexicon}</button>
		</div>
	</div>
	<div class="col-md-4">
		<div class="calc-row">
			<label for="" class="calc__label">{'loc_27' | lexicon}</label>
			<input type="tel" name="phone" value="{$_pls['fi.phone']}" class="inputmask {$_pls['fi.error.phone']}">
		</div>
		<div class="politic">
			<input type="checkbox" class="checked" disabled checked id="pp1">
			<label for="pp1">{'loc_28' | lexicon}</label>
		</div>
		<div class="calc-row vis-767">
			<button type="submit" class="nmain-btn">{'loc_26' | lexicon}</button>
		</div>
	</div>
</form>