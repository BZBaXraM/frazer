<form action="" method="post">
	<input type="hidden" name="pagetitle" value="{$_modx->resource.pagetitle}">
	<input type="hidden" name="id" value="{$_modx->resource.id}">
	<div class="calc-row">
		<input type="text" name="name" value="{$_pls['fi.name']}" class="{$_pls['fi.error.name']}" placeholder="{'loc_33' | lexicon}">
	</div>
	<div class="calc-row">
		<input type="tel" name="phone" value="{$_pls['fi.phone']}" class="inputmask {$_pls['fi.error.phone']}" placeholder="{'loc_27' | lexicon}">
	</div>
	<div class="calc-row">
		<input type="email" name="email" value="{$_pls['fi.email']}" class="{$_pls['fi.error.email']}" placeholder="{'loc_29' | lexicon}">
	</div>
	<div class="calc-row">
		<input type="date" id="date" name="date" value="{$_pls['fi.date']}" class="{$_pls['fi.error.date']}">
	</div>
	<div class="calc-row" style="vertical-align: top;">
		<input type="time" name="time" value="{$_pls['fi.time']}" class="{$_pls['fi.error.time']}">
		<div class="input-now mt20">
			<input name="now" id="input-now" type="checkbox" value="Да">
			<label for="input-now">{'loc_32' | lexicon}</label>
		</div>
	</div>
	<button class="main-btn main-btn-big main-btn-send-big" type="submit"><span>{'loc_31' | lexicon}</span></button>
	<div class="politic">
		<input type="checkbox" id="politic" checked required>
		<label for="politic">{'loc_28' | lexicon}</label>
	</div>
</form>