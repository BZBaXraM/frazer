{if $active != 'active'}
	<li class="{$active}">
		<a href="{$url}">
			<img class="imglang {$active}" src="assets/apps/img/flags/flag_{$cultureKey}.png" alt="{$cultureKey}">
			{*switch $cultureKey}
			{case 'az'}
				Azərbaycan
			{case 'en'}
				English
			{case 'tr'}
				Türkiye
			{case 'ru'}
				Русский
			{/switch*}
		</a>
	</li>
{*else}
	<li class="{$active}"><span>{$cultureKey}</span></li>*}
{/if}