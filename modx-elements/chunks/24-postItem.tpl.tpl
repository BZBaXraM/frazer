<div class="col-md-6">
	<div class="fnews__item">
		<div class="fnews__header">
			<div class="fnews__header-left">
				<h4 class="fnews__h"><a href="{$id | url}">{$pagetitle}</a></h4>
				<span>{'loc_4' | lexicon} {$publishedon | date_format:"%d.%m.%Y"}</span><br>
				<a href="{$id | url}" class="fnews__a btn-arrow">{'loc_3' | lexicon}</a>
			</div>
			<div class="fnews__header-right">
				<a href="{$id | url}">
					<img src="{$postPrewiev | phpthumbon: 'w=300&h=300&zc=1'}" alt="{$pagetitle}" class="fnews__img">
				</a>
			</div>
		</div>
		<div class="fnews__p"></div>
	</div>
</div>